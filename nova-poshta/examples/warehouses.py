"""Nova Poshta API: list warehouses (branches and parcel lockers) in a city.

Usage:
    export NP_API_KEY=...
    python3 warehouses.py "Одеса"
"""
import json
import os
import sys

import requests

API_URL = "https://api.novaposhta.ua/v2.0/json/"


def np_call(model: str, method: str, props: dict) -> list:
    payload = {
        "apiKey": os.environ["NP_API_KEY"],
        "modelName": model,
        "calledMethod": method,
        "methodProperties": props,
    }
    resp = requests.post(API_URL, json=payload, timeout=30)
    resp.raise_for_status()
    body = resp.json()
    # The API answers HTTP 200 even on errors: always check "success" and "errors".
    if not body.get("success"):
        raise RuntimeError(f"Nova Poshta error: {body.get('errors')}")
    return body.get("data", [])


if __name__ == "__main__":
    city = sys.argv[1] if len(sys.argv) > 1 else "Одеса"
    rows = np_call("AddressGeneral", "getWarehouses", {"CityName": city, "Limit": "50"})
    # Response field names are listed in the official docs (developers.novaposhta.ua).
    for row in rows:
        print(json.dumps(row, ensure_ascii=False))
