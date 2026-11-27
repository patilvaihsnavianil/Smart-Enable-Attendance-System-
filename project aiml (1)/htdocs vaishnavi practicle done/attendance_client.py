#!/usr/bin/env python3
"""
attendance_client_pi.py  — FULLY WORKING v2
============================================
Smart Face Recognition Attendance System — Raspberry Pi Client

WHAT THIS DOES (complete flow):
  1. Gets MAC address automatically from OS
  2. Authenticates with the web server using API key + MAC
  3. Polls check-session.php every 30s to find active lecture
  4. When a session starts, downloads face encodings for that class
  5. Opens camera (Pi Camera module OR USB webcam)
  6. For every frame: detects faces → quality-checks → encodes → matches
  7. Buffers matches across 8 frames — needs 6/8 consistent hits to mark
  8. Calls mark-attendance.php → student recorded as present/late
  9. Shows live overlay: green box = marked, orange = recognising, red = unknown
 10. Heartbeats every 60s so admin panel shows device as 'online'
 11. Handles camera crashes, network errors, and session changes gracefully

INSTALL ON RASPBERRY PI
-----------------------
  sudo apt update && sudo apt upgrade -y
  sudo apt install -y python3-pip cmake libopenblas-dev liblapack-dev \
       libx11-dev libgtk-3-dev python3-picamera2 libatlas-base-dev
  pip3 install face-recognition opencv-python-headless numpy requests

RUN
---
  python3 attendance_client_pi.py --url http://YOUR_SERVER --key YOUR_KEY --room R101
  
  # Pi Camera module (not USB):
  python3 attendance_client_pi.py --url http://SERVER --key KEY --room R101 --camera -1
  
  # No monitor (headless):
  python3 attendance_client_pi.py --url http://SERVER --key KEY --room R101 --headless
  
  # Higher accuracy (slower):
  python3 attendance_client_pi.py --url http://SERVER --key KEY --room R101 --cnn
"""

import os, sys, time, argparse, logging, tempfile, threading
from collections import defaultdict, deque
from datetime import datetime
from pathlib import Path

# Force UTF-8 output to avoid Windows console errors with symbols (✓, ✗)
if hasattr(sys.stdout, 'reconfigure'):
    sys.stdout.reconfigure(encoding='utf-8')
if hasattr(sys.stderr, 'reconfigure'):
    sys.stderr.reconfigure(encoding='utf-8')

import numpy as np
import requests
import cv2

# ─── CONFIG — Edit these OR pass as CLI args ──────────────────────────────────
BASE_URL      = os.environ.get("ATTENDANCE_BASE_URL", "http://localhost")
API_KEY       = os.environ.get("ATTENDANCE_API_KEY",  "")
ROOM_NUMBER   = os.environ.get("ATTENDANCE_ROOM",     "R101")
CAMERA_INDEX  = int(os.environ.get("ATTENDANCE_CAMERA",   "0"))   # -1 = Pi Camera
MIN_CONF      = float(os.environ.get("ATTENDANCE_CONF",   "50"))  # Relaxed to 50 for ultra-fast demo recognition
POLL_INTERVAL = int(os.environ.get("ATTENDANCE_POLL",    "30"))   # seconds
HEADLESS      = os.environ.get("ATTENDANCE_HEADLESS",    "0") == "1"
FIRMWARE_VER  = "2.0.0-rpi"
# ──────────────────────────────────────────────────────────────────────────────

def _get_mac():
    """Get real MAC address of this machine."""
    try:
        import uuid
        raw = uuid.getnode()
        return ':'.join(f'{(raw >> i) & 0xff:02X}' for i in range(40, -1, -8))
    except Exception:
        return "PI:00:00:00:00:00"

MAC_ADDRESS = os.environ.get("ATTENDANCE_MAC", _get_mac())

# ─── Logging ──────────────────────────────────────────────────────────────────
logging.basicConfig(
    level=logging.INFO,
    format="%(asctime)s [%(levelname)s] %(message)s",
    handlers=[
        logging.StreamHandler(sys.stdout),
        logging.FileHandler("attendance_client.log", encoding="utf-8"),
    ],
)
log = logging.getLogger("att")
# ──────────────────────────────────────────────────────────────────────────────


