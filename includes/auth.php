<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function is_logged_in(): bool {
    return !empty($_SESSION['token']) && !empty($_SESSION['user']);
}

function get_token(): string|null {
    return $_SESSION['token'] ?? null;
}

function get_user(): array|null {
    return $_SESSION['user'] ?? null;
}

function require_login(string $redirect = '/../index.php'): void {
    if (!is_logged_in()) {
        header('Location: ' . dirname($_SERVER['SCRIPT_NAME']) . $redirect . '?erro=sessao_expirada');
        exit;
    }
}

function require_role(string $role): void {
    require_login();
    $user = get_user();
    if (($user['perfil'] ?? '') !== $role) {
        $base = rtrim(dirname(dirname($_SERVER['SCRIPT_NAME'])), '/');
        header("Location: $base/index.php?erro=acesso_negado");
        exit;
    }
}

function login_redirect(): void {
    if (!is_logged_in()) return;
    $perfil = get_user()['perfil'] ?? '';
    $parts  = explode('/', trim($_SERVER['SCRIPT_NAME'], '/'));
    $base   = '/' . implode('/', array_slice($parts, 0, 2)); // sempre aponta pra /lunch/frontend
    if ($perfil === 'CLIENTE') {
        header("Location: $base/escola/dashboard.php");
    } elseif ($perfil === 'PRESTADOR') {
        header("Location: $base/fornecedor/dashboard.php");
    }
    exit;
}

function app_url(string $path = ''): string {
    $script = $_SERVER['SCRIPT_NAME'] ?? '';
    $depth  = substr_count(trim($script, '/'), '/');
    $prefix = str_repeat('../', max(0, $depth));
    return $prefix . ltrim($path, '/');
}
