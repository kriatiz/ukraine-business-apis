"""PrivatBank (Pryvat24 for business) API: account transactions for a date range, with paging.

    export PRIVAT_TOKEN=...
    python3 transactions.py 01-12-2026 [16-12-2026] [UA...account]
"""
import os
import sys
import time

import requests

API = "https://acp.privatbank.ua"
HEADERS = {
    "User-Agent": os.environ.get("PRIVAT_APP_NAME", "my-crm"),  # required: client application name
    "token": os.environ["PRIVAT_TOKEN"],
    "Content-Type": "application/json;charset=utf8",
}


def transactions(start_date: str, end_date: str | None = None, acc: str | None = None) -> list:
    """Dates in DD-MM-YYYY format. Without acc, all active accounts are returned."""
    params = {"startDate": start_date, "limit": 100}  # default 20, max 500, 100 recommended
    if end_date:
        params["endDate"] = end_date
    if acc:
        params["acc"] = acc
    result = []
    while True:
        resp = requests.get(f"{API}/api/statements/transactions", headers=HEADERS, params=params, timeout=60)
        resp.raise_for_status()
        data = resp.json()
        if data.get("status") != "SUCCESS":
            raise RuntimeError(data)
        result.extend(data.get("transactions", []))
        if not data.get("exist_next_page"):
            return result
        params["followId"] = data["next_page_id"]
        time.sleep(1)  # the bank recommends not more than 1 request per second


if __name__ == "__main__":
    start = sys.argv[1] if len(sys.argv) > 1 else "01-12-2026"
    end = sys.argv[2] if len(sys.argv) > 2 else None
    account = sys.argv[3] if len(sys.argv) > 3 else None
    for t in transactions(start, end, account):
        # TRANTYPE: C = credit (incoming), D = debit. REF + REFN identify a payment uniquely.
        print(t.get("DATE_TIME_DAT_OD_TIM_P"), t.get("TRANTYPE"), t.get("SUM"), t.get("CCY"), t.get("OSND"))
