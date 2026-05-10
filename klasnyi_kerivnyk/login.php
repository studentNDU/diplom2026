<?php
session_start();
require_once 'config.php';
require_once 'includes/db.php';
require_once 'includes/functions.php';
 
$pomylka = '';
$povidomlennia = '';
 
if (isset($_GET['msg'])) {
    $povidomlennia = match($_GET['msg']) {
        'session_expired' => 'Сесія прострочена. Увійдіть знову.',
        'logout' => 'Ви успішно вийшли з системи.',
        default => ''
    };
}
 
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $login = trim($_POST['login'] ?? '');
    $parol = $_POST['parol'] ?? '';
    
    if (empty($login) || empty($parol)) {
        $pomylka = 'Введіть логін і пароль';
    } else {
        $stmt = getPdo()->prepare(
            "SELECT id_koristuvacha, login, hash_parolia, rol, id_uchytelia
             FROM koristuvach WHERE login = ? AND aktyvnyi = TRUE");
        $stmt->execute([$login]);
        $user = $stmt->fetch();
        
        if ($user && password_verify($parol, $user['hash_parolia'])) {
            session_regenerate_id(true);
            $_SESSION['user_id'] = $user['id_koristuvacha'];
            $_SESSION['login'] = $user['login'];
            $_SESSION['rol'] = $user['rol'];
            $_SESSION['id_uchytelia'] = $user['id_uchytelia'];
            $_SESSION['last_activity'] = time();
            
            // Оновлення часу останнього входу
            $upd = getPdo()->prepare(
                "UPDATE koristuvach SET ostannii_vkhid = NOW()
                 WHERE id_koristuvacha = ?");
            $upd->execute([$user['id_koristuvacha']]);
            
            // Лог
            $log = getPdo()->prepare(
                "INSERT INTO log_zmin (tablitsa, id_zapysu, dia, opys, koristuvach)
                 VALUES ('koristuvach', ?, 'LOGIN', 'Успішний вхід', ?)");
            $log->execute([$user['id_koristuvacha'], $login]);
            
            redirect(SITE_URL . '/index.php');
        } else {
            $pomylka = 'Невірний логін або пароль';
            // Затримка для уповільнення brute-force
            sleep(1);
        }
    }
}
?>
<!DOCTYPE html>
<html lang="uk">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Вхід — Класний керівник</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css"
          rel="stylesheet">
</head>
<body class="bg-light">
<div class="container" style="max-width: 420px; margin-top: 80px;">
    <div class="card shadow">
        <div class="card-body p-4">
            <h3 class="text-center mb-4">Вхід у систему</h3>
            <?php if ($pomylka): ?>
                <div class="alert alert-danger"><?= h($pomylka) ?></div>
            <?php endif; ?>
            <?php if ($povidomlennia): ?>
                <div class="alert alert-info"><?= h($povidomlennia) ?></div>
            <?php endif; ?>
            <form method="POST" autocomplete="on">
                <div class="mb-3">
                    <label for="login" class="form-label">Логін</label>
                    <input type="text" id="login" name="login"
                           class="form-control" required
                           value="<?= h($_POST['login'] ?? '') ?>">
                </div>
                <div class="mb-3">
                    <label for="parol" class="form-label">Пароль</label>
                    <input type="password" id="parol" name="parol"
                           class="form-control" required>
                </div>
                <button type="submit" class="btn btn-primary w-100">
                    Увійти
                </button>
            </form>
        </div>
    </div>
</div>
</body>
</html>
