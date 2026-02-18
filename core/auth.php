<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function basePath()
{
    $base = getenv('APP_BASE_PATH');
    if ($base === false || $base === '') {
        $base = '/sistem-kgb';
    }

    return rtrim($base, '/');
}

function appUrl($path = '')
{
    return basePath() . '/' . ltrim($path, '/');
}

function isLogin()
{
    return isset($_SESSION['user']) && is_array($_SESSION['user']);
}

function user()
{
    return $_SESSION['user'] ?? null;
}

function requireLogin()
{
    if (!isLogin()) {
        header('Location: ' . appUrl('/modules/auth/login.php'));
        exit;
    }
}
