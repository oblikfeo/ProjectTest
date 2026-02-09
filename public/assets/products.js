(() => {
    const config = window.API_CONFIG || {};
    const apiToken = config.token || '';
    const baseUrl = config.baseUrl || '/api/products';

    const state = {
        page: 1,
        limit: 10,
        filters: {
            category: '',
            available: '',
        },
    };

    const elements = {
        tableBody: document.getElementById('productBody'),
        pagination: document.getElementById('pagination'),
        summary: document.getElementById('availableSummary'),
        filterCategory: document.getElementById('categoryFilter'),
        filterAvailable: document.getElementById('availableFilter'),
        refresh: document.getElementById('refreshList'),
        form: document.getElementById('addProductForm'),
    };

    if (!elements.tableBody || !elements.summary || !elements.form) {
        return;
    }

    const escapeHtml = (str) => {
        const div = document.createElement('div');
        div.textContent = str ?? '';
        return div.innerHTML;
    };

    const TOAST_DURATION = 3500;

    const toast = (text, isError = false) => {
        if (!text) return;
        const container = document.getElementById('toastContainer');
        if (!container) return;
        const el = document.createElement('div');
        el.className = 'toast toast--' + (isError ? 'error' : 'success');
        el.textContent = text;
        container.appendChild(el);
        setTimeout(() => {
            el.style.opacity = '0';
            el.style.transform = 'translateX(100%)';
            el.style.transition = 'opacity 0.2s ease, transform 0.2s ease';
            setTimeout(() => el.remove(), 200);
        }, TOAST_DURATION);
    };

    const buildParams = () => {
        const params = new URLSearchParams();
        params.append('page', String(state.page));
        params.append('limit', String(state.limit));

        if (state.filters.category) {
            params.append('category', state.filters.category);
        }

        if (state.filters.available !== '') {
            params.append('available', state.filters.available);
        }

        return params;
    };

    const iconEdit = `<svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>`;
    const iconTrash = `<svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>`;

    const buildViewRow = (product) => {
        const id = product.id;
        const name = escapeHtml(product.name || '—');
        const price = Number(product.price).toFixed(2);
        const category = escapeHtml(product.category || '—');
        const qty = Number(product.available);

        const tr = document.createElement('tr');
        tr.dataset.productId = id;
        tr.innerHTML = `
            <td>${name}</td>
            <td>${price}</td>
            <td>${category}</td>
            <td>${qty}</td>
            <td>
                <div class="row-actions">
                    <button type="button" class="btn-icon btn-edit" title="Редактировать" aria-label="Редактировать">${iconEdit}</button>
                    <button type="button" class="btn-icon btn-delete" title="Удалить" aria-label="Удалить">${iconTrash}</button>
                </div>
            </td>
        `;

        tr.querySelector('.btn-edit').addEventListener('click', () => switchRowToEdit(tr, product));
        tr.querySelector('.btn-delete').addEventListener('click', () => deleteProduct(id, tr));
        return tr;
    };

    const buildEditRow = (product) => {
        const id = product.id;
        const tr = document.createElement('tr');
        tr.className = 'tr-edit';
        tr.dataset.productId = id;
        tr.innerHTML = `
            <td colspan="5">
                <form class="row-edit-form" data-product-id="${id}">
                    <div class="field">
                        <label>Название</label>
                        <input type="text" name="name" value="${escapeHtml(product.name)}" required placeholder="Название">
                    </div>
                    <div class="field">
                        <label>Цена</label>
                        <input type="number" name="price" value="${Number(product.price) || 0}" required min="0" step="0.01" placeholder="0.00">
                    </div>
                    <div class="field">
                        <label>Категория</label>
                        <input type="text" name="category" value="${escapeHtml(product.category || '')}" required placeholder="slug">
                    </div>
                    <div class="field">
                        <label>В наличии</label>
                        <input type="number" name="available" value="${Math.max(0, parseInt(product.available, 10) || 0)}" min="0" placeholder="0">
                    </div>
                    <div class="row-edit-actions">
                        <button type="submit" class="btn-save">Сохранить</button>
                        <button type="button" class="btn-cancel">Отмена</button>
                    </div>
                </form>
            </td>
        `;

        const form = tr.querySelector('form');
        const cancelBtn = tr.querySelector('.btn-cancel');

        form.addEventListener('submit', (e) => {
            e.preventDefault();
            saveProduct(id, form, tr, product);
        });
        cancelBtn.addEventListener('click', () => {
            replaceEditRowWithView(tr, product);
        });

        return tr;
    };

    const switchRowToEdit = (tr, product) => {
        const parent = tr.parentNode;
        const editTr = buildEditRow(product);
        parent.replaceChild(editTr, tr);
        editTr.querySelector('input[name="name"]').focus();
    };

    const replaceEditRowWithView = (tr, product) => {
        const parent = tr.parentNode;
        const viewTr = buildViewRow(product);
        parent.replaceChild(viewTr, tr);
    };

    const saveProduct = async (id, form, tr, previousProduct) => {
        const formData = new FormData(form);
        const payload = {
            name: formData.get('name'),
            price: Number(formData.get('price')),
            category: formData.get('category'),
            available: Math.max(0, parseInt(formData.get('available'), 10) || 0),
        };

        try {
            const response = await fetch(`${baseUrl}/${id}`, {
                method: 'PUT',
                headers: {
                    Authorization: `Bearer ${apiToken}`,
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                },
                body: JSON.stringify(payload),
            });

            if (!response.ok) {
                const errorBody = await response.json().catch(() => null);
                const msg = errorBody?.details ? Object.values(errorBody.details).flat().join(' ') : (errorBody?.error || 'Ошибка сохранения');
                throw new Error(msg);
            }

            const updated = await response.json();
            toast('Товар сохранён', false);
            const parent = tr.parentNode;
            const viewTr = buildViewRow(updated);
            parent.replaceChild(viewTr, tr);
        } catch (error) {
            toast(error.message || 'Не удалось сохранить товар', true);
        }
    };

    const deleteProduct = async (id, tr) => {
        try {
            const response = await fetch(`${baseUrl}/${id}`, {
                method: 'DELETE',
                headers: {
                    Authorization: `Bearer ${apiToken}`,
                    Accept: 'application/json',
                },
            });

            if (!response.ok) {
                const errorBody = await response.json().catch(() => null);
                throw new Error(errorBody?.error || 'Не удалось удалить товар');
            }

            toast('Товар удалён', false);
            tr.remove();
        } catch (error) {
            toast(error.message || 'Ошибка удаления', true);
        }
    };

    const fetchProducts = async () => {
        const params = buildParams();

        try {
            const response = await fetch(`${baseUrl}?${params.toString()}`, {
                headers: {
                    Authorization: `Bearer ${apiToken}`,
                    Accept: 'application/json',
                },
            });

            if (!response.ok) {
                const errorBody = await response.json().catch(() => null);
                throw new Error(errorBody?.error || 'Не удалось загрузить товары');
            }

            const body = await response.json();
            renderProducts(body);
            renderSummary(body.summary);
            renderPagination(body.pagination);
        } catch (error) {
            toast(error.message || 'Ошибка при получении данных', true);
        }
    };

    const renderProducts = (payload = {}) => {
        elements.tableBody.innerHTML = '';
        const items = payload.items || [];

        if (items.length === 0) {
            elements.tableBody.innerHTML = '<tr><td colspan="5" class="empty">Товары не найдены</td></tr>';
            return;
        }

        items.forEach((product) => {
            elements.tableBody.appendChild(buildViewRow(product));
        });
    };

    const renderSummary = (summary = {}) => {
        if (!elements.summary) {
            return;
        }

        const value = summary.availableValue ?? 0;
        elements.summary.textContent = `Сумма доступных товаров: ${Number(value).toFixed(2)}`;
    };

    const renderPagination = (pagination = {}) => {
        const container = elements.pagination;
        if (!container) return;

        const page = Number(pagination.page) || 1;
        const limit = Number(pagination.limit) || 10;
        const total = Number(pagination.total) || 0;
        const totalPages = Math.max(1, Math.ceil(total / limit));

        container.innerHTML = '';

        if (totalPages <= 1) return;

        const goToPage = (p) => {
            state.page = p;
            fetchProducts();
        };

        const prevBtn = document.createElement('button');
        prevBtn.type = 'button';
        prevBtn.className = 'pagination-btn';
        prevBtn.textContent = '← Назад';
        prevBtn.disabled = page <= 1;
        prevBtn.addEventListener('click', () => goToPage(page - 1));
        container.appendChild(prevBtn);

        const span = document.createElement('span');
        span.className = 'pagination-info';
        span.textContent = `Стр. ${page} из ${totalPages} (всего ${total})`;
        container.appendChild(span);

        const nextBtn = document.createElement('button');
        nextBtn.type = 'button';
        nextBtn.className = 'pagination-btn';
        nextBtn.textContent = 'Вперёд →';
        nextBtn.disabled = page >= totalPages;
        nextBtn.addEventListener('click', () => goToPage(page + 1));
        container.appendChild(nextBtn);
    };

    const submitProduct = async (event) => {
        event.preventDefault();
        const formData = new FormData(elements.form);
        const payload = {
            name: formData.get('name'),
            price: Number(formData.get('price')),
            category: formData.get('category'),
            available: Math.max(0, parseInt(formData.get('available'), 10) || 0),
        };

        try {
            const response = await fetch(baseUrl, {
                method: 'POST',
                headers: {
                    Authorization: `Bearer ${apiToken}`,
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                },
                body: JSON.stringify(payload),
            });

            if (!response.ok) {
                const errorBody = await response.json().catch(() => null);
                throw new Error(errorBody?.error || 'Не удалось создать товар');
            }

            toast('Товар добавлен', false);
            elements.form.reset();
            await fetchProducts();
        } catch (error) {
            toast(error.message || 'Не удалось добавить товар', true);
        }
    };

    const refreshFilters = () => {
        state.filters.category = elements.filterCategory?.value?.trim() || '';
        state.filters.available = elements.filterAvailable?.value ?? '';
        state.page = 1;
        fetchProducts();
    };

    elements.form.addEventListener('submit', submitProduct);
    elements.refresh?.addEventListener('click', refreshFilters);

    elements.filterCategory?.addEventListener('input', () => {
        state.filters.category = elements.filterCategory.value.trim();
    });

    elements.filterAvailable?.addEventListener('change', () => {
        state.filters.available = elements.filterAvailable.value;
    });

    fetchProducts();
})();