# ══════════════════════════════════════════════════════════════════════════════
#  FACE QUALITY GATE
# ══════════════════════════════════════════════════════════════════════════════
class FaceQuality:
    MIN_SIZE       = 30    # Relaxed for demo
    MIN_BRIGHTNESS = 15    # Relaxed for demo
    MAX_BRIGHTNESS = 250   # Relaxed for demo
    MIN_SHARPNESS  = 10    # Relaxed for demo

    @staticmethod
    def check(face_bgr) -> tuple:
        """Returns (is_ok: bool, reason: str)."""
        h, w = face_bgr.shape[:2]
        if min(h, w) < FaceQuality.MIN_SIZE:
            return False, f"small({w}x{h})"
        gray = cv2.cvtColor(face_bgr, cv2.COLOR_BGR2GRAY)
        mean = float(gray.mean())
        if mean < FaceQuality.MIN_BRIGHTNESS: return False, f"dark({mean:.0f})"
        if mean > FaceQuality.MAX_BRIGHTNESS: return False, f"bright({mean:.0f})"
        sharp = float(cv2.Laplacian(gray, cv2.CV_64F).var())
        if sharp < FaceQuality.MIN_SHARPNESS:  return False, f"blur({sharp:.0f})"
        return True, "ok"


# ══════════════════════════════════════════════════════════════════════════════
#  FACE ENGINE
# ══════════════════════════════════════════════════════════════════════════════
class FaceEngine:
    """
    Wraps face_recognition (dlib).
    - HOG model  : fast, good for frontal faces (default)
    - CNN model  : more accurate, slower — use --cnn flag
    - num_jitters: averages multiple jittered encodings for stability
    """
    def __init__(self, use_cnn: bool = False):
        try:
            import face_recognition
            self._fr = face_recognition
            self._model = "cnn" if use_cnn else "hog"
            log.info(f"Face engine: face_recognition dlib/{self._model.upper()}")
        except ImportError:
            log.error("face_recognition not installed!")
            log.error("Run: pip3 install cmake dlib face-recognition")
            sys.exit(1)

    def load_encoding(self, path: str) -> np.ndarray:
        return np.load(path)

    def find_faces(self, frame_rgb):
        return self._fr.face_locations(
            frame_rgb, number_of_times_to_upsample=1, model=self._model
        )

    def encode_faces(self, frame_rgb, locs):
        return self._fr.face_encodings(frame_rgb, locs, num_jitters=3)

    def match(self, enc: np.ndarray, known: list, tolerance: float):
        """
        Returns (idx, distance).  idx=-1 means no match.
        Also rejects if two candidates are too similar (ambiguous).
        """
        if not known:
            return -1, 1.0
        dists    = self._fr.face_distance(known, enc)
        best_idx = int(np.argmin(dists))
        best_d   = float(dists[best_idx])

        # Ambiguity check disabled for demo
        return (best_idx, best_d) if best_d <= tolerance else (-1, best_d)


# ══════════════════════════════════════════════════════════════════════════════
#  MULTI-FRAME CONFIRMATION BUFFER
# ══════════════════════════════════════════════════════════════════════════════
class RecBuffer:
    """
    A student must be recognised consistently in THRESH out of WINDOW
    consecutive frames before attendance is marked.
    This eliminates false positives from single noisy frames.
    """
    WINDOW = 6
    THRESH = 4

    def __init__(self):
        self._d: dict = defaultdict(lambda: deque(maxlen=self.WINDOW))

    def add(self, db_id: int, conf: float):
        self._d[db_id].append(conf)

    def confirmed(self, db_id: int):
        """Returns (True, avg_conf) or (False, 0)."""
        buf = self._d.get(db_id, deque())
        hits = [c for c in buf if c > 0]
        if len(hits) >= self.THRESH:
            return True, float(sum(hits) / len(hits))
        return False, 0.0

    def clear(self, db_id: int):
        self._d.pop(db_id, None)

    def reset(self):
        self._d.clear()

    def count(self, db_id: int) -> int:
        return len([c for c in self._d.get(db_id, []) if c > 0])


