<?php
/**
 * Безпечне виведення HTML.
 */
function h(?string $s): string {
    return htmlspecialchars($s ?? '', ENT_QUOTES | ENT_HTML5, 'UTF-8');
}
 
/**
 * Установка flash-повідомлення.
 */
function flash_set(string $type, string $message): void {
    if (!isset($_SESSION['flash'])) $_SESSION['flash'] = [];
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}
 
/**
 * Отримання та очищення flash-повідомлень.
 */
function flash_get(): array {
    $messages = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $messages;
}
 
/**
 * Форматування дати для виведення (рр.мм.дд → дд.мм.рр).
 */
function formatDate(?string $date): string {
    if (!$date) return '—';
    return date('d.m.Y', strtotime($date));
}
 
/**
 * Формування ПІБ.
 */
function PIB(string $prizvyshche, string $imya, ?string $poBatkovi): string {
    return trim($prizvyshche . ' ' . $imya . ' ' . ($poBatkovi ?? ''));
}
 
/**
 * Перенаправлення на іншу сторінку.
 */
function redirect(string $url): void {
    header('Location: ' . $url);
    exit;
}
 
/**
 * Валідація дати у форматі YYYY-MM-DD.
 */
function isValidDate(string $date): bool {
    $d = DateTime::createFromFormat('Y-m-d', $date);
    return $d && $d->format('Y-m-d') === $date;
}
