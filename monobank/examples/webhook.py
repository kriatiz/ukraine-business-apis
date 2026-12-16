"""monobank acquiring webhook endpoint with X-Sign (ECDSA, SHA-256) verification.

Standard library HTTP server, for demonstration. Put it behind HTTPS (nginx, Caddy) in production.

    pip install requests ecdsa
    export MONO_ACQ_TOKEN=...
    python3 webhook.py   # listens on :8080
"""
import base64
import hashlib
import json
import os
from http.server import BaseHTTPRequestHandler, HTTPServer

import ecdsa
import requests

_pubkey_cache = {"key": None}


def mono_pubkey(refresh: bool = False) -> str:
    if refresh or not _pubkey_cache["key"]:
        resp = requests.get(
            "https://api.monobank.ua/api/merchant/pubkey",
            headers={"X-Token": os.environ["MONO_ACQ_TOKEN"]},
            timeout=15,
        )
        resp.raise_for_status()
        _pubkey_cache["key"] = resp.json()["key"]  # base64-encoded PEM
    return _pubkey_cache["key"]


def mono_verify(body: bytes, x_sign_b64: str, pubkey_b64: str) -> bool:
    try:
        vk = ecdsa.VerifyingKey.from_pem(base64.b64decode(pubkey_b64).decode())
        return vk.verify(
            base64.b64decode(x_sign_b64),
            body,
            sigdecode=ecdsa.util.sigdecode_der,
            hashfunc=hashlib.sha256,
        )
    except (ecdsa.BadSignatureError, ValueError):
        return False


class Handler(BaseHTTPRequestHandler):
    def do_POST(self):
        body = self.rfile.read(int(self.headers.get("Content-Length", 0)))  # raw bytes
        x_sign = self.headers.get("X-Sign", "")
        ok = bool(x_sign) and (
            mono_verify(body, x_sign, mono_pubkey())
            or mono_verify(body, x_sign, mono_pubkey(refresh=True))  # key may be rotated
        )
        if not ok:
            self.send_response(400)
            self.end_headers()
            return
        event = json.loads(body)
        # Webhooks may arrive out of order: compare modifiedDate or re-check the invoice status.
        print("mono webhook:", event.get("invoiceId"), event.get("status"), event.get("reference"))
        self.send_response(200)
        self.end_headers()
        self.wfile.write(b"ok")


if __name__ == "__main__":
    HTTPServer(("0.0.0.0", int(os.environ.get("PORT", "8080"))), Handler).serve_forever()
