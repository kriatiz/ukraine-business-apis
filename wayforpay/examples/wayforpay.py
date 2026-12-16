"""WayForPay: Purchase form fields, serviceUrl verification/answer and refund.

All signatures are HMAC_MD5 with the Merchant Secret Key over ";"-joined UTF-8 strings.

    export WFP_MERCHANT_ACCOUNT=test_merch_n1 WFP_SECRET_KEY=... WFP_DOMAIN=example.com
    python3 wayforpay.py
"""
import hashlib
import hmac
import os
import time

import requests

ACCOUNT = os.environ["WFP_MERCHANT_ACCOUNT"]
SECRET = os.environ["WFP_SECRET_KEY"].encode()
DOMAIN = os.environ.get("WFP_DOMAIN", "example.com")


def sign(parts: list) -> str:
    return hmac.new(SECRET, ";".join(str(p) for p in parts).encode("utf-8"), hashlib.md5).hexdigest()


def purchase_fields(order_ref: str, items: list, service_url: str, return_url: str) -> list:
    """Returns (name, value) pairs for an HTML form POSTed to https://secure.wayforpay.com/pay."""
    order_date = int(time.time())
    # Format amounts identically in the signature and in the form ("150" vs "150.00" breaks the signature).
    amount = f"{sum(i['price'] * i['count'] for i in items):.2f}"
    names = [i["name"] for i in items]
    counts = [str(i["count"]) for i in items]
    prices = [f"{i['price']:.2f}" for i in items]
    signature = sign([ACCOUNT, DOMAIN, order_ref, order_date, amount, "UAH", *names, *counts, *prices])
    fields = [
        ("merchantAccount", ACCOUNT),
        ("merchantDomainName", DOMAIN),
        ("merchantTransactionSecureType", "AUTO"),
        ("merchantSignature", signature),
        ("orderReference", order_ref),
        ("orderDate", order_date),
        ("amount", amount),
        ("currency", "UAH"),
        ("serviceUrl", service_url),
        ("returnUrl", return_url),
    ]
    for n, c, p in zip(names, counts, prices):
        fields += [("productName[]", n), ("productPrice[]", p), ("productCount[]", c)]
    return fields


def handle_service_url(body: dict) -> dict | None:
    """Verify the serviceUrl JSON callback; return the JSON answer WayForPay expects, or None if forged."""
    expected = sign([body.get(k, "") for k in (
        "merchantAccount", "orderReference", "amount", "currency",
        "authCode", "cardPan", "transactionStatus", "reasonCode",
    )])
    if not hmac.compare_digest(expected, str(body.get("merchantSignature", ""))):
        return None
    # if body["transactionStatus"] == "Approved": mark_order_paid(body["orderReference"], body["amount"])
    now = int(time.time())
    # Without this answer WayForPay keeps resending the callback (up to 4 days).
    return {
        "orderReference": body["orderReference"],
        "status": "accept",
        "time": now,
        "signature": sign([body["orderReference"], "accept", now]),
    }


def refund(order_ref: str, amount: str, comment: str) -> dict:
    req = {
        "transactionType": "REFUND",
        "merchantAccount": ACCOUNT,
        "orderReference": order_ref,
        "amount": amount,
        "currency": "UAH",
        "comment": comment,
        "merchantSignature": sign([ACCOUNT, order_ref, amount, "UAH"]),
        "apiVersion": 1,
    }
    resp = requests.post("https://api.wayforpay.com/api", json=req, timeout=30)
    resp.raise_for_status()
    return resp.json()


if __name__ == "__main__":
    for name, value in purchase_fields(
        f"1001-{int(time.time())}",
        [{"name": "Товар", "price": 150.0, "count": 1}],
        "https://example.com/wfp/service",
        "https://example.com/thank-you",
    ):
        print(f'<input type="hidden" name="{name}" value="{value}"/>')
