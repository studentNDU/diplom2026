<?php
// Параметри підключення до бази даних
define('DB_HOST', 'localhost');
define('DB_NAME', 'klasnyi_kerivnyk');
define('DB_USER', 'root');
define('DB_PASS', '');
 
// Загальні налаштування
define('SITE_URL', 'http://localhost/klasnyi_kerivnyk');
define('SESSION_TIMEOUT', 1800); // 30 хвилин
 
// Часовий пояс
date_default_timezone_set('Europe/Kyiv');
 
// Налаштування звіту про помилки (для розробки)
error_reporting(E_ALL);
ini_set('display_errors', 1);
