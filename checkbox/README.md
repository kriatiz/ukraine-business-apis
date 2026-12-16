# Checkbox API: фіскальний чек ПРРО з сайту

Статус прикладів: **перевірено за OpenAPI-специфікацією** `https://api.checkbox.ua/api/openapi.json` (2026-12-16).

## Що потрібно

- Каса (форма 1-ПРРО) і касир (форма 5-ПРРО), зареєстровані в кабінеті my.checkbox.ua.
- Логін і пароль касира (або PIN-код касира для `POST /api/v1/cashier/signinPinCode`).
- Ключ ліцензії каси (`X-License-Key`) з розділу «Каси».
- Заголовки `X-Client-Name` і `X-Client-Version` з назвою і версією вашої інтеграції.

Адреса одна для тестів і бойової роботи: `https://api.checkbox.ua`. Не тестуйте на бойовій касі з бойовим касиром: тестові чеки потраплять у податкову. Для розробки беріть тестові дані з сайту Checkbox.

## Послідовність запитів

| Крок | Запит | Авторизація |
|---|---|---|
| Вхід касира | `POST /api/v1/cashier/signin` `{login, password}` → `access_token` | |
| Поточна зміна | `GET /api/v1/cashier/shift` | Bearer |
| Відкрити зміну | `POST /api/v1/shifts` (відповідь 202, відкриття асинхронне) | Bearer + `X-License-Key` |
| Чек продажу або повернення | `POST /api/v1/receipts/sell` | Bearer |
| Статус чека | `GET /api/v1/receipts/{receipt_id}` | Bearer |
| Закрити зміну (Z-звіт) | `POST /api/v1/shifts/close` | Bearer |
| Інформація про касу, режим онлайн чи офлайн | `GET /api/v1/cash-registers/info` | `X-License-Key` |

Статуси зміни: `CREATED`, `OPENING`, `OPENED`, `CLOSING`, `CLOSED`. Статуси чека: `CREATED`, `DONE`, `ERROR`, `CANCELLATION`, `CANCELLED`. Показуйте чек клієнту лише після `DONE`.

## Тіло чека

- `id`: унікальний UUID чека. Специфікація прямо вимагає його вказувати. Зберігайте його в замовленні до відправки запиту: за ним потім запитуєте статус.
- `goods[].good`: `code`, `name`, `price` (обов'язкові). Ціна цілим числом у копійках.
- `goods[].quantity`: ціле число, 1 шт = 1000, 2,25 кг = 2250.
- `goods[].is_return`: `true` для повернення товару. Повернення робиться тим самим методом `receipts/sell`.
- `payments[]`: `{"type": "CASH", "value": ...}` або `{"type": "CASHLESS", "value": ...}`, сума в копійках.
- `delivery.emails` або `delivery.phone`: куди надіслати чек після фіскалізації (SMS платні).
- `order_id`: ваш номер замовлення.

Практичні поради з нашої роботи і бази знань Checkbox: перевіряйте режим каси (онлайн чи офлайн) приблизно раз на пів години, токен касира оновлюйте раз на тиждень, налаштуйте автозакриття зміни в кабінеті, щоб не забувати Z-звіт.

У специфікації є також `/api/v1/webhook` і чеки для післяплати. Формат вебхуків і їх перевірку дивіться у Swagger.

## Тарифи

Перевірено 2026-12-16 на checkbox.ua/pricing:

| Тариф | Ціна за касу на місяць, з ПДВ | Примітка |
|---|---|---|
| Стандартний | 348 грн | до 6 000 чеків на місяць |
| Розширений | 393 грн | додає синхронізацію суми чека з терміналом |
| SMS з чеком | 1,26 грн за доставлене повідомлення | |

## Приклади

- [`examples/sell_receipt.py`](examples/sell_receipt.py) (Python 3.10+)
- [`examples/sell_receipt.php`](examples/sell_receipt.php)

Обидва роблять вхід касира, відкривають зміну, якщо вона закрита, видають чек на безготівкову оплату і чекають статусу `DONE`.

## Зв'язка з monobank

Якщо в кабінеті monobank підключена зв'язка з Checkbox, банк фіскалізує оплату сам, а ви передаєте кошик у полі `merchantPaymInfo.basketOrder` під час створення рахунку. Див. [monobank](../monobank/README.md).

## Джерела

- Swagger: https://api.checkbox.ua/api/docs
- OpenAPI JSON: https://api.checkbox.ua/api/openapi.json
- Тарифи: https://checkbox.ua/pricing/
- Інструкція для інтеграторів (сторінка рендериться в браузері): https://wiki.checkbox.ua/uk/api/specification
