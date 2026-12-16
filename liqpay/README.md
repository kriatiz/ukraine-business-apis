# LiqPay: оплата на сайті, callback і повернення

Статус прикладів: **перевірено за офіційною документацією** liqpay.ua/doc і офіційними SDK на GitHub (2026-12-16), з одним застереженням щодо алгоритму підпису (нижче).

## Ключі

Після реєстрації мерчанта ви отримуєте два ключі:

- `public_key`: ідентифікатор магазину, потрапляє у форму і видимий у браузері.
- `private_key`: секретний ключ, ним підписуються запити. Якщо він потрапив у листування, репозиторій чи код сторінки, вважайте його скомпрометованим: ним можна підписати навіть повернення коштів.

Тестові ключі починаються з `sandbox_`: гроші реально не списуються.

## Дві схеми

- **Клієнт-Сервер**: сайт відправляє покупця на сторінку оплати (HTML-форма POST на `https://www.liqpay.ua/api/3/checkout`). Для інтернет-магазину зазвичай досить цієї схеми.
- **Сервер-Сервер**: ваш сервер викликає `https://www.liqpay.ua/api/request` (статус, повернення, архів).

Обов'язкові параметри checkout: `version` (у таблиці параметрів 7), `public_key`, `action` (`pay`, `hold`, `subscribe`, `paydonate`), `amount`, `currency` (`UAH`, `USD`, `EUR`), `description`, `order_id` (до 255 символів). Необов'язкові, але потрібні на практиці: `server_url` (callback), `result_url` (повернення покупця).

## Підпис data і signature

1. `data` = base64 від JSON з параметрами (без переносів рядків).
2. `signature` = base64 від хешу рядка `private_key + data + private_key`.

**Застереження.** Формула в тексті документації вказує SHA3-256, а приклади коду на тих самих сторінках і офіційні SDK (`liqpay/sdk-php`, `liqpay/sdk-python`) рахують SHA-1. У прикладах алгоритм перемикається змінною `LIQPAY_SIGN_ALGO` (`sha1` за замовчуванням, як у SDK, або `sha3-256`). Звірте результат на sandbox-ключах або в тестовому інструменті документації, перш ніж іти в бойовий режим.

## Callback

LiqPay шле POST на `server_url` з полями `data` і `signature`. Ваш сервер рахує підпис від отриманого `data` за тією ж формулою і порівнює з `signature`. Лише після цього читайте `data`.

Фінальні статуси: `success`, `failure`, `error`, `reversed`, `subscribed`, `unsubscribed`. Проміжні: `processing`, `prepared`, `hold_wait`, а також стани верифікації (`3ds_verify`, `otp_verify`, `cvv_verify` та інші).

Чекліст перед запуском:

- у коді бойові ключі без `sandbox_`;
- `server_url` доступний ззовні по HTTPS, не закритий паролем чи антибот-захистом;
- підпис перевіряється в кожному callback;
- `amount` і `currency` з callback збігаються із замовленням, інакше замовлення не підтверджується.

Повернення: запит з `action = refund` на `https://www.liqpay.ua/api/request`, потрібні `version`, `public_key`, `order_id` і `amount` (повне або часткове).

## Тарифи

Перевірено 2026-12-16 на liqpay.ua/tariffs:

| Картки | Стандартний тариф |
|---|---|
| Українські | 1,3% |
| Закордонні | 2% |

## Приклади

| Файл | Що робить |
|---|---|
| [`examples/liqpay.py`](examples/liqpay.py) | формує форму оплати і перевіряє callback (Python 3.10+) |
| [`examples/checkout.php`](examples/checkout.php) | HTML-форма оплати |
| [`examples/callback.php`](examples/callback.php) | обробник `server_url` |
| [`examples/liqpay_sign.php`](examples/liqpay_sign.php) | спільна функція підпису |

Для CMS (OpenCart, WooCommerce, PrestaShop, Magento та інших) LiqPay дає офіційні модулі на сторінці модулів.

## Джерела

- Checkout: https://www.liqpay.ua/doc/api/internet_acquiring/checkout
- Callback: https://www.liqpay.ua/doc/api/callback
- Тарифи: https://www.liqpay.ua/tariffs
- Офіційний PHP SDK: https://github.com/liqpay/sdk-php
- Офіційний Python SDK: https://github.com/liqpay/sdk-python
