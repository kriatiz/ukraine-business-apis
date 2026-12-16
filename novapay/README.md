# NovaPay: інтернет-еквайринг і післяплата Нової пошти

Статус прикладів: **частково перевірено**. Підпис запиту, тестовий сервер і `POST /v1/session` звірені з novapay.readme.io (2026-12-16). Адресу бойового сервера, поля `POST /v1/payment` і перевірку підпису постбека в коді не наводимо: дивіться офіційну документацію і уточнюйте в NovaPay.

## Що є у NovaPay для бізнесу

- **Рахунок ФОП** у застосунку NovaPay. Його використовують, щоб отримувати гроші за післяплату («Контроль оплати») від Нової пошти на рахунок бізнесу.
- **Інтернет-еквайринг**: платіжна сторінка NovaPay (картки, Google Pay, Apple Pay, оплата через застосунок NovaPay), а також кнопки Apple Pay і Google Pay на сайті мерчанта.
- **Бізнес-хаб** на cabinet.novapay.ua: там Merchant ID і ключі («Налаштування» → «Мої компанії» → «Мерчанти та ключі»), операції, повернення.

Публічна документація є для еквайрингу (novapay.readme.io) і реєстрових виплат. Публічної документації API для рахунку ФОП (виписки, залишки) ми не знайшли.

## Автентифікація

- Тіло запитів і відповідей у JSON.
- Кожен запит підписується RSA-ключем мерчанта: SHA-256 від тіла запиту, результат у base64, передається в заголовку `x-sign`.
- Підписуйте ті самі байти, які відправляєте. У PHP документація окремо попереджає про прапорець `JSON_UNESCAPED_UNICODE` при формуванні JSON.
- Документація публікує публічні ключі NovaPay окремо для тестового і продуктового середовища. Як саме ними перевіряти постбек, на сторінці постбека не описано: уточнюйте в NovaPay.

Тестове середовище:

- сервер `https://api-qecom.novapay.ua`;
- `merchant_id=2`;
- тестовий приватний ключ мерчанта і тестові картки опубліковані на сторінках «Автентифікація» і «Тестові дані».

## Основні методи еквайрингу

| Метод | Опис |
|---|---|
| `POST /v1/session` | створює платіжну сесію; обов'язкові `merchant_id` і `client_phone`; також `callback_url`, `success_url`, `fail_url`, `metadata` |
| `POST /v1/payment` | Add payment: додає замовлення до сесії і повертає посилання на оплату |
| Complete hold, Void, Get status, Expire | див. документацію |

Статуси сесії: `created`, `expired`, `processing`, `holded`, `hold_confirmed`, `processing_hold_completion`, `paid`, `failed`, `processing_void`, `voided`.

Постбек (версія 2, з 01.10.2025) приходить POST-ом на `callback_url` і містить `id` сесії, `status`, `paytype`, `metadata`, `payments[]` з `external_id` і `amount`. Якщо ви не впевнені в перевірці підпису постбека, перепитуйте статус сесії методом Get status перед тим, як позначати замовлення оплаченим.

## Приклади

- [`examples/create_session.py`](examples/create_session.py) (`pip install requests cryptography`)
- [`examples/create_session.php`](examples/create_session.php)

Обидва створюють сесію на тестовому сервері з підписом `x-sign`.

## Тарифи

Тарифи еквайрингу і післяплати NovaPay перевірити 2026-12-16 не вдалося: сайт novapay.ua відповідав 429. Дивіться актуальні умови на сторінках еквайрингу і бізнес-тарифів NovaPay.

## Джерела

- Документація еквайрингу: https://novapay.readme.io/
- Автентифікація: https://novapay.readme.io/reference/authentication
- Тестові дані: https://novapay.readme.io/reference/testing-data
- Create session: https://novapay.readme.io/reference/create-session
- Add payment: https://novapay.readme.io/reference/add-payment
- Статуси сесії: https://novapay.readme.io/reference/session-statuses
- Постбек v2: https://novapay.readme.io/reference/v2-acquiring-postback-current-version
