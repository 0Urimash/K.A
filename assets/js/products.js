(() => {
    const currency = new Intl.NumberFormat('pt-BR', {
        style: 'currency',
        currency: 'BRL'
    });
    const csrfMeta = document.querySelector('meta[name="csrf-token"]');
    const csrfToken = csrfMeta ? csrfMeta.content : '';

    async function request(url, options) {
        const response = await fetch(url, {
            ...options,
            headers: {
                Accept: 'application/json',
                ...(options && options.headers ? options.headers : {})
            }
        });
        const data = await response.json();
        if (!response.ok) {
            const error = new Error(data.error || 'Não foi possível concluir a operação.');
            error.status = response.status;
            throw error;
        }
        return data;
    }

    function createProductCard(product) {
        const column = document.createElement('div');
        column.className = 'col-12 col-md-6 col-lg-4';

        const card = document.createElement('article');
        card.className = 'card h-100';

        const image = document.createElement('img');
        image.className = 'card-img-top';
        image.src = product.image;
        image.alt = product.name;
        card.appendChild(image);

        const body = document.createElement('div');
        body.className = 'card-body';

        if (product.badge) {
            const badge = document.createElement('span');
            badge.className = `badge ${product.badge === 'Promoção' ? 'text-bg-danger' : 'text-bg-success'}`;
            badge.textContent = product.badge;
            body.appendChild(badge);
        }

        const title = document.createElement('h2');
        title.className = 'h5 mt-2';
        title.textContent = product.name;
        body.appendChild(title);

        const description = document.createElement('p');
        description.textContent = product.description;
        body.appendChild(description);

        const price = document.createElement('strong');
        price.textContent = currency.format(product.price);
        body.appendChild(price);

        card.appendChild(body);
        column.appendChild(card);
        return column;
    }

    async function renderCatalog() {
        const catalog = document.querySelector('#product-list');
        const status = document.querySelector('#catalog-status');
        if (!catalog) {
            return;
        }

        try {
            const data = await request('api/products.php');
            data.products.forEach((product) => catalog.appendChild(createProductCard(product)));
        } catch (error) {
            status.textContent = 'Não foi possível carregar os produtos do catálogo.';
            console.error(error);
        }
    }

    function createAdminProductItem(product, listStatus) {
        const list = document.querySelector('#admin-product-list');
        const item = document.createElement('li');
        item.className = 'list-group-item d-flex align-items-center justify-content-between gap-3 px-0';
        item.dataset.productId = product.id;

        const details = document.createElement('div');
        const name = document.createElement('span');
        name.className = 'd-block fw-semibold';
        name.textContent = product.name;
        const price = document.createElement('span');
        price.className = 'text-muted small';
        price.textContent = currency.format(product.price);
        details.append(name, price);

        const removeButton = document.createElement('button');
        removeButton.className = 'btn btn-outline-danger btn-sm flex-shrink-0';
        removeButton.type = 'button';
        removeButton.textContent = 'Excluir';
        removeButton.addEventListener('click', async () => {
            if (!window.confirm(`Excluir "${product.name}" do catálogo?`)) {
                return;
            }
            removeButton.disabled = true;
            listStatus.textContent = '';
            try {
                await request('api/delete-product.php', {
                    method: 'POST',
                    headers: { 'X-CSRF-Token': csrfToken },
                    body: new URLSearchParams({ id: String(product.id) })
                });
                item.remove();
                document.querySelector('#admin-empty-state').hidden = list.children.length > 0;
            } catch (error) {
                listStatus.textContent = error.message;
                removeButton.disabled = false;
                if (error.status === 401) {
                    window.location.assign('login.php');
                }
            }
        });

        item.append(details, removeButton);
        list.appendChild(item);
    }

    async function renderAdminProducts() {
        const list = document.querySelector('#admin-product-list');
        if (!list) {
            return;
        }
        const emptyState = document.querySelector('#admin-empty-state');
        const listStatus = document.querySelector('#admin-list-status');
        try {
            const data = await request('api/products.php');
            list.replaceChildren();
            emptyState.hidden = data.products.length > 0;
            data.products.forEach((product) => createAdminProductItem(product, listStatus));
        } catch (error) {
            listStatus.textContent = error.message;
            if (error.status === 401) {
                window.location.assign('login.php');
            }
        }
    }

    function setupProductForm() {
        const form = document.querySelector('#product-form');
        if (!form) {
            return;
        }

        const status = document.querySelector('#form-status');
        const submitButton = form.querySelector('button[type="submit"]');

        form.addEventListener('submit', async (event) => {
            event.preventDefault();
            status.textContent = '';
            submitButton.disabled = true;
            try {
                const data = await request('api/products.php', {
                    method: 'POST',
                    headers: { 'X-CSRF-Token': csrfToken },
                    body: new FormData(form)
                });
                form.reset();
                status.textContent = 'Produto cadastrado e publicado no catálogo.';
                document.querySelector('#admin-empty-state').hidden = true;
                createAdminProductItem(data.product, document.querySelector('#admin-list-status'));
            } catch (error) {
                status.textContent = error.message;
                if (error.status === 401) {
                    window.location.assign('login.php');
                }
            } finally {
                submitButton.disabled = false;
            }
        });
    }

    renderCatalog();
    renderAdminProducts();
    setupProductForm();
})();
