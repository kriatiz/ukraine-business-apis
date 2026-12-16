"""Checkbox PRRO API: cashier sign-in, open shift if needed, fiscal receipt for a card payment.

Never test on a live cash register and live cashier: test receipts go to the tax service.
Use the test credentials published by Checkbox.

    export CHECKBOX_LOGIN=... CHECKBOX_PASSWORD=... CHECKBOX_LICENSE_KEY=...
    python3 sell_receipt.py
"""
import os
import time
import uuid

import requests

API = "https://api.checkbox.ua"
BASE_HEADERS = {
    "X-Client-Name": os.environ.get("CHECKBOX_CLIENT_NAME", "my-shop-integration"),
    "X-Client-Version": os.environ.get("CHECKBOX_CLIENT_VERSION", "1.0.0"),
}


def signin() -> str:
    resp = requests.post(
        f"{API}/api/v1/cashier/signin",
        json={"login": os.environ["CHECKBOX_LOGIN"], "password": os.environ["CHECKBOX_PASSWORD"]},
        headers=BASE_HEADERS,
        timeout=30,
    )
    resp.raise_for_status()
    return resp.json()["access_token"]  # JWT, send as Bearer


def auth(token: str, with_license: bool = False) -> dict:
    h = dict(BASE_HEADERS, Authorization=f"Bearer {token}")
    if with_license:
        h["X-License-Key"] = os.environ["CHECKBOX_LICENSE_KEY"]
    return h


def ensure_shift(token: str) -> None:
    cur = requests.get(f"{API}/api/v1/cashier/shift", headers=auth(token), timeout=30)
    cur.raise_for_status()
    shift = cur.json() if cur.content else None
    if not shift or shift.get("status") in ("CLOSED", "CLOSING"):
        r = requests.post(f"{API}/api/v1/shifts", json={}, headers=auth(token, True), timeout=30)
        r.raise_for_status()  # 202: opening is asynchronous
    for _ in range(30):
        shift = requests.get(f"{API}/api/v1/cashier/shift", headers=auth(token), timeout=30).json()
        if shift and shift.get("status") == "OPENED":
            return
        time.sleep(2)
    raise RuntimeError("shift was not opened")


def sell(token: str, order_id: str, name: str, price_kop: int, qty: int, email: str | None) -> dict:
    receipt_id = str(uuid.uuid4())  # unique UUID per receipt (required by the spec); store it with the order
    body = {
        "id": receipt_id,
        "order_id": order_id,
        "goods": [
            {
                "good": {"code": f"SKU-{order_id}", "name": name, "price": price_kop},
                "quantity": qty * 1000,  # 1 pc = 1000
            }
        ],
        "payments": [{"type": "CASHLESS", "value": price_kop * qty}],
    }
    if email:
        body["delivery"] = {"emails": [email]}
    r = requests.post(f"{API}/api/v1/receipts/sell", json=body, headers=auth(token), timeout=30)
    r.raise_for_status()
    for _ in range(30):
        rec = requests.get(f"{API}/api/v1/receipts/{receipt_id}", headers=auth(token), timeout=30).json()
        if rec.get("status") in ("DONE", "ERROR", "CANCELLED"):
            return rec
        time.sleep(2)
    raise RuntimeError("receipt is still processing")


if __name__ == "__main__":
    tok = signin()
    ensure_shift(tok)
    receipt = sell(tok, "1001", "Товар з сайту", price_kop=15000, qty=1, email=os.environ.get("BUYER_EMAIL"))
    print(receipt["status"], receipt.get("fiscal_code"), receipt.get("tax_url"))
