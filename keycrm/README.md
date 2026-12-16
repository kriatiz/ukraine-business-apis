# KeyCRM API: замовлення, покупці, оплати, вебхуки

Статус прикладів: **перевірено за офіційною OpenAPI-специфікацією** `https://docs.keycrm.app/api.yaml` (версія 1.2.0, 2026-12-16).

## Ключ

«Налаштування» → «Основні» → рядок «API-ключ» → «Згенерувати API ключ». Оновити ключ може лише власник CRM, після оновлення старий перестає працювати.

## Основи

- Базова адреса: `https://openapi.keycrm.app/v1`.
- Заголовок: `Authorization: Bearer <ключ>`.
- Ліміт: до 20 запитів на хвилину на один ключ. Для масових операцій беріть `/order/import`, `/buyer/import`, `/products/import`.
- Час у всіх сутностях в UTC, і в читанні, і у фільтрах, і при створенні.
- Фільтри: `filter[поле]=значення`, кілька значень через кому: `GET /order?filter[status_id]=1,4`.
- Повна інформація про замовлення приходить лише з параметром `include`.

| Розділ | Шлях |
|---|---|
| Замовлення | `/order`, `/order/{orderId}`, `/order/{orderId}/payment` |
| Довідники замовлень | `/order/source`, `/order/status`, `/order/payment-method`, `/order/delivery-service` |
| Покупці | `/buyer` |
| Товари і варіанти | `/products`, `/offers`, залишки `PUT /offers/stocks` |
| Воронки | `/pipelines`, `/pipelines/cards` (якщо воронки вимкнені, відповідь `400 Leads are not enabled`) |
| Задачі | `/tasks` |
| Банківські транзакції | `/payments/external-transactions` |

## Створення замовлення

Обов'язкові поля: `source_id` (джерело, список у `GET /order/source`) і `buyer`. Якщо передати контакти покупця, KeyCRM створить покупця автоматично. Корисні поля: `source_uuid` (номер у вашій системі), `products[]` (`sku`, `name`, `price`, `quantity`), `shipping` (зокрема `delivery_service_id` і `warehouse_ref`, UUID відділення Нової пошти), `payments[]` (`payment_method_id` або `payment_method`, `amount`, `status`: `paid`, `not_paid`, `canceled`), `marketing` (UTM-мітки).

Оплату до наявного замовлення додає `POST /order/{orderId}/payment`.

## Вебхуки

Вебхуки в KeyCRM лише вихідні: дія автоматизації «Відправити HTTP запит».

- Тригери: створення замовлення або зміна статусу, резерв чи списання товарів, оплата замовлення, створення або переміщення картки у воронці.
- Тіло за замовчуванням: JSON з полями `event` і `context`. Можна зібрати власний шаблон.
- До 20 власних заголовків.
- Таймаут 10 секунд. На 5xx і таймаут KeyCRM повторює через 1, 5 і 15 хвилин, на 3xx і 4xx повторів немає.
- Підпису запиту довідка не описує. Додайте власний секретний заголовок і перевіряйте його на своєму боці (так зроблено в прикладі).

## Тарифи

Перевірено 2026-12-16 на ua.keycrm.app/pricing:

| Що | Ціна |
|---|---|
| Базова оплата: 200 замовлень, 2 000 заявок, 20 000 повідомлень на місяць, користувачі без ліміту | $19 на місяць |
| Кожні наступні 200 замовлень, 2 000 заявок або 20 000 повідомлень | +$9 |
| Маркетплейси і платформи, будь-яка кількість магазинів | $19 на місяць |
| Номерні Telegram / WhatsApp / Viber | $15 / $20 / $25 на місяць за номер |

Рахунок виставляється 1 числа за попередній місяць.

## Приклади

| Файл | Що робить |
|---|---|
| [`examples/create_order.py`](examples/create_order.py), [`.php`](examples/create_order.php) | створює замовлення, додає оплату, читає замовлення за статусами |
| [`examples/webhook_receiver.py`](examples/webhook_receiver.py), [`.php`](examples/webhook_receiver.php) | приймає вебхук і перевіряє секретний заголовок |

## Джерела

- OpenAPI-документація: https://docs.keycrm.app (специфікація: https://docs.keycrm.app/api.yaml)
- Довідка: налаштування вебхука: https://help.keycrm.app/uk/process-automation-api-and-more/webhook-setup-in-keycrm
- Тарифи: https://ua.keycrm.app/pricing
