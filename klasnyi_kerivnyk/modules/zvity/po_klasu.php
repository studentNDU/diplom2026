<?php
require_once '../../config.php';
require_once '../../includes/db.php';
require_once '../../includes/auth.php';
require_once '../../includes/functions.php';
vymahaty_avtoryzatsiyu();
 
$pdo = getPdo();
$id_klasu = 1; // Для класного керівника — його клас
 
if (chy_rol('klasnyi_kerivnyk')) {
    $stmt = $pdo->prepare("SELECT id_klasu FROM klas
                           WHERE id_klasnoho_kerivnyka = ?");
    $stmt->execute([$_SESSION['id_uchytelia']]);
    $id_klasu = (int)$stmt->fetchColumn();
}
 
// Використовуємо представлення з Додатка В
$stmt = $pdo->prepare("SELECT * FROM v_pasport_klasu WHERE id_klasu = ?");
$stmt->execute([$id_klasu]);
$pasport = $stmt->fetch();
 
$stmt = $pdo->prepare("SELECT * FROM v_uspishnist_klasu WHERE id_klasu = ?");
$stmt->execute([$id_klasu]);
$uspishnist = $stmt->fetchAll();
 
// Рейтинг учнів
$stmt = $pdo->prepare("
    SELECT prizvyshche, im_ya, ROUND(AVG(o.bal), 2) AS sered,
           RANK() OVER (ORDER BY AVG(o.bal) DESC) AS reyt
    FROM uchen u
    INNER JOIN otsinka o ON u.id_uchnia = o.id_uchnia
    WHERE u.id_klasu = ? AND u.aktyvnyi = TRUE
    GROUP BY u.id_uchnia ORDER BY sered DESC");
$stmt->execute([$id_klasu]);
$reyting = $stmt->fetchAll();
 
$pageTitle = 'Звіт по класу';
include '../../includes/header.php';
?>
 
<h1>Звіт по класу</h1>
 
<?php if ($pasport): ?>
<h4>Соціальний паспорт класу</h4>
<div class="row g-2 mb-4">
    <div class="col-md-2"><div class="card text-bg-primary p-2">
        Усього: <strong><?= $pasport['vsoho_uchniv'] ?></strong></div></div>
    <div class="col-md-2"><div class="card p-2">
        Хлопчиків: <?= $pasport['khlopchykiv'] ?></div></div>
    <div class="col-md-2"><div class="card p-2">
        Дівчаток: <?= $pasport['divchatok'] ?></div></div>
    <div class="col-md-2"><div class="card text-bg-warning p-2">
        ВПО: <?= $pasport['vpo'] ?></div></div>
    <div class="col-md-2"><div class="card text-bg-danger p-2">
        Діти учасн.БД: <?= $pasport['dity_uchasnykiv_bd'] ?></div></div>
    <div class="col-md-2"><div class="card text-bg-info p-2">
        ООП: <?= $pasport['oop'] ?></div></div>
</div>
<?php endif; ?>
 
<div class="row">
    <div class="col-md-6">
        <h4>Успішність по предметах</h4>
        <table class="table table-sm">
            <thead><tr><th>Предмет</th><th>Сер.</th>
                <th>Мін.</th><th>Макс.</th></tr></thead>
            <tbody>
            <?php foreach ($uspishnist as $up): ?>
                <tr>
                    <td><?= h($up['predmet']) ?></td>
                    <td><strong><?= $up['seredniy_bal'] ?></strong></td>
                    <td><?= $up['min_bal'] ?></td>
                    <td><?= $up['max_bal'] ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <div class="col-md-6">
        <h4>Рейтинг учнів</h4>
        <ol class="list-group list-group-numbered">
            <?php foreach (array_slice($reyting, 0, 10) as $r): ?>
                <li class="list-group-item d-flex justify-content-between">
                    <span><?= h($r['prizvyshche'] . ' ' . $r['im_ya']) ?></span>
                    <strong><?= $r['sered'] ?></strong>
                </li>
            <?php endforeach; ?>
        </ol>
    </div>
</div>
 
<?php include '../../includes/footer.php'; ?>
