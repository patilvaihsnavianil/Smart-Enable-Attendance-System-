#!/usr/bin/env python3
"""
encode_faces.py — v2  (Fully Working)
======================================
Generates face encodings (.npy) for all students.

USAGE
-----
  # Basic — single photo per student
  python3 encode_faces.py --url http://YOUR_SERVER --key YOUR_API_KEY

  # Higher accuracy (CNN detector, slower)
  python3 encode_faces.py --url http://SERVER --key KEY --cnn

  # Force re-encode even if .npy already exists
  python3 encode_faces.py --url http://SERVER --key KEY --force

PHOTO NAMING
------------
  Standard (one photo):
    uploads/student_photos/1_CS2024001.jpg   (dbid_studentid.ext)

  Multi-photo (better accuracy — upload 3-5 per student):
    uploads/student_photos/1_CS2024001_1.jpg
    uploads/student_photos/1_CS2024001_2.jpg
    uploads/student_photos/1_CS2024001_3.jpg

QUALITY TIPS
------------
  • Well-lit, frontal face (passport-photo style)
  • No sunglasses, mask, or heavy blur
  • Face should be at least 100×100 px in the image
  • Different angles/expressions = better accuracy
"""

import os, sys, glob, argparse
from collections import defaultdict

import numpy as np
import requests

# Force UTF-8 output to avoid Windows console errors with symbols (✓, ✗)
if hasattr(sys.stdout, 'reconfigure'):
    sys.stdout.reconfigure(encoding='utf-8')
if hasattr(sys.stderr, 'reconfigure'):
    sys.stderr.reconfigure(encoding='utf-8')

SCRIPT_DIR    = os.path.dirname(os.path.abspath(__file__))
PHOTOS_DIR    = os.path.join(SCRIPT_DIR, "uploads", "student_photos")
ENCODINGS_DIR = os.path.join(SCRIPT_DIR, "uploads", "face_encodings")
BASE_URL      = os.environ.get("ATTENDANCE_BASE_URL", "http://localhost")
API_KEY       = os.environ.get("ATTENDANCE_API_KEY",  "")

MIN_FACE_PX   = 30    # Relaxed for demo
MIN_SHARP     = 10    # Relaxed for demo
MIN_BRIGHT    = 10    # Relaxed for demo
MAX_BRIGHT    = 250   # Relaxed for demo


# ── Quality check ─────────────────────────────────────────────────────────────
def _quality(img_bgr, loc):
    import cv2
    top, right, bottom, left = loc
    crop = img_bgr[top:bottom, left:right]
    h, w = crop.shape[:2]
    if min(h, w) < MIN_FACE_PX:
        return False, f"too_small({w}x{h})"
    gray = cv2.cvtColor(crop, cv2.COLOR_BGR2GRAY)
    mean = float(gray.mean())
    if mean < MIN_BRIGHT:   return False, f"too_dark({mean:.0f})"
    if mean > MAX_BRIGHT:   return False, f"too_bright({mean:.0f})"
    sharp = float(cv2.Laplacian(gray, cv2.CV_64F).var())
    if sharp < MIN_SHARP:   return False, f"blurry({sharp:.0f})"
    return True, "ok"


# ── Encode one photo ──────────────────────────────────────────────────────────
def _encode_photo(path, fr, model):
    import cv2
    img    = fr.load_image_file(path)
    imgbgr = cv2.cvtColor(img, cv2.COLOR_RGB2BGR)

    locs = fr.face_locations(img, number_of_times_to_upsample=2, model=model)
    if not locs:
        return None, "✗ no face detected"

    good = []
    fail_reasons = []
    for l in locs:
        ok, reason = _quality(imgbgr, l)
        if ok:
            good.append(l)
        else:
            fail_reasons.append(reason)
            
    if not good:
        reasons_str = ", ".join(fail_reasons)
        return None, f"✗ face(s) failed quality: {reasons_str}"

    best = max(good, key=lambda l: (l[2]-l[0]) * (l[1]-l[3]))
    encs = fr.face_encodings(img, [best], num_jitters=5)
    if not encs:
        return None, "✗ encoding failed"

    return encs[0], f"✓  {os.path.basename(path)}"