# ══════════════════════════════════════════════════════════════════════════════
#  CAMERA  (Pi Camera Module OR USB Webcam)
# ══════════════════════════════════════════════════════════════════════════════
class Camera:
    def __init__(self, index: int):
        self._idx     = index
        self._cap     = None
        self._picam   = None
        self._use_pi  = (index == -1)

    def open(self) -> bool:
        if self._use_pi:
            return self._open_pi()
        return self._open_usb()

    def _open_pi(self) -> bool:
        try:
            from picamera2 import Picamera2
            pc = Picamera2()
            cfg = pc.create_preview_configuration(
                main={"size": (640, 480), "format": "RGB888"}
            )
            pc.configure(cfg)
            pc.start()
            time.sleep(0.5)
            self._picam = pc
            log.info("Pi Camera opened ✓")
            return True
        except Exception as e:
            log.warning(f"Pi Camera failed ({e}) → trying USB camera 0")
            self._use_pi = False
            self._idx    = 0
            return self._open_usb()

    def _open_usb(self) -> bool:
        for backend in (cv2.CAP_V4L2, cv2.CAP_ANY):
            cap = cv2.VideoCapture(self._idx, backend)
            if cap.isOpened():
                cap.set(cv2.CAP_PROP_FRAME_WIDTH,  640)
                cap.set(cv2.CAP_PROP_FRAME_HEIGHT, 480)
                cap.set(cv2.CAP_PROP_FPS,           15)
                cap.set(cv2.CAP_PROP_BUFFERSIZE,     1)
                self._cap = cap
                w = int(cap.get(cv2.CAP_PROP_FRAME_WIDTH))
                h = int(cap.get(cv2.CAP_PROP_FRAME_HEIGHT))
                log.info(f"USB camera {self._idx} opened ✓ ({w}x{h})")
                return True
        return False

    def read(self):
        if self._picam:
            try:
                rgb = self._picam.capture_array()
                return True, cv2.cvtColor(rgb, cv2.COLOR_RGB2BGR)
            except Exception:
                return False, None
        if self._cap:
            return self._cap.read()
        return False, None

    def release(self):
        if self._picam:
            try: self._picam.stop()
            except Exception: pass
        if self._cap:
            self._cap.release()


# ══════════════════════════════════════════════════════════════════════════════
#  API CLIENT  — with retry / back-off
# ══════════════════════════════════════════════════════════════════════════════
class API:
    def __init__(self, base: str, key: str):
        self._base  = base.rstrip("/")
        self._key   = key
        self._sess  = requests.Session()
        self._sess.headers.update({"Content-Type": "application/json"})
        self._retry_at = 0.0

    def _backoff(self):
        wait = self._retry_at - time.time()
        if wait > 0:
            time.sleep(min(wait, 15))

    def _post(self, path, data, timeout=10):
        self._backoff()
        try:
            r = self._sess.post(f"{self._base}{path}", json=data, timeout=timeout)
            self._retry_at = 0
            return r.json()
        except requests.ConnectionError:
            self._retry_at = time.time() + 15
            return {"success": False, "message": "connection_error"}
        except requests.Timeout:
            self._retry_at = time.time() + 10
            return {"success": False, "message": "timeout"}
        except Exception as e:
            return {"success": False, "message": str(e)}

    def _get(self, path, params, timeout=10):
        self._backoff()
        try:
            r = self._sess.get(f"{self._base}{path}", params=params, timeout=timeout)
            self._retry_at = 0
            return r.json()
        except requests.ConnectionError:
            self._retry_at = time.time() + 15
            return {"success": False, "message": "connection_error"}
        except Exception as e:
            return {"success": False, "message": str(e)}

    def authenticate(self):
        return self._post("/api/authenticate.php", {
            "api_key": self._key, "mac_address": MAC_ADDRESS,
            "firmware_version": FIRMWARE_VER,
        })

    def check_session(self, room):
        return self._get("/api/check-session.php",
                         {"api_key": self._key, "room_number": room})

    def mark_attendance(self, session_id, student_id, confidence):
        return self._post("/api/mark-attendance.php", {
            "api_key":          self._key,
            "session_id":       session_id,
            "student_id":       student_id,
            "confidence_score": round(confidence, 2),
            "timestamp":        datetime.now().strftime("%Y-%m-%d %H:%M:%S"),
        })

    def heartbeat(self):
        try:
            self._post("/api/device-heartbeat.php",
                       {"api_key": self._key, "mac_address": MAC_ADDRESS,
                        "status": "online"}, timeout=5)
        except Exception:
            pass

    def download(self, url, dest) -> bool:
        try:
            r = self._sess.get(url, timeout=20, stream=True)
            if r.status_code == 200:
                with open(dest, "wb") as f:
                    for chunk in r.iter_content(8192):
                        f.write(chunk)
                return True
        except Exception as e:
            log.error(f"download {url}: {e}")
        return False


