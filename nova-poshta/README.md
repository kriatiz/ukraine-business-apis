# Нова пошта API: ключ, ЕН, відстеження

Статус прикладів: **частково перевірено**. Адреса API, формат запиту і приклад `getWarehouses` звірені з офіційною сторінкою інтеграції та нашою статтею. Портал developers.novaposhta.ua під час перевірки 2026-12-16 віддавав сторінку захисту від ботів, тому поля для `InternetDocument.save` і `TrackingDocument.getStatusDocuments` тут не наводимо: дивіться офіційну документацію.

## Ключ

1. Бізнес-кабінет new.novaposhta.ua.
2. «Налаштування» → «Безпека» → «Створити ключ».
3. Ключ безкоштовний. Якщо у вас договір з Новою поштою, створюйте ключ у кабінеті юрособи або ФОП: тоді ЕН з сайту оформлюються на ваш договір.

Ключ має строк дії. Продовжити його можна лише до завершення строку, в тому самому розділі «Безпека». Найчастіша причина «доставка на сайті перестала працювати» це прострочений ключ.

Ліцензійна угода API забороняє передавати ключ іншим особам і дозволяє обмежувати частоту запитів.

## Як влаштований запит

- Адреса JSON: `https://api.novaposhta.ua/v2.0/json/` (є також XML: `https://api.novaposhta.ua/v2.0/xml/`).
- Метод POST, тіло: `apiKey`, `modelName`, `calledMethod`, `methodProperties`.
- API відповідає HTTP 200 навіть на помилку. Перевіряйте поле `success` і масив `errors`.

```json
{
  "apiKey": "...",
  "modelName": "AddressGeneral",
  "calledMethod": "getWarehouses",
  "methodProperties": { "CityName": "Одеса", "Limit": "50" }
}
```

| Задача | Модель → метод |
|---|---|
| Пошук міста | `AddressGeneral` → `searchSettlements` або `getSettlements` |
| Відділення і поштомати | `AddressGeneral` → `getWarehouses` |
| Вартість доставки | `InternetDocument` → `getDocumentPrice` |
| Створення ЕН (ТТН) | `InternetDocument` → `save` |
| Статус посилки | `TrackingDocument` → `getStatusDocuments` |

Практичні правила:

- Для розрахунку вартості потрібні ідентифікатори міст, вага, тип доставки й оголошена вартість. Без оголошеної вартості API бере мінімальну, 300 грн.
- Статуси можна запитувати пачками, до 100 накладних за запит.
- Довідник міст і відділень оновлюйте раз на добу і зберігайте у своїй базі, а не запитуйте на кожне відкриття кошика.

## Приклади

- [`examples/warehouses.py`](examples/warehouses.py)
- [`examples/warehouses.php`](examples/warehouses.php)

```bash
export NP_API_KEY=...
python3 examples/warehouses.py "Одеса"
```

Створення ЕН і відстеження: поля `methodProperties` дивіться в офіційній документації, розділи моделей `InternetDocument` і `TrackingDocument`.

## Післяплата і гроші за посилку

Гроші за накладений платіж на рахунок бізнесу надходять через окремий договір з NovaPay. Деталі у [розділі NovaPay](../novapay/README.md).

## Джерела

- Можливості інтеграції (офіційна сторінка): https://novaposhta.ua/for-business/cooperation/integration/
- Документація для розробників (посилання з офіційної сторінки інтеграції; 2026-12-16 автоматично не відкрилася через захист від ботів): https://developers.novaposhta.ua
