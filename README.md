# Быстрый запуск

1. Установите PHP-зависимости:
   ```bash
   composer install
   ```
2. Создайте базу и таблицу:
   ```bash
   mysql -u root -p
   CREATE DATABASE products_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   USE products_db;
   SOURCE sql/init.sql;
   ```
3. Настройте переменные окружения (`.env`):
   ```bash
   export DB_HOST=127.0.0.1
   export DB_USER=root
   export DB_PASS=secret
   export DB_NAME=products_db
   export API_TOKEN=demo-bearer-token
   ```
4. Запустите встроенный сервер:
   ```bash
   php -S localhost:8000 -t public
   ```
   Или настройте виртуальный хост с `public` как точкой входа.

## REST API

Заголовки для всех запросов:

    Authorization: Bearer demo-bearer-token
    Accept: application/json
    Content-Type: application/json   (для POST/PUT)

---

### Эндпоинты

| Метод   | URL                  | Описание           |
|---------|----------------------|--------------------|
| GET     | /api/products        | Список товаров     |
| GET     | /api/products/{id}   | Один товар         |
| POST    | /api/products        | Создать товар      |
| PUT     | /api/products/{id}   | Обновить товар     |
| DELETE  | /api/products/{id}   | Удалить товар      |

---

### GET /api/products

    ?page=1&limit=10&category=slug&available=0|1
    → 200:
      items: [{ id, name, price, category, available, createdAt, updatedAt }]
      pagination: { page, limit, total }
      summary: { availableValue }

### GET /api/products/{id}

    → 200: { id, name, price, category, available, createdAt, updatedAt }
    → 404: { error }

### POST /api/products

    Body: { name, price, category, available } — все обязательны, price≥0, available≥0
    → 201: объект товара
    → 422: { error, details: { field: [msg] } }

### PUT /api/products/{id}

    Body: { name, price, category, available }
    → 200: объект товара
    → 404 / 422

### DELETE /api/products/{id}

    → 204
    → 404: { error }