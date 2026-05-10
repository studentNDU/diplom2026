<?php
require_once '../../config.php';
require_once '../../includes/db.php';
require_once '../../includes/auth.php';
require_once '../../includes/functions.php';
vymahaty_avtoryzatsiyu();

$id = (int)($_GET['id'] ?? 0);
if ($id <= 0) {
    flash_set('warning', 'Некоректний ID учня');
    redirect(SITE_URL . '/modules/uchni/list.php');
}

$pdo = getPdo();

// Особисті дані учня
$stmt = $pdo->prepare("
    SELECT u.*, k.nazva_klasu, ss.nazva AS sots_status_nazva
    FROM uchen u
    INNER JOIN klas k ON u.id_klasu = k.id_klasu
    LEFT JOIN sotsialnyi_status ss ON u.id_sots_statusu = ss.id_statusu
    WHERE u.id_uchnia = ?");
$stmt->execute([$id]);
$u = $stmt->fetch();
if (!$u) {
    flash_set('warning', 'Учня не знайдено');
    redirect(SITE_URL . '/modules/uchni/list.php');
}

// Батьки учня
$stmt = $pdo->prepare("
    SELECT b.*, ts.nazva AS typ_zviazku, ub.osnovnyi_kontakt
    FROM uchen_batky ub
    INNER JOIN batky b ON ub.id_batka = b.id_batka
    INNER JOIN tip_sporidnenosti ts ON ub.id_typu_sporidnenosti = ts.id_typu
    WHERE ub.id_uchnia = ?");
$stmt->execute([$id]);
$batky = $stmt->fetchAll();

// Середній бал по предметах
$stmt = $pdo->prepare("
    SELECT p.nazva AS predmet, ROUND(AVG(o.bal), 2) AS sered,
           COUNT(o.id_otsinky) AS kil
    FROM otsinka o
    INNER JOIN predmet p ON o.id_predmeta = p.id_predmeta
    WHERE o.id_uchnia = ?
    GROUP BY p.id_predmeta
    ORDER BY p.nazva");
$stmt->execute([$id]);
$otsinky = $stmt->fetchAll();

// Спостереження — виправлено: додано s.kategoria
$stmt = $pdo->prepare("
    SELECT s.*, uc.prizvyshche AS avtor_prizv, s.kategoria
    FROM sposterezhennia s
    LEFT JOIN uchitel uc ON s.id_avtora = uc.id_uchytelia
    WHERE s.id_uchnia = ? AND (s.konfidentsiine = FALSE
       OR s.id_avtora = ?)
    ORDER BY s.data DESC LIMIT 20");
$stmt->execute([$id, $_SESSION['id_uchytelia'] ?? 0]);
$sposterezhennia = $stmt->fetchAll();

$pageTitle = 'Картка учня — ' . PIB($u['prizvyshche'], $u['im_ya'], '');
include '../../includes/header.php';
?>

<div class="d-flex justify-content-between mb-3">
    <h1><?= h(PIB($u['prizvyshche'], $u['im_ya'], $u['po_batkovi'])) ?></h1>
    <div>
        <a href="edit.php?id=<?= $u['id_uchnia'] ?>"
           class="btn btn-outline-secondary">Редагувати</a>
        <a href="<?= SITE_URL ?>/modules/zvity/po_uchniu.php?id=<?= $u['id_uchnia'] ?>"
           class="btn btn-primary">Звіт</a>
    </div>
</div>

<ul class="nav nav-tabs" role="tablist">
    <li class="nav-item"><button class="nav-link active"
        data-bs-toggle="tab" data-bs-target="#osob">Особисті дані</button></li>
    <li class="nav-item"><button class="nav-link"
        data-bs-toggle="tab" data-bs-target="#bat">Батьки</button></li>
    <li class="nav-item"><button class="nav-link"
        data-bs-toggle="tab" data-bs-target="#otc">Успішність</button></li>
    <li class="nav-item"><button class="nav-link"
        data-bs-toggle="tab" data-bs-target="#spos">Спостереження</button></li>
</ul>

<div class="tab-content border border-top-0 p-3">
    <div class="tab-pane active" id="osob">
        <table class="table table-sm">
            <tr><th>Дата народження:</th><td><?= formatDate($u['data_narodzhennia']) ?></td></tr>
            <tr><th>Стать:</th><td><?= h($u['stat']) ?></td></tr>
            <tr><th>Громадянство:</th><td><?= h($u['gromadyanstvo'] ?? '—') ?></td></tr>
            <tr><th>Адреса:</th><td><?= h($u['adresa'] ?? '—') ?></td></tr>
            <tr><th>Телефон:</th><td><?= h($u['telefon'] ?? '—') ?></td></tr>
            <tr><th>Email:</th><td><?= h($u['email'] ?? '—') ?></td></tr>
            <tr><th>Клас:</th><td><?= h($u['nazva_klasu']) ?></td></tr>
            <tr><th>Соціальний статус:</th><td><?= h($u['sots_status_nazva'] ?? 'Звичайний') ?></td></tr>
            <tr><th>Форма навчання:</th><td><?= h($u['forma_navchannia']) ?></td></tr>
            <tr><th>Дата прибуття:</th><td><?= formatDate($u['data_prybuttia']) ?></td></tr>
        </table>
    </div>
    <div class="tab-pane" id="bat">
        <?php foreach ($batky as $b): ?>
            <div class="card mb-2">
                <div class="card-body">
                    <h5 class="card-title">
                        <?= h(PIB($b['prizvyshche'], $b['im_ya'], $b['po_batkovi'])) ?>
                        <span class="badge bg-secondary"><?= h($b['typ_zviazku']) ?></span>
                        <?php if ($b['osnovnyi_kontakt']): ?>
                            <span class="badge bg-success">Основний</span>
                        <?php endif; ?>
                    </h5>
                    <p class="mb-1">📞 <?= h($b['telefon'] ?? '—') ?></p>
                    <p class="mb-1">✉ <?= h($b['email'] ?? '—') ?></p>
                    <p class="mb-0">🏢 <?= h($b['mistse_roboty'] ?? '—') ?>
                       <?= $b['posada'] ? ', ' . h($b['posada']) : '' ?></p>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
    <div class="tab-pane" id="otc">
        <table class="table table-striped">
            <thead><tr><th>Предмет</th><th>Сер. бал</th><th>К-сть оцінок</th></tr></thead>
            <tbody>
            <?php foreach ($otsinky as $o): ?>
                <tr><td><?= h($o['predmet']) ?></td>
                    <td><strong><?= $o['sered'] ?></strong></td>
                    <td><?= $o['kil'] ?></td></tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <div class="tab-pane" id="spos">
        <?php foreach ($sposterezhennia as $s): ?>
            <div class="border-start border-3 border-info ps-3 mb-3">
                <small class="text-muted"><?= formatDate($s['data']) ?>
                    | <?= h($s['kategoria']) ?>
                    <?php if ($s['konfidentsiine']): ?>
                        | <span class="text-danger">Конфіденційно</span>
                    <?php endif; ?>
                </small>
                <p class="mb-0"><?= h($s['text']) ?></p>
            </div>
        <?php endforeach; ?>
    </div>
</div>

<?php include '../../includes/footer.php'; ?>