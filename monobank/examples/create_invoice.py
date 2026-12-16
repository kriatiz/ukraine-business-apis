"""monobank acquiring (plata by mono): create an invoice and print the payment page URL.

Usage:
    export MONO_ACQ_TOKEN=...          # token from web.monobank.ua (or test token from api.monobank.ua)
    export MONO_WEBHOOK_URL=https://example.com/mono/webhook
    python3 create_invoice.py 1001 150.00
"""
import os
import sys
from decimal import Decimal

import requests

API = "https://api.monobank.ua"


def create_invoice(order_id: str, amount_uah: Decimal) -> dict:
    body = {
        "amount": int(amount_uah * 100),  # minimal units: kopecks
        "ccy": 980,  # UAH, ISO 4217
        "merchantPaymInfo": {
            "reference": order_id,
            "destination": f"Оплата замовлення {order_id}",
        },
        "redirectUrl": os.environ.get("MONO_REDIRECT_URL", "https://example.com/thank-you"),
        "webHookUrl": os.environ["MONO_WEBHOOK_URL"],
        "validity": 3600,  # seconds; default is 24 hours
    }
    resp = requests.post(
        f"{API}/api/merchant/invoice/create",
        json=body,
        headers={"X-Token": os.environ["MONO_ACQ_TOKEN"]},
        timeout=30,
    )
    resp.raise_for_status()
    return resp.json()  # {"invoiceId": "...", "pageUrl": "..."}


def invoice_status(invoice_id: str) -> dict:
    resp = requests.get(
        f"{API}/api/merchant/invoice/status",
        params={"invoiceId": invoice_id},
        headers={"X-Token": os.environ["MONO_ACQ_TOKEN"]},
        timeout=30,
    )
    resp.raise_for_status()
    return resp.json()


if __name__ == "__main__":
    order = sys.argv[1] if len(sys.argv) > 1 else "1001"
    amount = Decimal(sys.argv[2] if len(sys.argv) > 2 else "1.00")
    inv = create_invoice(order, amount)
    print("invoiceId:", inv["invoiceId"])
    print("pay here:", inv["pageUrl"])
    print("status:", invoice_status(inv["invoiceId"]).get("status"))
