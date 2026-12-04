<?php
// Login de administradores. No primeiro acesso (tabela vazia) cria o 1º admin.
require 'config.php';

$pdo  = db();
$erro = '';

$total        = (int)$pdo->query('SELECT COUNT(*) FROM admins')->fetchColumn();
$primeiroAcesso = ($total === 0);

if (is_admin()) {
    header('Location: admin.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $login = trim($_POST['login'] ?? '');
    $senha = $_POST['senha'] ?? '';

    if ($primeiroAcesso) {
        if (!preg_match('/^[A-Za-z0-9_.-]{3,50}$/', $login) || strlen($senha) < 6) {
            $erro = 'Login (3-50 caracteres válidos) e senha (mín. 6) são obrigatórios.';
        } else {
            $st = $pdo->prepare('INSERT INTO admins (login, senha_hash) VALUES (:l, :s)');
            $st->execute([':l' => $login, ':s' => password_hash($senha, PASSWORD_DEFAULT)]);
            session_regenerate_id(true);
            $_SESSION['admin_id'] = (int)$pdo->lastInsertId();
            header('Location: admin.php');
            exit;
        }
    } else {
        $st = $pdo->prepare('SELECT id, senha_hash FROM admins WHERE login = :l');
        $st->execute([':l' => $login]);
        $adm = $st->fetch();

        if ($adm && password_verify($senha, $adm['senha_hash'])) {
            session_regenerate_id(true);
            $_SESSION['admin_id'] = (int)$adm['id'];
            header('Location: admin.php');
            exit;
        }
        $erro = 'Login ou senha incorretos.';
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Login · Linktree</title>
  <link rel="stylesheet" href="style.css">
</head>
<body>
<main class="card">
  <h1><?= $primeiroAcesso ? 'Criar administrador' : 'Login' ?></h1>
  <?php if ($primeiroAcesso): ?>
    <p class="vazio">Primeiro acesso: cadastre o administrador do sistema.</p>
  <?php endif; ?>
  <?php if ($erro): ?><p class="msg erro"><?= e($erro) ?></p><?php endif; ?>

  <form method="post" class="coluna">
    <?= csrf_field() ?>
    <input name="login" placeholder="Login" required autofocus>
    <input name="senha" type="password" placeholder="Senha" required>
    <button><?= $primeiroAcesso ? 'Criar e entrar' : 'Entrar' ?></button>
  </form>
  <p class="rodape"><a href="index.php">← Voltar</a></p>
</main>
</body>
</html>
