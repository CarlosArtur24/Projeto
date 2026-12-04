<?php
// Painel do administrador: listar, incluir, alterar e excluir links
require 'config.php';
require_admin();

$pdo = db();

// ---------- Processamento dos formulários (POST) ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $op = $_POST['op'] ?? '';

    if ($op === 'excluir') {
        $st = $pdo->prepare('DELETE FROM links WHERE url = :u');
        $st->execute([':u' => $_POST['url'] ?? '']);
        flash('Link excluído.');
        header('Location: admin.php?apelido=' . urlencode($_POST['apelido'] ?? ''));
        exit;
    }

    if ($op === 'incluir' || $op === 'alterar') {
        [$url, $nome, $apelido, $erros] = validar_link($_POST);

        if (!$erros) {
            try {
                if ($op === 'incluir') {
                    $st = $pdo->prepare('INSERT INTO links (url, nome, apelido) VALUES (:u, :n, :a)');
                    $st->execute([':u' => $url, ':n' => $nome, ':a' => $apelido]);
                    flash('Link incluído.');
                } else {
                    $st = $pdo->prepare('UPDATE links SET url = :u, nome = :n, apelido = :a WHERE url = :orig');
                    $st->execute([':u' => $url, ':n' => $nome, ':a' => $apelido, ':orig' => $_POST['url_original'] ?? '']);
                    flash('Link alterado.');
                }
                header('Location: admin.php?apelido=' . urlencode($apelido));
                exit;
            } catch (PDOException $ex) {
                $erros[] = ($ex->getCode() === '23000')
                    ? 'Esta URL já está cadastrada (a URL é chave primária).'
                    : 'Erro ao salvar no banco de dados.';
            }
        }
        $form = ['url' => $url, 'nome' => $nome, 'apelido' => $apelido,
                 'url_original' => $_POST['url_original'] ?? '', 'modo' => $op === 'alterar' ? 'alterar' : 'incluir'];
    }
}

// ---------- Dados para a tela (GET) ----------
$filtro = strtolower(trim($_GET['apelido'] ?? ''));

// Formulário de edição vindo do link "Editar"
if (!isset($form) && isset($_GET['editar'])) {
    $st = $pdo->prepare('SELECT url, nome, apelido FROM links WHERE url = :u');
    $st->execute([':u' => $_GET['editar']]);
    if ($r = $st->fetch()) {
        $form = $r + ['url_original' => $r['url'], 'modo' => 'alterar'];
    }
}
$form = $form ?? ['url' => '', 'nome' => '', 'apelido' => $filtro, 'url_original' => '', 'modo' => 'incluir'];

if ($filtro !== '') {
    $st = $pdo->prepare('SELECT url, nome, apelido FROM links WHERE apelido = :a ORDER BY nome');
    $st->execute([':a' => $filtro]);
} else {
    $st = $pdo->query('SELECT url, nome, apelido FROM links ORDER BY apelido, nome');
}
$links = $st->fetchAll();
$flash = flash();
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Admin · Linktree</title>
  <link rel="stylesheet" href="style.css">
</head>
<body>
<main class="card larga">
  <h1>Painel administrativo</h1>
  <p class="rodape topo"><a href="index.php">Ver site</a> · <a href="logout.php">Sair</a></p>

  <?php if ($flash): ?><p class="msg <?= e($flash['tipo']) ?>"><?= e($flash['msg']) ?></p><?php endif; ?>
  <?php foreach ($erros ?? [] as $er): ?><p class="msg erro"><?= e($er) ?></p><?php endforeach; ?>

  <h2><?= $form['modo'] === 'alterar' ? 'Alterar link' : 'Novo link' ?></h2>
  <form method="post" class="coluna">
    <?= csrf_field() ?>
    <input type="hidden" name="op" value="<?= e($form['modo']) ?>">
    <input type="hidden" name="url_original" value="<?= e($form['url_original']) ?>">
    <input name="url" type="url" maxlength="255" placeholder="https://..." value="<?= e($form['url']) ?>" required>
    <input name="nome" maxlength="50" placeholder="Nome do botão (ex.: Instagram)" value="<?= e($form['nome']) ?>" required>
    <input name="apelido" maxlength="50" placeholder="Apelido do dono (ex.: fulano)" value="<?= e($form['apelido']) ?>" required>
    <div class="linha">
      <button><?= $form['modo'] === 'alterar' ? 'Salvar alterações' : 'Incluir' ?></button>
      <?php if ($form['modo'] === 'alterar'): ?><a class="btn sec" href="admin.php?apelido=<?= urlencode($filtro) ?>">Cancelar</a><?php endif; ?>
    </div>
  </form>

  <h2>Links cadastrados</h2>
  <form method="get" class="inline">
    <input name="apelido" placeholder="Filtrar por apelido" value="<?= e($filtro) ?>">
    <button>Filtrar</button>
    <?php if ($filtro !== ''): ?><a class="btn sec" href="admin.php">Limpar</a><?php endif; ?>
  </form>

  <?php if ($links): ?>
  <table>
    <thead><tr><th>Apelido</th><th>Nome</th><th>URL</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($links as $l): ?>
      <tr>
        <td><a href="index.php?a=<?= urlencode($l['apelido']) ?>">@<?= e($l['apelido']) ?></a></td>
        <td><?= e($l['nome']) ?></td>
        <td class="url"><?= e($l['url']) ?></td>
        <td class="acoes">
          <a class="btn sec" href="admin.php?apelido=<?= urlencode($filtro) ?>&amp;editar=<?= urlencode($l['url']) ?>">Editar</a>
          <form method="post" onsubmit="return confirm('Excluir este link?');">
            <?= csrf_field() ?>
            <input type="hidden" name="op" value="excluir">
            <input type="hidden" name="url" value="<?= e($l['url']) ?>">
            <input type="hidden" name="apelido" value="<?= e($filtro) ?>">
            <button class="perigo">Excluir</button>
          </form>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  <?php else: ?>
    <p class="vazio">Nenhum link cadastrado.</p>
  <?php endif; ?>
</main>
</body>
</html>
