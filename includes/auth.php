<?php
/**
 * Manejo de sesión y autenticación del panel admin.
 */
require_once __DIR__ . '/config.php';

function auth_start(): void
{
    if (session_status() === PHP_SESSION_NONE) {
        session_name(SESSION_NAME);
        session_start();
    }
}

function auth_check(): bool
{
    auth_start();
    return !empty($_SESSION['uid']);
}

/** Redirige al login si no hay sesión activa. Úsalo al inicio de páginas protegidas. */
function auth_require(): void
{
    if (!auth_check()) {
        header('Location: ' . BASE_URL . '/admin/login.php');
        exit;
    }
}

function auth_login(string $usuario, string $password): bool
{
    require_once __DIR__ . '/db.php';
    auth_start();

    $stmt = db()->prepare('SELECT id, usuario, password_hash, nombre FROM usuarios WHERE usuario = ? LIMIT 1');
    $stmt->execute([$usuario]);
    $row = $stmt->fetch();

    if ($row && password_verify($password, $row['password_hash'])) {
        session_regenerate_id(true);
        $_SESSION['uid']    = (int) $row['id'];
        $_SESSION['uname']  = $row['usuario'];
        $_SESSION['nombre'] = $row['nombre'] ?? $row['usuario'];
        return true;
    }
    return false;
}

function auth_logout(): void
{
    auth_start();
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    session_destroy();
}

/** Token CSRF para formularios del admin. */
function csrf_token(): string
{
    auth_start();
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_check(?string $token): bool
{
    auth_start();
    return !empty($token) && !empty($_SESSION['csrf']) && hash_equals($_SESSION['csrf'], $token);
}
