<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width,initial-scale=1.0">
    <title>Управление товарами</title>
    <style>
        :root {
            font-family: "Inter", system-ui, -apple-system, sans-serif;
            background-color: #f5f7fb;
            color: #1f2b3d;
        }

        body {
            margin: 0;
        }

        main.page {
            min-height: 100vh;
            padding: 2rem;
            display: flex;
            flex-direction: column;
            gap: 1.5rem;
            max-width: 1100px;
            margin: 0 auto;
        }

        .panel {
            background-color: #fff;
            padding: 1.5rem;
            border-radius: 1rem;
            box-shadow: 0 20px 40px rgba(15, 23, 42, 0.08);
        }

        .panel h1,
        .panel h2 {
            margin-top: 0;
        }

        .filters {
            display: flex;
            flex-wrap: wrap;
            align-items: flex-end;
            gap: 1rem;
            margin-bottom: 1rem;
        }

        .filters label {
            display: flex;
            flex-direction: column;
            font-size: 0.9rem;
            gap: 0.35rem;
        }

        .filters button {
            flex-shrink: 0;
            padding: 0.5rem 1rem;
            font-size: 0.9rem;
            min-height: 2.5rem;
        }

        input,
        select,
        button {
            padding: 0.65rem 0.9rem;
            border-radius: 0.65rem;
            border: 1px solid rgba(15, 23, 42, 0.1);
            font-size: 0.95rem;
        }

        button {
            cursor: pointer;
            background-color: #2563eb;
            color: white;
            border: none;
            transition: transform 0.15s ease, box-shadow 0.15s ease;
        }

        button:hover {
            transform: translateY(-1px);
            box-shadow: 0 10px 15px rgba(37, 99, 235, 0.35);
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        table th,
        table td {
            text-align: left;
            padding: 0.75rem 0.5rem;
            border-bottom: 1px solid #e5e7eb;
            font-size: 0.95rem;
        }

        table th {
            font-weight: 600;
        }

        .summary {
            margin-bottom: 0.75rem;
            font-weight: 600;
        }

        .form-grid {
            display: grid;
            gap: 1rem;
            grid-template-columns: repeat(4, 1fr);
        }

        @media (max-width: 768px) {
            .form-grid {
                grid-template-columns: 1fr;
            }
        }

        .form-grid label {
            display: flex;
            flex-direction: column;
            gap: 0.35rem;
            font-size: 0.9rem;
        }

        .form-grid input,
        .form-grid select {
            width: 100%;
            box-sizing: border-box;
        }

        .form-actions {
            margin-top: 1rem;
            display: flex;
            justify-content: flex-end;
        }

        .form-error {
            color: #dc2626;
        }

        .form-success {
            color: #16a34a;
        }

        .empty {
            text-align: center;
            color: #6b7280;
        }

        .pagination {
            display: flex;
            align-items: center;
            gap: 1rem;
            margin-top: 1rem;
            flex-wrap: wrap;
        }

        .pagination-btn {
            padding: 0.5rem 1rem;
            font-size: 0.9rem;
        }

        .pagination-btn:disabled {
            opacity: 0.5;
            cursor: not-allowed;
        }

        .pagination-info {
            font-size: 0.9rem;
            color: #6b7280;
        }

        .row-actions {
            display: flex;
            gap: 0.5rem;
            align-items: center;
        }

        .btn-icon {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 2.25rem;
            height: 2.25rem;
            padding: 0;
            border-radius: 0.5rem;
            border: none;
            cursor: pointer;
            transition: transform 0.15s ease, box-shadow 0.15s ease, background-color 0.15s ease;
        }

        .btn-icon:hover {
            transform: translateY(-1px);
        }

        .btn-icon svg {
            width: 1.15rem;
            height: 1.15rem;
        }

        .btn-edit {
            background-color: #3b82f6;
            color: white;
        }

        .btn-edit:hover {
            background-color: #2563eb;
            box-shadow: 0 4px 12px rgba(59, 130, 246, 0.4);
        }

        .btn-delete {
            background-color: #ef4444;
            color: white;
        }

        .btn-delete:hover {
            background-color: #dc2626;
            box-shadow: 0 4px 12px rgba(239, 68, 68, 0.4);
        }

        tr.tr-edit td {
            padding: 0.75rem 0.5rem;
            vertical-align: middle;
        }

        .row-edit-form {
            display: grid;
            grid-template-columns: 1fr 1fr 1fr 1fr auto;
            gap: 0.75rem;
            align-items: end;
            width: 100%;
        }

        .row-edit-form .field {
            display: flex;
            flex-direction: column;
            gap: 0.25rem;
            min-width: 0;
        }

        .row-edit-form .field label {
            font-size: 0.75rem;
            color: #6b7280;
            font-weight: 500;
        }

        .row-edit-form .field input {
            padding: 0.5rem 0.65rem;
            font-size: 0.9rem;
        }

        .row-edit-actions {
            display: flex;
            gap: 0.5rem;
            align-items: center;
        }

        .btn-save {
            background-color: #16a34a;
            color: white;
            padding: 0.5rem 1rem;
            font-size: 0.9rem;
        }

        .btn-save:hover {
            background-color: #15803d;
            box-shadow: 0 4px 12px rgba(22, 163, 74, 0.4);
        }

        .btn-cancel {
            background-color: #6b7280;
            color: white;
            padding: 0.5rem 1rem;
            font-size: 0.9rem;
        }

        .btn-cancel:hover {
            background-color: #4b5563;
        }

        @media (max-width: 768px) {
            .row-edit-form {
                grid-template-columns: 1fr 1fr auto;
            }
        }

        #toastContainer {
            position: fixed;
            top: 1.5rem;
            right: 1.5rem;
            z-index: 9999;
            display: flex;
            flex-direction: column;
            gap: 0.75rem;
            pointer-events: none;
        }

        .toast {
            pointer-events: auto;
            padding: 1.25rem 1.75rem;
            border-radius: 0.65rem;
            font-size: 1.1rem;
            font-weight: 500;
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.15);
            animation: toastIn 0.25s ease;
            max-width: 420px;
        }

        .toast--success {
            background: #16a34a;
            color: #fff;
        }

        .toast--error {
            background: #dc2626;
            color: #fff;
        }

        @keyframes toastIn {
            from {
                opacity: 0;
                transform: translateX(100%);
            }
            to {
                opacity: 1;
                transform: translateX(0);
            }
        }
    </style>
