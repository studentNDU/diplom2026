<?php
require_once '../../config.php';
require_once '../../includes/db.php';
require_once '../../includes/auth.php';
require_once '../../includes/functions.php';
vymahaty_avtoryzatsiyu();

$id = (int)($_GET['id'] ?? 0);
$pdo = getPdo();

$stmt = $pdo->prepare("SELECT u.*, k.nazva_klasu FROM uchen u
                       INNER JOIN klas k ON u.id_klasu = k.id_klasu
                       WHERE u.id_uchnia = ?");
$stmt->execute([$id]);
$u = $stmt->fetch();
if (!$u) redirect(SITE_URL . '/modules/uchni/list.php');

// Динаміка середнього балу за місяцями
$stmt = $pdo->prepare("
    SELECT DATE_FORMAT(data, '%Y-%m') AS misyats,
           ROUND(AVG(bal), 2) AS sered
    FROM otsinka WHERE id_uchnia = ?
    GROUP BY misyats ORDER BY misyats");
$stmt->execute([$id]);
$dynamika = $stmt->fetchAll();

// Розподіл оцінок по предметах
$stmt = $pdo->prepare("
    SELECT p.nazva, ROUND(AVG(o.bal), 2) AS sered
    FROM otsinka o INNER JOIN predmet p ON o.id_predmeta = p.id_predmeta
    WHERE o.id_uchnia = ? GROUP BY p.id_predmeta ORDER BY p.nazva");
$stmt->execute([$id]);
$predmety_dani = $stmt->fetchAll();

// Причини відсутності
$stmt = $pdo->prepare("
    SELECT pv.nazva, COUNT(*) AS kil FROM vidviduvanist v
    LEFT JOIN prychyna_vidsutnosti pv ON v.id_prychyny = pv.id_prychyny
    WHERE v.id_uchnia = ? AND v.prysutniy = FALSE
    GROUP BY pv.id_prychyny");
$stmt->execute([$id]);
$prychyny = $stmt->fetchAll();

$pageTitle = 'Звіт по учню';
include '../../includes/header.php';
?>

<h1>Звіт по учню: <?= h(PIB($u['prizvyshche'], $u['im_ya'], $u['po_batkovi'])) ?></h1>
<p class="text-muted">Клас <?= h($u['nazva_klasu']) ?></p>

<div class="row">
    <div class="col-md-6">
        <h4>Динаміка середнього балу</h4>
        <canvas id="dynamika"></canvas>
    </div>
    <div class="col-md-6">
        <h4>Середній бал по предметах</h4>
        <canvas id="predmety"></canvas>
    </div>
</div>
<div class="row mt-4">
    <div class="col-md-6">
        <h4>Причини відсутності</h4>
        <canvas id="prychyny" style="max-height: 300px"></canvas>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
new Chart(document.getElementById('dynamika'), {
    type: 'line',
    data: {
        labels: <?= json_encode(array_column($dynamika, 'misyats')) ?>,
        datasets: [{
            label: 'Середній бал',
            data: <?= json_encode(array_column($dynamika, 'sered')) ?>,
            borderColor: 'rgb(54, 162, 235)',
            tension: 0.2
        }]
    },
    options: { scales: { y: { min: 1, max: 12 } } }
});

new Chart(document.getElementById('predmety'), {
    type: 'bar',
    data: {
        labels: <?= json_encode(array_column($predmety_dani, 'nazva')) ?>,
        datasets: [{
            label: 'Середній бал',
            data: <?= json_encode(array_column($predmety_dani, 'sered')) ?>,
            backgroundColor: 'rgba(75, 192, 192, 0.6)'
        }]
    },
    options: { scales: { y: { min: 1, max: 12 } } }
});

new Chart(document.getElementById('prychyny'), {
    type: 'pie',
    data: {
        labels: <?= json_encode(array_column($prychyny, 'nazva')) ?>,
        datasets: [{
            data: <?= json_encode(array_column($prychyny, 'kil')) ?>
        }]
    }
});
</script>

<?php include '../../includes/footer.php'; ?>