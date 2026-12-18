<?php
declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

function product_for_response(array $row): array
{
    return [
        'id' => (int) $row['id'],
        'name' => $row['name'],
        'description' => $row['description'],
        'price' => ((int) $row['price_cents']) / 100,
        'badge' => $row['badge'],
        'image' => 'uploads/' . rawurlencode($row['image']),
    ];
}

function save_product_image(): string
{
    $file = $_FILES['image'] ?? null;
    if (!is_array($file) || ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        throw new InvalidArgumentException('Selecione uma imagem válida.');
    }
    if (($file['size'] ?? 0) > 1024 * 1024) {
        throw new InvalidArgumentException('A imagem deve ter no máximo 1 MB.');
    }

    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    $extensions = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
        'image/gif' => 'gif',
    ];
    if (!isset($extensions[$mime]) || getimagesize($file['tmp_name']) === false) {
        throw new InvalidArgumentException('Use uma imagem JPG, PNG, WEBP ou GIF válida.');
    }

    $filename = bin2hex(random_bytes(16)) . '.' . $extensions[$mime];
    $destination = project_path('uploads') . DIRECTORY_SEPARATOR . $filename;
    if (!move_uploaded_file($file['tmp_name'], $destination)) {
        throw new RuntimeException('Não foi possível salvar a imagem enviada.');
    }

    return $filename;
}

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
if ($method === 'GET') {
    try {
        $rows = database()->query(
            'SELECT id, name, description, price_cents, badge, image
             FROM products ORDER BY id DESC'
        )->fetchAll();
        json_response(['products' => array_map('product_for_response', $rows)]);
    } catch (Throwable $error) {
        error_log($error->getMessage());
        json_response(['error' => 'Não foi possível carregar os produtos.'], 500);
    }
}

if ($method !== 'POST') {
    header('Allow: GET, POST');
    json_response(['error' => 'Método não permitido.'], 405);
}

require_admin(true);
require_csrf(true);

$name = trim((string) ($_POST['name'] ?? ''));
$description = trim((string) ($_POST['description'] ?? ''));
$price = trim((string) ($_POST['price'] ?? ''));
$badge = trim((string) ($_POST['badge'] ?? ''));

if ($name === '' || mb_strlen($name) > 80) {
    json_response(['error' => 'Informe um nome com até 80 caracteres.'], 422);
}
if ($description === '' || mb_strlen($description) > 300) {
    json_response(['error' => 'Informe uma descrição com até 300 caracteres.'], 422);
}
if (!preg_match('/^\d{1,6}(?:\.\d{1,2})?$/D', $price) || (float) $price <= 0) {
    json_response(['error' => 'Informe um preço válido maior que zero.'], 422);
}
if (!in_array($badge, ['', 'Destaque', 'Promoção'], true)) {
    json_response(['error' => 'Selecione um selo válido.'], 422);
}

$priceCents = (int) round((float) $price * 100);
$filename = null;
try {
    $filename = save_product_image();
    $statement = database()->prepare(
        'INSERT INTO products (name, description, price_cents, badge, image)
         VALUES (:name, :description, :price_cents, :badge, :image)'
    );
    $statement->execute([
        ':name' => $name,
        ':description' => $description,
        ':price_cents' => $priceCents,
        ':badge' => $badge,
        ':image' => $filename,
    ]);

    $product = database()->query(
        'SELECT id, name, description, price_cents, badge, image
         FROM products WHERE id = ' . (int) database()->lastInsertId()
    )->fetch();
    json_response(['product' => product_for_response($product)], 201);
} catch (InvalidArgumentException $error) {
    json_response(['error' => $error->getMessage()], 422);
} catch (Throwable $error) {
    if ($filename !== null) {
        @unlink(project_path('uploads') . DIRECTORY_SEPARATOR . $filename);
    }
    error_log($error->getMessage());
    json_response(['error' => 'Não foi possível cadastrar o produto.'], 500);
}
