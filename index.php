<?php
// Página pública: localhost/lkt?a=fulano
require 'config.php';

$apelido = strtolower(trim($_GET['a'] ?? ''));
$links   = [];
$pessoas = [];

try {
    $pdo = db();
    if ($apelido !== '') {
        $st = $pdo->prepare('SELECT url, nome FROM links WHERE apelido = :a ORDER BY nome');
        $st->execute([':a' => $apelido]);
        $links = $st->fetchAll();
    } else {
        $pessoas = $pdo->query('SELECT apelido, COUNT(*) AS total FROM links GROUP BY apelido ORDER BY apelido')->fetchAll();
    }
} catch (PDOException $ex) {
    $erroBanco = 'Não foi possível conectar ao banco de dados. Verifique o config.php.';
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= $apelido ? '@' . e($apelido) . ' · Linktree' : 'Linktree' ?></title>
  <link rel="stylesheet" href="style.css">
</head>
<body>
<main class="card">
  <?php if (!empty($erroBanco)): ?>
    <p class="msg erro"><?= e($erroBanco) ?></p>

  <?php elseif ($apelido !== ''): ?>
    <div class="avatar"><?= e(strtoupper(mb_substr($apelido, 0, 1))) ?></div>
    <h1>@<?= e($apelido) ?></h1>
    <?php if ($links): ?>
      <ul class="links">
        <?php foreach ($links as $l): ?>
          <li><a href="<?= e($l['url']) ?>" target="_blank" rel="noopener noreferrer"><?= e($l['nome']) ?></a></li>
        <?php endforeach; ?>
      </ul>
    <?php else: ?>
      <p class="vazio">Nenhum link encontrado para este usuário.</p>
    <?php endif; ?>

  <?php else: ?>
    <h1>Linktree</h1>
    <form method="get" class="inline">
      <input name="a" placeholder="apelido (ex.: fulano)" required>
      <button>Ver</button>
    </form>
    <?php if ($pessoas): ?>
      <ul class="links">
        <?php foreach ($pessoas as $p): ?>
          <li><a href="?a=<?= urlencode($p['apelido']) ?>">@<?= e($p['apelido']) ?> <small>(<?= (int)$p['total'] ?>)</small></a></li>
        <?php endforeach; ?>
      </ul>
    <?php endif; ?>
  <?php endif; ?>

  <p class="rodape">
    <?php if (is_admin()): ?>
      <a href="admin.php<?= $apelido ? '?apelido=' . urlencode($apelido) : '' ?>">Painel admin</a> ·
      <a href="logout.php">Sair</a>
    <?php else: ?>
      <a href="login.php">Área do administrador</a>
    <?php endif; ?>
  </p>
</main>
</body>
</html>
