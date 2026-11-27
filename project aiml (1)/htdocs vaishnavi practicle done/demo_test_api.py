#!/usr/bin/env python3
"""
demo_test_api.py
================
Quick test script to verify your web server APIs are working before
running the main attendance client.

Usage:
    python demo_test_api.py --key YOUR_API_KEY

This will:
1. Test server connectivity
2. Test device authentication
3. Test session polling
4. Print a summary of what's working
"""

import sys
import json
import argparse
import requests
from datetime import datetime

BASE_URL = "http://localhost"

def test(name: str, fn):
    print(f"\n  [TEST] {name}...")
    try:
        result = fn()
        if isinstance(result, dict) and result.get("success"):
            print(f"  [PASS] ✓ {result.get('message', 'OK')}")
            return result
        elif isinstance(result, dict):
            print(f"  [FAIL] ✗ {result.get('message', str(result))}")
        else:
            print(f"  [PASS] ✓ Got response")
            return result
    except Exception as e:
        print(f"  [FAIL] ✗ Exception: {e}")
    return None


def main():
    ap = argparse.ArgumentParser(description="Test Attendance System APIs")
    ap.add_argument("--key",  required=True, help="Device API key from Admin > Pi Devices")
    ap.add_argument("--room", default="R101", help="Room number (default R101)")
    ap.add_argument("--url",  default=BASE_URL, help="Server base URL")
    args = ap.parse_args()

    print("\n" + "=" * 60)
    print("  Smart Attendance System — API Test")
    print("=" * 60)
    print(f"  Server : {args.url}")
    print(f"  Room   : {args.room}")
    print(f"  API Key: {args.key[:8]}...")

    session = requests.Session()
    session.headers.update({"Content-Type": "application/json"})

    # 1. Connectivity
    result = test("Server connectivity", lambda: session.get(args.url, timeout=5))

    # 2. Authentication
    auth_result = test("Device authentication", lambda: session.post(
        f"{args.url}/api/authenticate.php",
        json={"api_key": args.key, "mac_address": "DE:MO:LA:PT:OP:00"},
        timeout=10
    ).json())

    # 3. Check session
    sess_result = test(f"Check active session (room {args.room})", lambda: session.get(
        f"{args.url}/api/check-session.php",
        params={"api_key": args.key, "room_number": args.room},
        timeout=10
    ).json())

    if sess_result and sess_result.get("success"):
        data = sess_result.get("data", {})
        if data.get("has_active_session"):
            sess = data["session"]
            print(f"\n  ★ Active session found:")
            print(f"    Subject  : {sess.get('subject_code')} - {sess.get('subject_name')}")
            print(f"    Class    : {sess.get('class_name')}")
            print(f"    Teacher  : {sess.get('teacher_name')}")
            print(f"    Time     : {sess.get('start_time')} → {sess.get('end_time')}")
            print(f"    Students : {sess.get('total_students')} total, {sess.get('pending_students',0)} pending")

            students = data.get("students", [])
            with_enc  = sum(1 for s in students if s.get("has_encoding"))
            with_photo = sum(1 for s in students if s.get("has_photo"))
            print(f"\n  Student encoding status:")
            print(f"    With encoding : {with_enc}/{len(students)}")
            print(f"    With photo    : {with_photo}/{len(students)}")
            if with_enc == 0:
                print(f"\n  ⚠  No face encodings found!")
                print(f"     Steps to fix:")
                print(f"     1. Admin → Face Enrollment → upload photos for each student")
                print(f"     2. Run: python encode_faces.py --key {args.key}")
        else:
            print(f"\n  ℹ  No active session right now.")
            print(f"     The timetable shows no lecture scheduled at {datetime.now().strftime('%H:%M')} in room {args.room}.")
            print(f"     Either:")
            print(f"     a) Create a manual session: Admin → Dashboard → Create Session")
            print(f"     b) Add a timetable entry for the current time")

    # 4. Heartbeat
    test("Device heartbeat", lambda: session.post(
        f"{args.url}/api/device-heartbeat.php",
        json={"api_key": args.key, "mac_address": "DE:MO:LA:PT:OP:00"},
        timeout=10
    ).json())

    print("\n" + "=" * 60)
    print("  Test complete.")
    print("  If all tests passed, you're ready to run:")
    print(f"    python attendance_client.py --key {args.key} --room {args.room}")
    print("=" * 60 + "\n")


if __name__ == "__main__":
    main()
