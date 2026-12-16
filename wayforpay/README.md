# WayForPay: Purchase, serviceUrl і повернення

Статус прикладів: **перевірено за офіційною документацією** wiki.wayforpay.com (2026-12-16).

## Дані мерчанта

Для модуля і API потрібні **Merchant Login** (`merchantAccount`) і **Merchant Secret Key**. Вони в кабінеті: «Налаштування магазину» → «Ваш магазин» → блок «Реквізити мерчанта». Secret Key не передавайте у листуванні і не кладіть у репозиторій.

Після створення магазин працює в тестовому режимі. Щоб гроші надходили на рахунок, магазин треба активувати («Налаштування магазину» → «Активація»), а сайт має відповідати вимогам WayForPay (реквізити продавця, умови повернення, доставки й оплати, публічна оферта).

Для перевірки інтеграції WayForPay публікує тестовий мерчант `test_merch_n1` і його ключ на сторінці «Тестові реквізити».

## Purchase: форма оплати

Форма відправляється POST-ом на `https://secure.wayforpay.com/pay`.

Обов'язкові поля: `merchantAccount`, `merchantDomainName`, `merchantTransactionSecureType` (значення `AUTO`), `merchantSignature`, `orderReference`, `orderDate`, `amount`, `currency`, `productName[]`, `productPrice[]`, `productCount[]`. Необов'язкові: `serviceUrl` (куди WayForPay шле результат) і `returnUrl` (куди повернути покупця).

Підпис `merchantSignature`: HMAC_MD5 з Secret Key від рядка UTF-8, де через `;` стоять:

```
merchantAccount;merchantDomainName;orderReference;orderDate;amount;currency;productName[0..n];productCount[0..n];productPrice[0..n]
```

Найчастіша помилка підпису: сума в рядку записана інакше, ніж у формі (наприклад `150` проти `150.00`).

## serviceUrl

WayForPay надсилає результат оплати POST-запитом з JSON. Перевірка підпису: HMAC_MD5 від

```
merchantAccount;orderReference;amount;currency;authCode;cardPan;transactionStatus;reasonCode
```

Успішна оплата має `transactionStatus` = `Approved`.

Ваш сервер має відповісти JSON:

```json
{"orderReference": "...", "status": "accept", "time": 1415379863, "signature": "..."}
```

де `signature` = HMAC_MD5 від `orderReference;status;time`. Без правильної відповіді WayForPay повторює запит до 4 днів.

## Повернення

POST на `https://api.wayforpay.com/api` з `transactionType = REFUND`, `merchantAccount`, `orderReference`, `amount`, `currency`, `comment`, `merchantSignature`, `apiVersion` (1). Підпис: `merchantAccount;orderReference;amount;currency`. У відповіді `transactionStatus` (`Refunded`, `Voided` або `Declined`), `reason`, `reasonCode`.

Повернення також робиться вручну в кабінеті: «Транзакції» → кнопка повернення навпроти платежу.

## Тарифи

Перевірено 2026-12-16 на сторінці «Комісія» довідки WayForPay:

| Що | Умова |
|---|---|
| Комісія | 2%, лише за успішні платежі |
| Підключення | безкоштовне |
| Повернення | без додаткової комісії |

Для окремих видів діяльності комісію розглядають індивідуально.

## Приклади

- [`examples/wayforpay.py`](examples/wayforpay.py) (Python 3.10+): поля форми, перевірка serviceUrl і відповідь, повернення.
- [`examples/wayforpay.php`](examples/wayforpay.php): те саме, файл працює і як CLI, і як веб-обробник serviceUrl.

## Джерела

- Purchase: https://wiki.wayforpay.com/view/852102
- Refund: https://wiki.wayforpay.com/view/852115
- Тестові реквізити: https://wiki.wayforpay.com/view/852472
- Комісія: https://help.wayforpay.com/uk/view/3342384
