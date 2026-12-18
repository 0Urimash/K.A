<?php
declare(strict_types=1);

require __DIR__ . '/api/bootstrap.php';
require_admin();
$csrfToken = csrf_token();
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
    <title>Painel administrativo | K.Artes</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/pages/admin-page.css">
</head>
<body>
    <nav class="navbar navbar-expand-lg">
        <div class="container">
            <a class="navbar-brand" href="index.html">
                <img src="assets/images/logo.png" alt="" width="44" height="44">
                K.Artes
            </a>
            <div class="d-flex align-items-center gap-3">
                <a class="nav-link" href="produtos.html">Ver catálogo</a>
                <form method="post" action="logout.php">
                    <input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                    <button class="btn btn-outline-dark btn-sm" type="submit">Sair</button>
                </form>
            </div>
        </div>
    </nav>

    <main class="container py-5">
        <header class="page-heading mb-4">
            <span class="admin-badge">Perfil: Administrador</span>
            <h1 class="mt-3">Cadastro de produtos</h1>
            <p class="mb-0">Os produtos cadastrados ficam disponíveis no catálogo do site.</p>
        </header>

        <div class="row g-4 align-items-start">
            <section class="col-12 col-lg-7" aria-labelledby="form-title">
                <div class="admin-card">
                    <h2 id="form-title" class="h4 mb-4">Novo produto</h2>
                    <form id="product-form">
                        <div class="mb-3">
                            <label for="product-name" class="form-label">Nome do produto</label>
                            <input id="product-name" name="name" class="form-control" maxlength="80" required>
                        </div>
                        <div class="mb-3">
                            <label for="product-description" class="form-label">Descrição</label>
                            <textarea id="product-description" name="description" class="form-control" rows="4" maxlength="300" required></textarea>
                        </div>
                        <div class="row g-3">
                            <div class="col-sm-6">
                                <label for="product-price" class="form-label">Preço (R$)</label>
                                <input id="product-price" name="price" class="form-control" type="number" min="0.01" max="999999.99" step="0.01" required>
                            </div>
                            <div class="col-sm-6">
                                <label for="product-badge" class="form-label">Selo</label>
                                <select id="product-badge" name="badge" class="form-select">
                                    <option value="">Sem selo</option>
                                    <option value="Destaque">Destaque</option>
                                    <option value="Promoção">Promoção</option>
                                </select>
                            </div>
                        </div>
                        <div class="mt-3 mb-4">
                            <label for="product-image" class="form-label">Imagem do produto</label>
                            <input id="product-image" name="image" class="form-control" type="file" accept="image/jpeg,image/png,image/webp,image/gif" required>
                            <div class="form-text">JPG, PNG, WEBP ou GIF; até 1 MB.</div>
                        </div>
                        <button class="btn btn-admin" type="submit">Cadastrar produto</button>
                        <p id="form-status" class="mt-3 mb-0" role="status" aria-live="polite"></p>
                    </form>
                </div>
            </section>

            <section class="col-12 col-lg-5" aria-labelledby="saved-products-title">
                <div class="admin-card">
                    <h2 id="saved-products-title" class="h4 mb-3">Produtos cadastrados</h2>
                    <p id="admin-empty-state" class="text-muted mb-0">Nenhum produto cadastrado ainda.</p>
                    <ul id="admin-product-list" class="list-group list-group-flush"></ul>
                    <p id="admin-list-status" class="text-danger mt-3 mb-0" role="status"></p>
                </div>
            </section>
        </div>
    </main>

    <footer class="text-center py-4">
        <span>© 2026 K.Artes.</span>
    </footer>

    <script src="assets/js/products.js"></script>
</body>
</html>
