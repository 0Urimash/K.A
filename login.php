<?php
declare(strict_types=1);

require __DIR__ . '/api/bootstrap.php';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    require_csrf();

    $email = strtolower(trim((string) ($_POST['email'] ?? '')));
    $password = (string) ($_POST['password'] ?? '');
    $statement = database()->prepare('SELECT id, password_hash FROM admins WHERE email = :email');
    $statement->execute([':email' => $email]);
    $admin = $statement->fetch();

    if (!$admin || !password_verify($password, $admin['password_hash'])) {
        header('Location: login.php?error=invalid');
        exit;
    }

    session_regenerate_id(true);
    $_SESSION['admin_id'] = (int) $admin['id'];
    unset($_SESSION['csrf_token']);
    header('Location: admnistrador.php');
    exit;
}

if (($_SESSION['admin_id'] ?? null) === 1) {
    header('Location: admnistrador.php');
    exit;
}

$adminExists = (bool) database()->query('SELECT 1 FROM admins LIMIT 1')->fetchColumn();
$csrfToken = csrf_token();
$errorMessage = ($_GET['error'] ?? '') === 'invalid'
    ? 'E-mail ou senha incorretos.'
    : '';
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Acesso administrativo | K.Artes</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/pages/admin-page.css">
</head>
<body>
    <main class="container py-5">
        <section class="admin-card login-card">
            <a href="index.html" class="navbar-brand mb-4">
                <img src="assets/images/logo.png" alt="" width="44" height="44">
                K.Artes
            </a>
            <h1 class="h3">Acesso administrativo</h1>
            <p>Entre com o e-mail e a senha do administrador.</p>
            <?php if ($errorMessage !== ''): ?>
                <div class="alert alert-danger" role="alert"><?= htmlspecialchars($errorMessage, ENT_QUOTES, 'UTF-8') ?></div>
            <?php endif; ?>
            <?php if (!$adminExists): ?>
                <div class="alert alert-info" role="status">
                    Ainda não há administrador cadastrado. Crie o primeiro perfil para começar.
                </div>
                <a class="btn btn-admin w-100" href="setup-admin.php">Criar primeiro administrador</a>
            <?php else: ?>
                <form method="post" action="login.php">
                    <input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                    <div class="mb-3">
                        <label for="email" class="form-label">E-mail</label>
                        <input id="email" name="email" type="email" class="form-control" autocomplete="username" required>
                    </div>
                    <div class="mb-4">
                        <label for="password" class="form-label">Senha</label>
                        <input id="password" name="password" type="password" class="form-control" autocomplete="current-password" required>
                    </div>
                    <button class="btn btn-admin w-100" type="submit">Entrar</button>
                </form>
            <?php endif; ?>
            <p class="text-center mt-4 mb-0"><a href="index.html">Voltar ao site</a></p>
        </section>
    </main>
</body>
</html>
