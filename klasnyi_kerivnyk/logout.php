<?php
session_start();
require_once 'config.php';
require_once 'includes/db.php';
 
// Лог виходу
if (isset($_SESSION['user_id'])) {
    $log = getPdo()->prepare(
        "INSERT INTO log_zmin (tablitsa, id_zapysu, dia, opys, koristuvach)
         VALUES ('koristuvach', ?, 'LOGOUT', 'Вихід', ?)");
    $log->execute([$_SESSION['user_id'], $_SESSION['login'] ?? '']);
}
 
session_unset();
session_destroy();
header('Location: ' . SITE_URL . '/login.php?msg=logout');
exit;
