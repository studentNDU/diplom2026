<?php
require_once '../../config.php';
require_once '../../includes/db.php';
require_once '../../includes/auth.php';
require_once '../../includes/functions.php';
vymahaty_rol(['administrator', 'klasnyi_kerivnyk', 'uchytel']);

$pdo = getPdo();
$id_predmeta = (int)($_GET['predmet'] ?? 0);
$semestr = (int)($_GET['semestr'] ?? 1);

// Список доступних предметів
$predmety = $pdo->query("SELECT id_predmeta, nazva FROM predmet ORDER BY nazva")->fetchAll();
if (!$id_predmeta && $predmety) $id_predmeta = $predmety[0]['id_predmeta'];

// Учні класу
$stmt = $pdo->prepare("
    SELECT u.id_uchnia, u.prizvyshche, u.im_ya
    FROM uchen u
    INNER JOIN klas k ON u.id_klasu = k.id_klasu
    WHERE k.id_klasnoho_kerivnyka = ? AND u.aktyvnyi = TRUE
    ORDER BY u.prizvyshche");
$stmt->execute([$_SESSION['id_uchytelia']]);
$uchni = $stmt->fetchAll();

// Оцінки за предмет і семестр (тільки якщо є учні)
$otsinky_map = [];
if (!empty($uchni)) {
    $in_placeholders = implode(',', array_fill(0, count($uchni), '?'));
    $stmt = $pdo->prepare("
        SELECT id_uchnia, GROUP_CONCAT(
          CONCAT(bal, ':', DATE_FORMAT(data,'%d.%m'))
          ORDER BY data SEPARATOR ', ') AS otsinky,
          ROUND(AVG(bal), 2) AS sered
        FROM otsinka
        WHERE id_predmeta = ? AND semestr = ?
          AND id_uchnia IN ($in_placeholders)
        GROUP BY id_uchnia");
    $params = array_merge([$id_predmeta, $semestr], array_column($uchni, 'id_uchnia'));
    $stmt->execute($params);
    foreach ($stmt->fetchAll() as $row) {
        $otsinky_map[$row['id_uchnia']] = $row;
    }
}

$pageTitle = 'Журнал оцінок';
include '../../includes/header.php';
?>

<h1>Журнал оцінок</h1>

<form method="GET" class="row g-3 mb-3">
    <div class="col-md-6">
        <label class="form-label">Предмет</label>
        <select name="predmet" class="form-select" onchange="this.form.submit()">
            <?php foreach ($predmety as $p): ?>
                <option value="<?= $p['id_predmeta'] ?>"
                  <?= $id_predmeta == $p['id_predmeta'] ? 'selected' : '' ?>>
                    <?= h($p['nazva']) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="col-md-3">
        <label class="form-label">Семестр</label>
        <select name="semestr" class="form-select" onchange="this.form.submit()">
            <option value="1" <?= $semestr==1?'selected':'' ?>>I семестр</option>
            <option value="2" <?= $semestr==2?'selected':'' ?>>II семестр</option>
        </select>
    </div>
    <div class="col-md-3 d-flex align-items-end">
        <a href="vystavyty.php?predmet=<?= $id_predmeta ?>"
           class="btn btn-primary">+ Виставити оцінки</a>
    </div>
</form>

<table class="table table-bordered table-hover">
    <thead class="table-light">
        <tr><th>Учень</th><th>Оцінки (за датами)</th><th>Середній бал</th></tr>
    </thead>
    <tbody>
    <?php if (empty($uchni)): ?>
        <tr><td colspan="3" class="text-center">Немає активних учнів у вашому класі</td></tr>
    <?php else: ?>
        <?php foreach ($uchni as $u): ?>
            <?php $row = $otsinky_map[$u['id_uchnia']] ?? null; ?>
            <tr>
                <td><?= h($u['prizvyshche'] . ' ' . $u['im_ya']) ?></td>
                <td><?= h($row['otsinky'] ?? '—') ?></td>
                <td><strong><?= $row['sered'] ?? '—' ?></strong></td>
            </tr>
        <?php endforeach; ?>
    <?php endif; ?>
    </tbody>
</table>

<?php include '../../includes/footer.php'; ?>