# K.Artes

## Executar no XAMPP

1. Coloque o projeto em `C:\xampp\htdocs\K.A` e inicie o Apache no painel do XAMPP.
2. Acesse `http://localhost/K.A/setup-admin.php` para criar o primeiro administrador. O cadastro inicial fica indisponível depois que essa conta é criada.
3. Entre em `http://localhost/K.A/login.php` e use o e-mail e a senha escolhidos.
4. Cadastre produtos no painel administrativo. Eles são salvos em SQLite (`storage/kartes.sqlite`), e as imagens ficam em `uploads/`.
5. Abra `http://localhost/K.A/produtos.html` para ver o catálogo público.

O PHP precisa ter as extensões PDO SQLite e Fileinfo habilitadas, e o Apache precisa ter permissão de escrita nas pastas `storage/` e `uploads/`. Não abra as páginas diretamente como arquivos `file://`; o cadastro e o login dependem do servidor PHP.
