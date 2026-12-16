"""monobank personal API: account list and statement for the last 7 days.

The personal token is for your own accounts only (including FOP accounts).
Rate limit: client-info and statement, not more than once per 60 seconds.

    export MONO_PERSONAL_TOKEN=...
    python3 personal_statement.py
"""
import os
import time

import requests

API = "https://api.monobank.ua"
HEADERS = {"X-Token": os.environ["MONO_PERSONAL_TOKEN"]}


def client_info() -> dict:
    resp = requests.get(f"{API}/personal/client-info", headers=HEADERS, timeout=30)
    resp.raise_for_status()
    return resp.json()


def statement(account: str, date_from: int, date_to: int) -> list:
    # Max period: 31 days + 1 hour (2682000 seconds).
    resp = requests.get(
        f"{API}/personal/statement/{account}/{date_from}/{date_to}", headers=HEADERS, timeout=30
    )
    resp.raise_for_status()
    return resp.json()


if __name__ == "__main__":
    info = client_info()
    for acc in info.get("accounts", []):
        print("account:", acc)
    time.sleep(61)  # respect the 60-second limit before the next personal call
    now = int(time.time())
    for item in statement("0", now - 7 * 86400, now):  # "0" = default account
        # amount is in minimal currency units (kopecks)
        print(item["time"], item["amount"], item.get("description"))
