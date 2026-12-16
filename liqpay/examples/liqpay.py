"""LiqPay: checkout form (data + signature) and callback verification.

Signature = base64(hash(private_key + data + private_key)).
The docs text gives sha3-256; the official SDKs (github.com/liqpay/sdk-php, sdk-python) use sha1.
Choose with LIQPAY_SIGN_ALGO=sha1|sha3-256 and check the result with sandbox keys.

    export LIQPAY_PUBLIC_KEY=sandbox_... LIQPAY_PRIVATE_KEY=sandbox_...
    python3 liqpay.py
"""
import base64
import hashlib
import hmac
import json
import os

PUBLIC_KEY = os.environ["LIQPAY_PUBLIC_KEY"]
PRIVATE_KEY = os.environ["LIQPAY_PRIVATE_KEY"]
ALGO = os.environ.get("LIQPAY_SIGN_ALGO", "sha1")


def sign(data_b64: str) -> str:
    raw = (PRIVATE_KEY + data_b64 + PRIVATE_KEY).encode()
    digest = hashlib.sha3_256(raw).digest() if ALGO == "sha3-256" else hashlib.sha1(raw).digest()
    return base64.b64encode(digest).decode()


def checkout_fields(order_id: str, amount: float, description: str, server_url: str, result_url: str) -> dict:
    params = {
        "version": 7,  # the parameter table gives 7; some examples still use 3
        "public_key": PUBLIC_KEY,
        "action": "pay",
        "amount": amount,
        "currency": "UAH",
        "description": description,
        "order_id": order_id,
        "server_url": server_url,  # callback (POST data + signature)
        "result_url": result_url,  # where the buyer returns
    }
    data = base64.b64encode(json.dumps(params, ensure_ascii=False).encode()).decode()  # no line breaks
    return {"data": data, "signature": sign(data)}


def verify_callback(data_b64: str, signature: str) -> dict | None:
    """Returns decoded callback data if the signature is valid, else None."""
    if not hmac.compare_digest(sign(data_b64), signature):
        return None
    return json.loads(base64.b64decode(data_b64))


if __name__ == "__main__":
    f = checkout_fields("1001", 150.0, "Замовлення 1001", "https://example.com/liqpay/callback", "https://example.com/thank-you")
    print(
        '<form method="POST" action="https://www.liqpay.ua/api/3/checkout" accept-charset="utf-8">\n'
        f'  <input type="hidden" name="data" value="{f["data"]}"/>\n'
        f'  <input type="hidden" name="signature" value="{f["signature"]}"/>\n'
        '  <button type="submit">Оплатити</button>\n</form>'
    )
    # In the callback handler: payload = verify_callback(request.form["data"], request.form["signature"])
    # then check payload["status"] == "success", order_id, amount and currency against your order.
