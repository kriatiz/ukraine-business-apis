# Ukraine Business APIs: a practical integration guide

[Українська версія](README.md) (main, more detailed)

A developer guide for connecting Ukrainian small businesses (online shops, service companies, bots, CRMs) to the services they use every day: Nova Poshta, monobank, PrivatBank, Checkbox (software cash register, PRRO), Vchasno (e-document exchange), KeyCRM, LiqPay, WayForPay, NovaPay. For each service: where to get the key, base URL and headers, limits, webhook signature checks, minimal PHP 8 (cURL) and Python 3 (requests) examples, and links to official docs. Facts were checked against official sources on 2026-12-16. Provider pages are in Ukrainian; code comments are in English.

## Comparison table

Fees change. The "Price" column was checked on 2026-12-16 on the official pricing pages.

| Service | Used for | Auth | Webhooks and signature | Test environment | Price (checked 2026-12-16) | Code in repo |
|---|---|---|---|---|---|---|
| [Nova Poshta](nova-poshta/README.md) | waybills (TTN), branches, cost, tracking | `apiKey` in JSON body | polling, up to 100 waybills per request | no separate one | API key is free | partial (reference data) |
| [monobank acquiring](monobank/README.md) | card payments on a website (plata by mono) | `X-Token` | yes, `X-Sign` (ECDSA, SHA-256) | yes, test token from api.monobank.ua | 1.3% UA cards, 2% foreign | yes |
| [monobank personal](monobank/README.md) | FOP statement, incoming payments | `X-Token` | yes, unsigned | no | not stated separately | yes |
| [Checkbox](checkbox/README.md) | fiscal receipts (PRRO) | cashier Bearer JWT + `X-License-Key` | available, see Swagger | test register and cashier | from 348 UAH/month per register | yes |
| [Vchasno EDO](vchasno/README.md) | invoices, acts, contracts, qualified e-signatures | `Authorization: <token>` | no, poll with `changed_from` | 30-day trial via API | 1,800 UAH/year (FOP) or 9,000 UAH/year + 9 UAH/document | yes |
| [PrivatBank](privatbank/README.md) | balances, statements, payments | `token` + `User-Agent` | no, polling | no | free; companies need "Бізнес Комфорт" or "Бізнес ПРО" plan | yes (statements) |
| [KeyCRM](keycrm/README.md) | orders, buyers, products | Bearer | outgoing, unsigned | no | from $19/month | yes |
| [LiqPay](liqpay/README.md) | card payments on a website | `data` + `signature` | yes, same signature | yes, `sandbox_` keys | 1.3% UA cards, 2% foreign | yes |
| [WayForPay](wayforpay/README.md) | card payments on a website | HMAC_MD5 | yes, HMAC_MD5 + mandatory reply | test merchant | 2% per successful payment | yes |
| [NovaPay](novapay/README.md) | card payments, Nova Poshta cash on delivery | RSA `x-sign` | postback to `callback_url` | yes, `api-qecom.novapay.ua` | could not verify | partial (session) |

"FOP" is a Ukrainian sole proprietor.

## Quick start

```bash
git clone https://github.com/Gunner91/ukraine-business-apis.git
cd ukraine-business-apis
python3 -m pip install requests
export MONO_ACQ_TOKEN=...   # test token from api.monobank.ua
export MONO_WEBHOOK_URL=https://example.com/mono/webhook
python3 monobank/examples/create_invoice.py 1001 150.00
```

Each example is one file, reads secrets from environment variables and needs no framework. Only two need extra packages: `ecdsa` (monobank webhook check, as in the bank's official example) and `cryptography` (NovaPay RSA signature).

## Typical flow

```mermaid
sequenceDiagram
    autonumber
    participant Buyer
    participant Shop as Website or bot
    participant CRM as KeyCRM
    participant Pay as monobank / LiqPay / WayForPay
    participant PRRO as Checkbox
    participant NP as Nova Poshta
    participant EDO as Vchasno

    Buyer->>Shop: places an order
    Shop->>CRM: POST /order
    Shop->>Pay: creates invoice or payment form
    Pay->>Shop: webhook (verify signature)
    Shop->>CRM: POST /order/{id}/payment
    Shop->>PRRO: POST /api/v1/receipts/sell
    Shop->>NP: InternetDocument.save (waybill)
    Shop->>EDO: B2B: POST /api/v2/documents
    EDO-->>Shop: status 7008 via polling
```

Details for each step are in the Ukrainian README, section "Типові сценарії".

## FAQ

**How do I accept card payments on a website in Ukraine?**
Use internet acquiring from monobank (plata by mono), LiqPay or WayForPay. Your server creates an invoice (monobank) or a signed form (LiqPay, WayForPay), the buyer pays on the provider's page, and the provider sends a webhook to your server.

**What are the acquiring fees of monobank, LiqPay and WayForPay?**
As of 2026-12-16 on the official pages: monobank 1.3% for Ukrainian cards and 2% for foreign cards, LiqPay 1.3% and 2%, WayForPay 2% per successful payment. Check your own rate in the merchant dashboard.

**How do I get a Nova Poshta API key and create a waybill (TTN) from my site?**
Business account at new.novaposhta.ua → Settings → Security → create a key. Waybills are created with `InternetDocument.save` at `https://api.novaposhta.ua/v2.0/json/`.

**How do I issue a fiscal receipt automatically after an online payment?**
After a successful payment webhook, call Checkbox: cashier sign-in, make sure a shift is open, `POST /api/v1/receipts/sell` with a `CASHLESS` payment, then wait for status `DONE`.

**How do I get a FOP bank statement via the monobank or PrivatBank API?**
monobank: personal token from api.monobank.ua, `/personal/statement/{account}/{from}/{to}`, not more than once per 60 seconds. PrivatBank: token from "Облік та звіти" → "Інтеграція (Автоклієнт)", `/api/statements/transactions` at `acp.privatbank.ua`, free for FOP on any plan.

**How much does the Vchasno API cost?**
The "Integration" plan: 1,800 UAH per year for FOP or 9,000 UAH for a company, plus 9 UAH per document (checked 2026-12-16). A 30-day trial can be activated through the API once per company.

**How do I verify that a payment webhook is genuine?**
monobank: ECDSA signature in `X-Sign`, key from `/api/merchant/pubkey`. LiqPay: recompute `signature` from the received `data`. WayForPay: HMAC_MD5 over the documented fields. KeyCRM does not sign webhooks: add your own secret header. Always compare the amount and order number too.

## License

[MIT](LICENSE)

## About and maintainer

Maintained by KRIATIZ, a Ukrainian team building websites, Telegram bots and integrations for small businesses. Longer step-by-step guides: [kriatiz.com/en](https://kriatiz.com/en/) (Ukrainian: [kriatiz.com](https://kriatiz.com/)).
