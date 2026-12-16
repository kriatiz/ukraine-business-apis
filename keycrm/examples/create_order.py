"""KeyCRM OpenAPI: create an order from a website or bot, then add a payment.

    export KEYCRM_API_KEY=...
    export KEYCRM_SOURCE_ID=1     # GET /order/source lists available sources
    python3 create_order.py
"""
import os
import time

import requests

API = "https://openapi.keycrm.app/v1"
HEADERS = {
    "Authorization": f"Bearer {os.environ['KEYCRM_API_KEY']}",
    "Accept": "application/json",
}


def call(method: str, path: str, **kwargs) -> dict:
    for attempt in range(3):
        resp = requests.request(method, f"{API}{path}", headers=HEADERS, timeout=30, **kwargs)
        if resp.status_code == 429:  # limit: 20 requests per minute per API key
            time.sleep(10 * (attempt + 1))
            continue
        resp.raise_for_status()
        return resp.json()
    raise RuntimeError("KeyCRM rate limit")


if __name__ == "__main__":
    order = call(
        "POST",
        "/order",
        json={
            "source_id": int(os.environ.get("KEYCRM_SOURCE_ID", "1")),  # required
            "source_uuid": "site-1001",  # order number in your system
            "buyer": {"full_name": "Тарас Шевченко", "phone": "+380501112233", "email": "buyer@example.com"},  # required
            "products": [{"sku": "SKU-1", "name": "Товар", "price": 150.0, "quantity": 1}],
            "shipping": {"shipping_service": "Нова Пошта", "shipping_address_city": "Одеса"},
            # All times in KeyCRM are UTC.
        },
    )
    print("order id:", order.get("id"))

    payment = call(
        "POST",
        f"/order/{order['id']}/payment",
        json={"payment_method": "monobank", "amount": 150.0, "status": "paid", "description": "invoice p2_..."},
    )
    print("payment:", payment)

    # Orders in statuses 1 and 4 (status ids are shown in CRM settings):
    print(call("GET", "/order", params={"filter[status_id]": "1,4", "limit": 15}))