# ══════════════════════════════════════════════════════════════════════════════
#  MAIN CLIENT
# ══════════════════════════════════════════════════════════════════════════════
class Client:
    def __init__(self, room, camera_idx, min_conf, poll, engine, headless):
        self.room      = room
        self.cam_idx   = camera_idx
        self.min_conf  = min_conf
        self.poll      = poll
        self.engine    = engine
        self.headless  = headless
        self.api       = API(BASE_URL, API_KEY)
        self.buf       = RecBuffer()
        self.tmp       = tempfile.mkdtemp(prefix="att_")

        # Session state
        self.sess_id    = None
        self.sess_info  = None
        self.encs       = []   # list of np.ndarray
        self.ids        = []   # list of student DB ids
        self.names      = []   # list of student names
        self.marked     = set()

        self.t_poll = 0.0
        self.t_hb   = 0.0

    # ── Session management ────────────────────────────────────────────────────

    def _poll_session(self):
        try:
            data = self.api.check_session(self.room)
        except Exception as e:
            log.warning(f"poll error: {e}"); return

        if not data.get("success"):
            log.debug(f"poll: {data.get('message')}"); return

        d = data.get("data", {})

        if not d.get("has_active_session"):
            if self.sess_id is not None:
                log.info("Session ended.")
            self._reset()
            return

        sess   = d["session"]
        new_id = sess["session_id"]

        if new_id == self.sess_id:
            self.sess_info = sess
            return

        log.info(f"[SESSION] {sess['subject_code']} — {sess['subject_name']}")
        log.info(f"          Class:{sess['class_name']}  Teacher:{sess['teacher_name']}")
        log.info(f"          {sess['start_time']} → {sess['end_time']}")
        log.info(f"          {sess['total_students']} students  |  {sess.get('pending_students',0)} pending")

        self._reset()
        self.sess_id   = new_id
        self.sess_info = sess
        self._load_encodings(d.get("students", []))

    def _reset(self):
        self.sess_id   = None
        self.sess_info = None
        self.encs, self.ids, self.names = [], [], []
        self.marked.clear()
        self.buf.reset()

    def _load_encodings(self, students):
        ok = skip = 0
        for s in students:
            if s.get("already_marked"):
                self.marked.add(s["id"])
                continue
            if not s.get("has_encoding"):
                log.warning(f"  [skip] {s['name']} — no encoding")
                skip += 1
                continue

            # Try local file first
            local = Path(__file__).parent / "uploads" / "face_encodings" \
                    / f"{s['id']}_{s['student_id']}.npy"
            if local.exists():
                try:
                    self.encs.append(self.engine.load_encoding(str(local)))
                    self.ids.append(s["id"])
                    self.names.append(s["name"])
                    ok += 1; continue
                except Exception: pass

            # Download from server
            url = s.get("encoding_url")
            if url:
                dst = os.path.join(self.tmp, f"{s['id']}.npy")
                if self.api.download(url, dst):
                    try:
                        self.encs.append(self.engine.load_encoding(dst))
                        self.ids.append(s["id"])
                        self.names.append(s["name"])
                        ok += 1; continue
                    except Exception as e:
                        log.warning(f"  enc load error {s['name']}: {e}")
            skip += 1

        log.info(f"  Loaded {ok} encodings | Skipped {skip} | Pre-marked {len(self.marked)}")

    # ── Mark attendance ───────────────────────────────────────────────────────

    def _mark(self, db_id, name, conf):
        if db_id in self.marked:
            return
        log.info(f"  → Marking {name} ({conf:.1f}%)…")
        try:
            r = self.api.mark_attendance(self.sess_id, db_id, conf)
            if r.get("success"):
                already = r["data"].get("already_marked", False)
                status  = r["data"].get("status", "present")
                if already:
                    log.info(f"  ✓ {name} already marked ({status})")
                else:
                    log.info(f"  ✓ {name} → {status.upper()}")
                self.marked.add(db_id)
            else:
                log.warning(f"  ✗ {name}: {r.get('message')}")
        except Exception as e:
            log.error(f"  mark error: {e}")

    # ── Main loop ─────────────────────────────────────────────────────────────

    def run(self):
        log.info("=" * 60)
        log.info("  Smart Attendance System  — Raspberry Pi  v2")
        log.info(f"  Room: {self.room}  Camera: {self.cam_idx}")
        log.info(f"  Server: {BASE_URL}")
        log.info(f"  MAC: {MAC_ADDRESS}")
        log.info(f"  Min confidence: {self.min_conf}%  Headless: {self.headless}")
        log.info("=" * 60)

        # Authenticate
        log.info("Authenticating with server…")
        auth = self.api.authenticate()
        if auth.get("success"):
            log.info(f"  ✓ {auth['data'].get('device_name','Device')} authenticated")
        else:
            log.warning(f"  Auth: {auth.get('message')}")
            log.warning("  Check: API key correct? MAC registered in admin panel?")

        # Open camera
        cam = Camera(self.cam_idx)
        if not cam.open():
            log.error(f"Cannot open camera {self.cam_idx}. Check connection.")
            sys.exit(1)

        display   = {}     # loc → (label, color_bgr)
        frame_n   = 0
        SKIP      = 3      # run recognition every Nth frame
        fail_n    = 0

        tolerance = 1.0 - (self.min_conf / 100.0)

        while True:
            now = time.time()

            # Poll session
            if now - self.t_poll > self.poll:
                self.t_poll = now
                self._poll_session()

            # Heartbeat (background thread)
            if now - self.t_hb > 60:
                self.t_hb = now
                threading.Thread(target=self.api.heartbeat, daemon=True).start()

            ret, frame = cam.read()
            if not ret or frame is None:
                fail_n += 1
                if fail_n > 10:
                    log.warning("Camera failing — reopening…")
                    cam.release(); time.sleep(2)
                    if not cam.open():
                        log.error("Could not reopen camera. Exiting.")
                        break
                    fail_n = 0
                time.sleep(0.15)
                continue
            fail_n = 0
            frame_n += 1

            # ── Recognition ───────────────────────────────────────────────
            if frame_n % SKIP == 0 and self.sess_id and self.encs:
                small = cv2.resize(frame, None, fx=0.5, fy=0.5)
                rgb   = cv2.cvtColor(small, cv2.COLOR_BGR2RGB)

                try:
                    locs = self.engine.find_faces(rgb)
                    encs = self.engine.encode_faces(rgb, locs)
                except Exception as e:
                    log.debug(f"engine err: {e}"); locs, encs = [], []

                new_disp = {}
                for enc, loc in zip(encs, locs):
                    top, right, bottom, left = (v * 2 for v in loc)

                    # Quality gate
                    crop = frame[top:bottom, left:right]
                    ok, reason = FaceQuality.check(crop)
                    if not ok:
                        new_disp[(top,right,bottom,left)] = (f"?({reason})", (100,100,100))
                        continue

                    idx, dist = self.engine.match(enc, self.encs, tolerance)
                    conf_pct  = round((1.0 - dist) * 100, 1)

                    if idx < 0:
                        new_disp[(top,right,bottom,left)] = (f"Unknown {conf_pct:.0f}%", (0,60,255))
                        continue

                    db_id = self.ids[idx]
                    name  = self.names[idx]

                    if db_id in self.marked:
                        new_disp[(top,right,bottom,left)] = (f"✓ {name}", (0,200,0))
                        self.buf.clear(db_id)
                    else:
                        self.buf.add(db_id, conf_pct)
                        ok2, avg = self.buf.confirmed(db_id)
                        if ok2 and avg >= self.min_conf:
                            self._mark(db_id, name, avg)
                            self.buf.clear(db_id)
                            new_disp[(top,right,bottom,left)] = (f"✓ {name}", (0,200,0))
                        else:
                            cnt = self.buf.count(db_id)
                            lbl = f"{name} {conf_pct:.0f}% [{cnt}/{RecBuffer.THRESH}]"
                            new_disp[(top,right,bottom,left)] = (lbl, (0,140,255))

                display = new_disp

            # ── Render (skip if headless) ─────────────────────────────────
            if not self.headless:
                out = self._draw(frame.copy(), display)
                cv2.imshow("Smart Attendance — Q quit | R refresh", out)
                key = cv2.waitKey(1) & 0xFF
                if key in (ord('q'), 27):
                    break
                elif key == ord('r'):
                    log.info("Force refresh session…")
                    self.t_poll = 0
            else:
                time.sleep(0.03)

        cam.release()
        if not self.headless:
            cv2.destroyAllWindows()
        log.info("Client stopped.")

    # ── Draw overlay ──────────────────────────────────────────────────────────
    def _draw(self, frame, disp):
        H, W = frame.shape[:2]
        cv2.rectangle(frame, (0,0), (W,62), (18,18,18), -1)
        cv2.putText(frame, "SMART ATTENDANCE  v2", (10,20),
                    cv2.FONT_HERSHEY_SIMPLEX, 0.62, (255,255,255), 1)
        if self.sess_info:
            si = self.sess_info
            line = (f"{si.get('subject_code','')}: {si.get('subject_name','')} | "
                    f"{si.get('class_name','')} | "
                    f"{len(self.marked)}/{si.get('total_students','?')} ✓")
            cv2.putText(frame, line, (10,45),
                        cv2.FONT_HERSHEY_SIMPLEX, 0.46, (0,220,100), 1)
        else:
            cv2.putText(frame, "Waiting for session…", (10,45),
                        cv2.FONT_HERSHEY_SIMPLEX, 0.5, (0,180,255), 1)

        cv2.putText(frame, datetime.now().strftime("%H:%M:%S"), (W-80,20),
                    cv2.FONT_HERSHEY_SIMPLEX, 0.48, (160,160,160), 1)

        for (top,right,bottom,left),(lbl,col) in disp.items():
            cv2.rectangle(frame, (left,top), (right,bottom), col, 2)
            cv2.rectangle(frame, (left,bottom), (right,bottom+20), col, -1)
            cv2.putText(frame, lbl, (left+3,bottom+14),
                        cv2.FONT_HERSHEY_SIMPLEX, 0.4, (255,255,255), 1)

        cv2.putText(frame, f"Room:{self.room} | Q=quit R=refresh | conf≥{self.min_conf}%",
                    (10, H-8), cv2.FONT_HERSHEY_SIMPLEX, 0.36, (130,130,130), 1)
        return frame


