"""KeyCRM outgoing webhook receiver ("Send HTTP request" automation action).

KeyCRM does not sign webhooks. This example relies on a custom header you add in the
automation settings (up to 20 custom headers are allowed), e.g. "X-Webhook-Secret: <random>".

    export KEYCRM_WEBHOOK_SECRET=...
    python3 webhook_receiver.py   # listens on :8081
"""
import hmac
import json
import os
from http.server import BaseHTTPRequestHandler, HTTPServer

SECRET = os.environ.get("KEYCRM_WEBHOOK_SECRET", "")


class Handler(BaseHTTPRequestHandler):
    def do_POST(self):
        got = self.headers.get("X-Webhook-Secret", "")
        if not SECRET or not hmac.compare_digest(SECRET, got):
            self.send_response(403)  # 4xx: KeyCRM will not retry
            self.end_headers()
            return
        body = self.rfile.read(int(self.headers.get("Content-Length", 0)))
        payload = json.loads(body or b"{}")
        # Default body: {"event": ..., "context": ...}. Timeout is 10 s: answer fast, queue slow work.
        print("keycrm event:", payload.get("event"))
        self.send_response(200)
        self.end_headers()
        self.wfile.write(b"ok")


if __name__ == "__main__":
    HTTPServer(("0.0.0.0", int(os.environ.get("PORT", "8081"))), Handler).serve_forever()
