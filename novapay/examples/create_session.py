"""NovaPay acquiring: create a payment session with an RSA-signed request (x-sign header).

Signature: RSA, SHA-256 over the exact request body bytes, base64.
Defaults target the test server; the test merchant_id and test private key are published
on https://novapay.readme.io/reference/authentication.

    pip install requests cryptography
    export NOVAPAY_PRIVATE_KEY_FILE=merchant_key.pem
    export NOVAPAY_MERCHANT_ID=2
    python3 create_session.py
"""
import base64
import json
import os

import requests
from cryptography.hazmat.primitives import hashes, serialization
from cryptography.hazmat.primitives.asymmetric import padding

API = os.environ.get("NOVAPAY_API", "https://api-qecom.novapay.ua")  # test server


def signed_post(path: str, payload: dict) -> dict:
    body = json.dumps(payload, ensure_ascii=False, separators=(",", ":")).encode("utf-8")
    with open(os.environ["NOVAPAY_PRIVATE_KEY_FILE"], "rb") as f:
        key = serialization.load_pem_private_key(f.read(), password=None)
    sig = base64.b64encode(key.sign(body, padding.PKCS1v15(), hashes.SHA256())).decode()
    # Send the same bytes that were signed.
    resp = requests.post(
        f"{API}{path}",
        data=body,
        headers={"Content-Type": "application/json", "x-sign": sig},
        timeout=30,
    )
    resp.raise_for_status()
    return resp.json()


if __name__ == "__main__":
    session = signed_post(
        "/v1/session",
        {
            "merchant_id": os.environ.get("NOVAPAY_MERCHANT_ID", "2"),  # required
            "client_phone": "+380501112233",  # required, with country code
            "client_first_name": "Тарас",
            "client_last_name": "Шевченко",
            "callback_url": "https://example.com/novapay/postback",  # POST with session data after payment
            "success_url": "https://example.com/thank-you",
            "fail_url": "https://example.com/payment-failed",
            "metadata": {"source_name": "my-shop"},  # returned in the postback
        },
    )
    print("session id:", session.get("id"))
    # Next step: POST /v1/payment (Add payment) with order data to get the payment page URL.
    # Its body fields are in https://novapay.readme.io/reference/add-payment
