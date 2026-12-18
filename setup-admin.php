<?php
declare(strict_types=1);

require __DIR__ . '/api/bootstrap.php';

if (database()->query('SELECT 1 FROM admins LIMIT 1')->fetchColumn()) {
    header('Location: login.php');
    exit;
}

$errors = [];
$email = '';
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    require_csrf();
    $email = strtolower(trim((string) ($_POST['email'] ?? '')));
    $password = (string) ($_POST['password'] ?? '');
    $confirmation = (string) ($_POST['password_confirmation'] ?? '');

    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 254) {
        $errors[] = 'Informe um e-mail válido.';
    }
    if (strlen($password) < 12) {
        $errors[] = 'A senha precisa ter pelo menos 12 caracteres.';
    }
    if ($password !== $confirmation) {
        $errors[] = 'As senhas não são iguais.';
    }

    if (!$errors) {
        try {
            $pdo = database();
            $pdo->beginTransaction();
            if ($pdo->query('SELECT 1 FROM admins LIMIT 1')->fetchColumn()) {
                $pdo->rollBack();
                header('Location: login.php');
                exit;
            }

            $statement = $pdo->prepare(
                'INSERT INTO admins (id, email, password_hash) VALUES (1, :email, :password_hash)'
            );
            $statement->execute([
                ':email' => $email,
                ':password_hash' => password_hash($password, PASSWORD_DEFAULT),
            ]);
            $pdo->commit();

            session_regenerate_id(true);
            $_SESSION['admin_id'] = 1;
            unset($_SESSION['csrf_token']);
            header('Location: admnistrador.php');
            exit;
        } catch (Throwable $error) {
            if (isset($pdo) && $pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log($error->getMessage());
            $errors[] = 'Não foi possível criar o administrador. Verifique se o armazenamento está gravável.';
        }
    }
}

$csrfToken = csrf_token();
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Criar administrador | K.Artes</title>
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
            <h1 class="h3">Criar primeiro administrador</h1>
            <p>Este cadastro só fica disponível enquanto não existir um perfil administrativo.</p>
            <?php foreach ($errors as $error): ?>
                <div class="alert alert-danger" role="alert"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div>
            <?php endforeach; ?>
            <form method="post" action="setup-admin.php">
                <input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                <div class="mb-3">
                    <label for="email" class="form-label">E-mail</label>
                    <input id="email" name="email" type="email" class="form-control" autocomplete="username" maxlength="254" value="<?= htmlspecialchars($email, ENT_QUOTES, 'UTF-8') ?>" required>
                </div>
                <div class="mb-3">
                    <label for="password" class="form-label">Senha (mínimo 12 caracteres)</label>
                    <input id="password" name="password" type="password" class="form-control" autocomplete="new-password" minlength="12" required>
                </div>
                <div class="mb-4">
                    <label for="password-confirmation" class="form-label">Confirme a senha</label>
                    <input id="password-confirmation" name="password_confirmation" type="password" class="form-control" autocomplete="new-password" minlength="12" required>
                </div>
                <button class="btn btn-admin w-100" type="submit">Criar administrador</button>
            </form>
        </section>
    </main>
</body>
</html>
