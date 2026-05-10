<?php
require_once '../../config.php';
require_once '../../includes/db.php';
require_once '../../includes/auth.php';
require_once '../../includes/functions.php';

vymahaty_rol(['administrator', 'klasnyi_kerivnyk']);

$pdo = getPdo();
$filter = $_GET['filter'] ?? 'vsi';

// Визначаємо клас поточного користувача (тільки для класного керівника)
if (chy_rol('klasnyi_kerivnyk')) {
    $stmt = $pdo->prepare("SELECT id_klasu FROM klas WHERE id_klasnoho_kerivnyka = ?");
    $stmt->execute([$_SESSION['id_uchytelia']]);
    $id_klasu = (int)$stmt->fetchColumn();
} else {
    // Для адміністратора – можна обрати клас, або показати всі
    $id_klasu = (int)($_GET['id_klasu'] ?? 1);
}

$sql = "SELECT z.*, t.nazva AS typ_nazva,
        (SELECT COUNT(*) FROM uchast_u_zakhodi WHERE id_zakhodu = z.id_zakhodu) AS kilkist_uchasnykiv
        FROM zakhid z
        LEFT JOIN tip_zakhodu t ON z.id_typu = t.id_typu
        WHERE z.id_klasu = ?";
$params = [$id_klasu];

if ($filter === 'maybutni') {
    $sql .= " AND z.data >= CURDATE()";
} elseif ($filter === 'myntsi') {
    $sql .= " AND z.data < CURDATE()";
}
$sql .= " ORDER BY z.data DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$zakhody = $stmt->fetchAll();

// Отримуємо список типів заходів для фільтра
$typy = $pdo->query("SELECT id_typu, nazva FROM tip_zakhodu ORDER BY nazva")->fetchAll();

$pageTitle = 'Виховні заходи';
include '../../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <h1>Виховні заходи</h1>
    <a href="add.php" class="btn btn-primary">+ Створити захід</a>
</div>

<div class="btn-group mb-3" role="group">
    <a href="?filter=vsi" class="btn btn-outline-secondary <?= $filter==='vsi'?'active':'' ?>">Всі</a>
    <a href="?filter=maybutni" class="btn btn-outline-secondary <?= $filter==='maybutni'?'active':'' ?>">Майбутні</a>
    <a href="?filter=myntsi" class="btn btn-outline-secondary <?= $filter==='myntsi'?'active':'' ?>">Минулі</a>
</div>

<table class="table table-hover">
    <thead>
        <tr><th>Назва</th><th>Дата</th><th>Тип</th><th>Місце</th><th>Учасників</th><th>Дії</th></tr>
    </thead>
    <tbody>
    <?php foreach ($zakhody as $z): ?>
        <tr>
            <td><strong><?= h($z['nazva']) ?></strong></td>
            <td><?= formatDate($z['data']) ?></td>
            <td><?= h($z['typ_nazva'] ?? '—') ?></td>
            <td><?= h($z['mistse'] ?? '—') ?></td>
            <td><?= $z['kilkist_uchasnykiv'] ?></td>
            <td>
                <a href="view.php?id=<?= $z['id_zakhodu'] ?>" class="btn btn-sm btn-outline-info">Деталі</a>
                <a href="edit.php?id=<?= $z['id_zakhodu'] ?>" class="btn btn-sm btn-outline-secondary">Редагувати</a>
            </td>
        </tr>
    <?php endforeach; ?>
    <?php if (empty($zakhody)): ?>
        <tr><td colspan="6" class="text-center">Немає заходів</td></tr>
    <?php endif; ?>
    </tbody>
</table>

<?php include '../../includes/footer.php'; ?>