# ── Update DB ─────────────────────────────────────────────────────────────────
def _update_db(base_url, api_key, db_id, rel_path):
    if not api_key:
        print("       DB: skipped (no --key)")
        return
    try:
        r = requests.post(f"{base_url}/api/update-encoding-path.php", json={
            "api_key": api_key, "student_db_id": db_id, "encoding_path": rel_path
        }, timeout=10)
        d = r.json()
        print(f"       DB: {'✓ updated' if d.get('success') else d.get('message','?')}")
    except Exception as e:
        print(f"       DB: error ({e})")


# ── Main ──────────────────────────────────────────────────────────────────────
def main():
    ap = argparse.ArgumentParser(description="Encode student face photos")
    ap.add_argument("--photos",    default=PHOTOS_DIR)
    ap.add_argument("--encodings", default=ENCODINGS_DIR)
    ap.add_argument("--url",       default=BASE_URL)
    ap.add_argument("--key",       default=API_KEY)
    ap.add_argument("--cnn",       action="store_true", help="Use CNN (slower, more accurate)")
    ap.add_argument("--force",     action="store_true", help="Re-encode even if .npy exists")
    args = ap.parse_args()

    print(f"\n  Photos dir   : {args.photos}")
    print(f"  Encodings dir: {args.encodings}")
    print(f"  Detector     : {'CNN (accurate)' if args.cnn else 'HOG (fast)'}")

    try:
        import face_recognition as fr
        print("  Backend      : face_recognition (dlib)\n")
    except ImportError:
        print("\nERROR: face_recognition not installed.")
        print("Run:   pip3 install cmake dlib face-recognition")
        sys.exit(1)

    model = "cnn" if args.cnn else "hog"
    os.makedirs(args.encodings, exist_ok=True)

    # Collect all photos
    photos = []
    for ext in ("*.jpg", "*.jpeg", "*.png"):
        photos += glob.glob(os.path.join(args.photos, ext))

    if not photos:
        print(f"  No photos found in {args.photos}")
        print("  Upload photos via Admin → Face Enrollment first.")
        return

    # Group by "dbid_studentid" (supports multi-photo per student)
    groups: dict = defaultdict(list)
    for p in sorted(photos):
        name  = os.path.splitext(os.path.basename(p))[0]
        parts = name.split("_")
        if len(parts) < 2:
            print(f"  [SKIP] {os.path.basename(p)} — rename to <dbid>_<studentid>.jpg")
            continue
        key = f"{parts[0]}_{parts[1]}"
        groups[key].append(p)

    print("=" * 60)
    print(f"  {len(groups)} student(s)  |  {len(photos)} photo(s)")
    print("=" * 60 + "\n")

    ok_count = fail_count = skip_count = 0

    for key, photo_list in sorted(groups.items()):
        db_id_str, str_id = key.split("_", 1)
        db_id   = int(db_id_str)
        enc_out = os.path.join(args.encodings, f"{db_id}_{str_id}.npy")

        if os.path.exists(enc_out) and not args.force:
            print(f"  [SKIP] {key} — .npy exists (use --force to redo)")
            skip_count += 1
            continue

        print(f"  [{ok_count+fail_count+1}] {key}  ({len(photo_list)} photo(s))")

        encodings = []
        for p in photo_list:
            enc, msg = _encode_photo(p, fr, model)
            print(f"       {msg}")
            if enc is not None:
                encodings.append(enc)

        if not encodings:
            print("       → FAILED\n")
            fail_count += 1
            continue

        # Average all valid encodings → more robust representation
        avg = np.mean(encodings, axis=0)
        nrm = np.linalg.norm(avg)
        if nrm > 0: avg = avg / nrm

        np.save(enc_out, avg)
        print(f"       → Saved {os.path.basename(enc_out)}  ({len(encodings)}/{len(photo_list)} used)")
        ok_count += 1

        rel = f"uploads/face_encodings/{db_id}_{str_id}.npy"
        _update_db(args.url, args.key, db_id, rel)
        print()

    # Summary
    print("=" * 60)
    print(f"  Encoded: {ok_count} ✓   Failed: {fail_count} ✗   Skipped: {skip_count}")
    print("=" * 60)

    if fail_count:
        print("\n  TIP for failed students:")
        print("    • Use a well-lit, clear frontal photo")
        print("    • Face must fill at least 30% of image")
        print("    • No glasses, mask, or motion blur")
        print("    • Upload multiple photos for better results")

    if ok_count:
        key = args.key or "YOUR_API_KEY"
        print(f"\n  Done! Now run:")
        print(f"  python attendance_client.py --url {args.url} --key {key}\n")


if __name__ == "__main__":
    main()
