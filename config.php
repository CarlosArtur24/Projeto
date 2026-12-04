<?php
// Configuração, conexão e funções auxiliares

session_start();

const DB_HOST = 'localhost';
const DB_NAME = 'linktree';
const DB_USER = 'root';
const DB_PASS = '';          // ajuste conforme seu MySQL (XAMPP: vazio)

function db(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4';
        $pdo = new PDO($dsn, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]);
    }
    return $pdo;
}

// Escapa saída HTML (evita XSS)
function e(?string $s): string
{
    return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
}

// ---------- Controle de acesso (Parte 3) ----------
function is_admin(): bool
{
    return !empty($_SESSION['admin_id']);
}

function require_admin(): void
{
    if (!is_admin()) {
        header('Location: login.php');
        exit;
    }
}

// ---------- CSRF ----------
function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

function csrf_check(): void
{
    $enviado = $_POST['csrf'] ?? '';
    if (!hash_equals($_SESSION['csrf'] ?? '', $enviado)) {
        http_response_code(403);
        exit('Token CSRF inválido. Volte e tente novamente.');
    }
}

// ---------- Mensagens flash ----------
function flash(?string $msg = null, string $tipo = 'ok')
{
    if ($msg !== null) {
        $_SESSION['flash'] = ['msg' => $msg, 'tipo' => $tipo];
        return null;
    }
    $f = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $f;
}

// ---------- Validação de um link ----------
function validar_link(array $d): array
{
    $url     = trim($d['url'] ?? '');
    $nome    = trim($d['nome'] ?? '');
    $apelido = strtolower(trim($d['apelido'] ?? ''));
    $erros   = [];

    if ($url === '' || strlen($url) > 255 || !filter_var($url, FILTER_VALIDATE_URL)
        || !preg_match('#^https?://#i', $url)) {
        $erros[] = 'URL inválida (use http:// ou https://, máximo 255 caracteres).';
    }
    if ($nome === '' || mb_strlen($nome) > 50) {
        $erros[] = 'Nome é obrigatório (máximo 50 caracteres).';
    }
    if (!preg_match('/^[a-z0-9_.-]{1,50}$/', $apelido)) {
        $erros[] = 'Apelido: use apenas letras, números, ponto, hífen ou sublinhado (máx. 50).';
    }

    return [$url, $nome, $apelido, $erros];
}