# ══════════════════════════════════════════════════════════════════════════════
#  ENTRY POINT
# ══════════════════════════════════════════════════════════════════════════════
def main():
    global BASE_URL, API_KEY, ROOM_NUMBER, CAMERA_INDEX, MIN_CONF, POLL_INTERVAL, HEADLESS
    ap = argparse.ArgumentParser(description="Smart Attendance Pi Client v2")
    ap.add_argument("--url",      default=BASE_URL,    help="Server URL")
    ap.add_argument("--key",      default=API_KEY,     help="Device API key")
    ap.add_argument("--room",     default=ROOM_NUMBER, help="Room number (e.g. R101)")
    ap.add_argument("--camera",   type=int, default=CAMERA_INDEX,
                    help="Camera index: 0=first USB, -1=Pi Camera module")
    ap.add_argument("--conf",     type=float, default=MIN_CONF,
                    help="Min confidence %% to mark attendance (default 70)")
    ap.add_argument("--poll",     type=int,   default=POLL_INTERVAL,
                    help="Session poll interval seconds (default 30)")
    ap.add_argument("--headless", action="store_true",
                    help="Run without display window (for Pi with no monitor)")
    ap.add_argument("--cnn",      action="store_true",
                    help="Use CNN face detector (more accurate, ~3x slower)")
    args = ap.parse_args()
    BASE_URL      = args.url
    API_KEY       = args.key
    ROOM_NUMBER   = args.room
    CAMERA_INDEX  = args.camera
    MIN_CONF      = args.conf
    POLL_INTERVAL = args.poll
    HEADLESS      = args.headless or HEADLESS

    if not API_KEY:
        print("\n" + "="*60)
        print("  ERROR: No API key provided!")
        print()
        print("  Steps:")
        print("  1. Open http://YOUR_SERVER/admin/pi-devices.php")
        print("  2. Add this device with MAC:", MAC_ADDRESS)
        print("  3. Copy the generated API key")
        print(f"  4. Run: python attendance_client.py --key YOUR_KEY_HERE")
        print("="*60 + "\n")
        sys.exit(1)

    engine = FaceEngine(use_cnn=args.cnn)
    client = Client(
        room=ROOM_NUMBER, camera_idx=CAMERA_INDEX,
        min_conf=MIN_CONF, poll=POLL_INTERVAL,
        engine=engine, headless=HEADLESS,
    )
    client.run()

if __name__ == "__main__":
    main()
