<?php
declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    header('Allow: POST');
    json_response(['error' => 'Método não permitido.'], 405);
}

require_admin(true);
require_csrf(true);

$id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
if ($id === false || $id === null || $id < 1) {
    json_response(['error' => 'Produto inválido.'], 422);
}

try {
    $statement = database()->prepare('SELECT image FROM products WHERE id = :id');
    $statement->execute([':id' => $id]);
    $product = $statement->fetch();
    if (!$product) {
        json_response(['error' => 'Esse produto não existe mais.'], 404);
    }

    $delete = database()->prepare('DELETE FROM products WHERE id = :id');
    $delete->execute([':id' => $id]);

    if (preg_match('/^[a-f0-9]{32}\.(jpg|png|webp|gif)$/', $product['image'])) {
        $imagePath = project_path('uploads') . DIRECTORY_SEPARATOR . $product['image'];
        if (is_file($imagePath) && !unlink($imagePath)) {
            error_log('Não foi possível remover a imagem do produto ' . $id);
        }
    }

    json_response(['success' => true]);
} catch (Throwable $error) {
    error_log($error->getMessage());
    json_response(['error' => 'Não foi possível remover o produto.'], 500);
}