</head>
<body>
<main class="page">
    <section class="panel">
        <div class="filters">
            <label>
                По категории
                <input id="categoryFilter" type="text" placeholder="Категория">
            </label>
            <label>
                По наличию
                <select id="availableFilter">
                    <option value="">Все</option>
                    <option value="1">В наличии</option>
                    <option value="0">Нет в наличии</option>
                </select>
            </label>
            <button id="refreshList" type="button">Применить</button>
        </div>
        <div id="availableSummary" class="summary">Сумма доступных товаров: 0.00</div>
        <table>
            <thead>
            <tr>
                <th>Название</th>
                <th>Цена</th>
                <th>Категория</th>
                <th>В наличии</th>
                <th style="width: 120px;">Действия</th>
            </tr>
            </thead>
            <tbody id="productBody">
            <tr>
                <td colspan="5" class="empty">Загрузка...</td>
            </tr>
            </tbody>
        </table>
        <div id="pagination" class="pagination"></div>
    </section>

    <section class="panel">
        <h2>Добавить товар</h2>
        <form id="addProductForm">
            <div class="form-grid">
                <label>
                    Название
                    <input type="text" name="name" required placeholder="Например, Кружка">
                </label>
                <label>
                    Цена
                    <input type="number" name="price" required min="0" step="0.01" placeholder="100.00">
                </label>
                <label>
                    Категория
                    <input type="text" name="category" required placeholder="основная-коллекция">
                </label>
                <label>
                    В наличии (кол-во)
                    <input type="number" name="available" min="0" value="0" placeholder="0">
                </label>
            </div>
            <div class="form-actions">
                <button type="submit">Создать товар</button>
            </div>
        </form>
    </section>
</main>
<div id="toastContainer" aria-live="polite"></div>
<script>
    window.API_CONFIG = {
        baseUrl: '/api/products',
        token: '{{ apiToken|escape_js }}',
    };
</script>
<script src="/assets/products.js"></script>
</body>
</html>
