<?php
require_once '../../config.php';
require_once '../../includes/db.php';
require_once '../../includes/auth.php';
require_once '../../includes/functions.php';
vymahaty_rol(['administrator', 'klasnyi_kerivnyk']);

$pdo = getPdo();
$filter = $_GET['filter'] ?? 'aktyvni';

// Формуємо умови залежно від ролі
if (chy_rol('klasnyi_kerivnyk')) {
    $where = "k.id_klasnoho_kerivnyka = ?";
    $params = [$_SESSION['id_uchytelia']];
} else {
    // Адміністратор бачить усі класи
    $where = "1";
    $params = [];
}

if ($filter === 'aktyvni') {
    $where .= " AND u.aktyvnyi = TRUE";
} elseif ($filter === 'vybuli') {
    $where .= " AND u.aktyvnyi = FALSE";
}

$sql = "SELECT u.id_uchnia, u.prizvyshche, u.im_ya, u.po_batkovi,
               u.data_narodzhennia, u.stat,
               ss.nazva AS sots_status, u.aktyvnyi
        FROM uchen u
        LEFT JOIN sotsialnyi_status ss ON u.id_sots_statusu = ss.id_statusu
        INNER JOIN klas k ON u.id_klasu = k.id_klasu
        WHERE $where
        ORDER BY u.prizvyshche, u.im_ya";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$uchni = $stmt->fetchAll();

$pageTitle = 'Учні класу';
include '../../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <h1>Учні класу</h1>
    <a href="add.php" class="btn btn-primary">+ Додати учня</a>
</div>

<div class="btn-group mb-3" role="group">
    <a href="?filter=aktyvni"
       class="btn btn-outline-secondary <?= $filter==='aktyvni'?'active':'' ?>">
       Активні</a>
    <a href="?filter=vybuli"
       class="btn btn-outline-secondary <?= $filter==='vybuli'?'active':'' ?>">
       Вибулі</a>
    <a href="?filter=vsi"
       class="btn btn-outline-secondary <?= $filter==='vsi'?'active':'' ?>">
       Усі</a>
</div>

<table class="table table-hover">
    <thead class="table-light">
        <tr><th>№</th><th>Прізвище та ім'я</th>
            <th>Дата народження</th><th>Стать</th>
            <th>Соціальний статус</th><th>Дії</th></tr>
    </thead>
    <tbody>
    <?php foreach ($uchni as $i => $u): ?>
        <tr class="<?= $u['aktyvnyi'] ? '' : 'text-muted' ?>">
            <td><?= $i + 1 ?></td>
            <td><a href="view.php?id=<?= $u['id_uchnia'] ?>">
                <?= h(PIB($u['prizvyshche'], $u['im_ya'], $u['po_batkovi'])) ?>
            </a></td>
            <td><?= formatDate($u['data_narodzhennia']) ?></td>
            <td><?= h($u['stat']) ?></td>
            <td><?= h($u['sots_status'] ?? 'Звичайний') ?></td>
            <td>
                <a href="edit.php?id=<?= $u['id_uchnia'] ?>"
                   class="btn btn-sm btn-outline-secondary" title="Редагувати">✎</a>
                <a href="view.php?id=<?= $u['id_uchnia'] ?>"
                   class="btn btn-sm btn-outline-info" title="Картка учня">👁</a>
            </td>
        </tr>
    <?php endforeach; ?>
    <?php if (empty($uchni)): ?>
        <tr><td colspan="6" class="text-center text-muted">
            Немає записів за обраним фільтром</td></tr>
    <?php endif; ?>
    </tbody>
</table>
<p class="text-muted">Усього: <?= count($uchni) ?> учнів</p>

<?php include '../../includes/footer.php'; ?>