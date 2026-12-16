"""Vchasno EDO API: upload a PDF and poll document changes.

Requires the "Integration" tariff (or the one-time 30-day trial) for the company.

    export VCHASNO_TOKEN=...
    python3 edo_sync.py upload 2893102110_3235608644_20261216_Act_A-001.pdf
    python3 edo_sync.py changes 2026-12-16T09:00
"""
import os
import sys
import time

import requests

API = "https://edo.vchasno.ua"
HEADERS = {"Authorization": os.environ.get("VCHASNO_TOKEN", "")}  # token without "Bearer"


def request(method: str, path: str, **kwargs) -> requests.Response:
    for attempt in range(5):
        resp = requests.request(method, f"{API}{path}", headers=HEADERS, timeout=60, **kwargs)
        if resp.status_code == 429:  # limit: 10 requests per second per company
            time.sleep(1 + attempt)
            continue
        resp.raise_for_status()
        return resp
    raise RuntimeError("rate limit: too many retries")


def upload(path: str) -> dict:
    # File name format "<edrpou_owner>_<edrpou_recipient>_<YYYYMMDD>_<title>_<number>.pdf"
    # lets Vchasno fill document metadata automatically.
    with open(path, "rb") as f:
        resp = request(
            "POST",
            "/api/v2/documents",
            params={"first_sign_by": "owner", "expected_owner_signatures": 1, "expected_recipient_signatures": 1},
            files={"file": f},
        )
    return resp.json()


def changes(changed_from: str) -> list:
    docs, cursor = [], None
    while True:
        params = {"changed_from": changed_from}
        if cursor:
            params["cursor"] = cursor
        data = request("GET", "/api/v2/documents", params=params).json()
        docs.extend(data.get("documents", []))
        cursor = data.get("next_cursor")
        if not cursor:
            return docs


def statuses(document_ids: list) -> list:
    # Up to 500 ids per request. 7008 = all expected signatures are present, 7006 = rejected.
    return request("POST", "/api/v2/documents/statuses", json={"document_ids": document_ids}).json()["data_list"]


if __name__ == "__main__":
    cmd = sys.argv[1] if len(sys.argv) > 1 else "changes"
    if cmd == "upload":
        print(upload(sys.argv[2]))
    else:
        # Next sync window: start of the previous run minus ~5 minutes (index delay).
        for d in changes(sys.argv[2] if len(sys.argv) > 2 else "2026-12-01"):
            print(d.get("id"), d.get("status"), d.get("title"))
