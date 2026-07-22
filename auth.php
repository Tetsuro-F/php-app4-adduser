<?php
declare(strict_types=1);

require_once __DIR__ . '/db.php';

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

function current_user(): ?array
{
    $userId = $_SESSION['user_id'] ?? null;
    if (!is_int($userId) && !ctype_digit((string)$userId)) {
        return null;
    }

    $user = db_find_user_by_id((int)$userId);
    if ($user === null) {
        logout_user();
        return null;
    }

    return $user;
}

function login_user(array $user): void
{
    session_regenerate_id(true);
    $_SESSION['user_id'] = (int)$user['id'];
    $_SESSION['user_name'] = (string)$user['name'];
    $_SESSION['is_admin'] = ((int)$user['is_admin']) === 1;
}

function logout_user(): void
{
    $_SESSION = [];

    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
    }

    session_destroy();
}

function require_login(): void
{
    if (current_user() !== null) {
        return;
    }

    header('Location: login.php');
    exit;
}

function is_admin(): bool
{
    return (bool)($_SESSION['is_admin'] ?? false);
}

function require_admin(): void
{
    require_login();

    if (is_admin()) {
        return;
    }

    header('Location: read.php?error=permission');
    exit;
}
