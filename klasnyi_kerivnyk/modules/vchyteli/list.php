<?php
require_once '../../config.php';
require_once '../../includes/db.php';
require_once '../../includes/auth.php';
require_once '../../includes/functions.php';

vymahaty_rol(['administrator']);

$pdo = getPdo();
$sql = "SELECT id_uchytelia, prizvyshche, im_ya, po_batkovi, aktyvnyi, telefon, email
        FROM uchitel ORDER BY prizvyshche, im_ya";
$stmt = $pdo->query($sql);
$teachers = $stmt->fetchAll();

$pageTitle = 'Вчителі';
include '../../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <h1>Вчителі</h1>
    <a href="add.php" class="btn btn-primary">+ Додати вчителя</a>
</div>

<table class="table table-hover">
    <thead class="table-light">
        <tr><th>№</th><th>ПІБ</th><th>Телефон</th><th>Email</th><th>Статус</th><th>Дії</th></tr>
    </thead>
    <tbody>
    <?php foreach ($teachers as $i => $t): ?>
        <tr class="<?= $t['aktyvnyi'] ? '' : 'text-muted' ?>">
            <td><?= $i + 1 ?></td>
            <td><?= h(PIB($t['prizvyshche'], $t['im_ya'], $t['po_batkovi'])) ?></td>
            <td><?= h($t['telefon'] ?? '—') ?></td>
            <td><?= h($t['email'] ?? '—') ?></td>
            <td><?= $t['aktyvnyi'] ? 'Активний' : 'Неактивний' ?></td>
            <td>
                <a href="edit.php?id=<?= $t['id_uchytelia'] ?>" class="btn btn-sm btn-outline-secondary">✎</a>
            </td>
        </tr>
    <?php endforeach; ?>
    <?php if (empty($teachers)): ?>
        <tr><td colspan="6" class="text-center text-muted">Немає жодного вчителя</td></tr>
    <?php endif; ?>
    </tbody>
</table>

<?php include '../../includes/footer.php'; ?>