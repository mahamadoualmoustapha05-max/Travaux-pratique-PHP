<?php
declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.use_strict_mode', '1');
    session_set_cookie_params([
        'httponly' => true,
        'secure' => isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'samesite' => 'Lax',
        'path' => '/',
    ]);
    session_start();
}

function h(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function text_length(string $value): int
{
    $count = preg_match_all('/./us', $value, $matches);
    return $count === false ? PHP_INT_MAX : $count;
}

function csrf_token(): string
{
    if (!isset($_SESSION['tp_csrf']) || !is_string($_SESSION['tp_csrf'])) {
        $_SESSION['tp_csrf'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['tp_csrf'];
}

function check_csrf(): void
{
    $token = $_POST['csrf'] ?? null;
    if (!is_string($token) || !hash_equals(csrf_token(), $token)) {
        http_response_code(400);
        exit('Jeton de sécurité invalide. Rechargez la page et réessayez.');
    }
}

function page_header(string $title): void
{
    $flash = $_SESSION['tp_flash'] ?? null;
    unset($_SESSION['tp_flash']);
    ?>
    <!doctype html>
    <html lang="fr">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title><?= h($title) ?> — TP PHP</title>
        <link rel="stylesheet" href="/style.css">
    </head>
    <body>
    <header class="topbar">
        <a href="/">TP PHP</a>
        <nav aria-label="Ateliers">
            <a href="/tp01_crud/">CRUD</a>
            <a href="/tp06_upload/">Upload</a>
        </nav>
    </header>
    <main class="container">
    <?php if (is_array($flash) && isset($flash['message'])): ?>
        <p class="notice" role="status"><?= h((string) $flash['message']) ?></p>
    <?php endif; ?>
    <?php
}

function page_footer(): void
{
    ?>
    </main>
    </body>
    </html>
    <?php
}
