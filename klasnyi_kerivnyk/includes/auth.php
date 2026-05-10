<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/db.php';
 
/**
 * Вимагає авторизованого користувача. Перенаправляє на login.php
 * якщо користувач не авторизований або сесія прострочена.
 */
function vymahaty_avtoryzatsiyu(): void {
    if (!isset($_SESSION['user_id'])) {
        header('Location: ' . SITE_URL . '/login.php');
        exit;
    }
    if (isset($_SESSION['last_activity'])
        && time() - $_SESSION['last_activity'] > SESSION_TIMEOUT) {
        session_unset();
        session_destroy();
        header('Location: ' . SITE_URL
             . '/login.php?msg=session_expired');
        exit;
    }
    $_SESSION['last_activity'] = time();
}
 
/**
 * Вимагає одну з дозволених ролей.
 */
function vymahaty_rol(array $dozvoleni): void {
    vymahaty_avtoryzatsiyu();
    if (!in_array($_SESSION['rol'], $dozvoleni)) {
        http_response_code(403);
        die('Доступ заборонено для вашої ролі');
    }
}
 
/**
 * Перевіряє, чи має користувач певну роль.
 */
function chy_rol(string $rol): bool {
    return isset($_SESSION['rol']) && $_SESSION['rol'] === $rol;
}
 
/**
 * Перевіряє, чи має користувач хоча б одну з ролей.
 */
function chy_v_rolyakh(array $roli): bool {
    return isset($_SESSION['rol']) && in_array($_SESSION['rol'], $roli);
}
