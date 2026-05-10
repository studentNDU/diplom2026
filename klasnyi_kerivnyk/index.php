<?php
require_once 'config.php';
require_once 'includes/db.php';
require_once 'includes/auth.php';
require_once 'includes/functions.php';
vymahaty_avtoryzatsiyu();

$pageTitle = 'Головна';
$pdo = getPdo();

$klas = null;
$ostanni_otsinky = [];
$nayblyzhchi_zakhody = [];

// Якщо класний керівник – показуємо його клас
if (chy_rol('klasnyi_kerivnyk')) {
    $stmt = $pdo->prepare("
        SELECT k.id_klasu, k.nazva_klasu, k.navchalnyi_rik,
               (SELECT COUNT(*) FROM uchen WHERE id_klasu = k.id_klasu AND aktyvnyi = TRUE) AS kilkist_uchniv,
               (SELECT ROUND(AVG(o.bal), 2) FROM otsinka o
                INNER JOIN uchen u ON o.id_uchnia = u.id_uchnia
                WHERE u.id_klasu = k.id_klasu AND u.aktyvnyi = TRUE) AS seredniy_bal,
               (SELECT ROUND(100 * SUM(CASE WHEN v.prysutniy = TRUE THEN 1 ELSE 0 END) / NULLIF(COUNT(*), 0), 1)
                FROM vidviduvanist v
                INNER JOIN uchen u2 ON v.id_uchnia = u2.id_uchnia
                WHERE u2.id_klasu = k.id_klasu AND v.data >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)) AS vidsotok_vidvid
        FROM klas k
        WHERE k.id_klasnoho_kerivnyka = ?");
    $stmt->execute([$_SESSION['id_uchytelia']]);
    $klas = $stmt->fetch();

    if ($klas) {
        $stmt = $pdo->prepare("
            SELECT u.prizvyshche, u.im_ya, p.nazva AS predmet, o.bal, o.data
            FROM otsinka o
            INNER JOIN uchen u ON o.id_uchnia = u.id_uchnia
            INNER JOIN predmet p ON o.id_predmeta = p.id_predmeta
            WHERE u.id_klasu = ? ORDER BY o.data DESC, o.id_otsinky DESC LIMIT 5");
        $stmt->execute([$klas['id_klasu']]);
        $ostanni_otsinky = $stmt->fetchAll();

        $stmt = $pdo->prepare("SELECT nazva, data, mistse FROM zakhid WHERE id_klasu = ? AND data >= CURDATE() ORDER BY data ASC LIMIT 5");
        $stmt->execute([$klas['id_klasu']]);
        $nayblyzhchi_zakhody = $stmt->fetchAll();
    }
}

// Якщо адміністратор – збираємо загальношкільну статистику
$zagalna_stat = [];
$ostanni_dii = [];
if (chy_rol('administrator')) {
    $zagalna_stat['kilkist_uchniv'] = $pdo->query("SELECT COUNT(*) FROM uchen WHERE aktyvnyi = TRUE")->fetchColumn();
    $zagalna_stat['kilkist_klasiv'] = $pdo->query("SELECT COUNT(*) FROM klas WHERE aktyvnyi = TRUE")->fetchColumn();
    $zagalna_stat['kilkist_vchyteliv'] = $pdo->query("SELECT COUNT(*) FROM uchitel WHERE aktyvnyi = TRUE")->fetchColumn();
    $zagalna_stat['seredniy_bal_shkoly'] = $pdo->query("SELECT ROUND(AVG(bal), 2) FROM otsinka")->fetchColumn() ?: '—';
    
    // Безпечне отримання останніх дій (без помилки, якщо немає колонки data)
    try {
        // Перевіряємо, яка колонка дати існує
        $stmt = $pdo->query("SHOW COLUMNS FROM log_zmin");
        $columns = $stmt->fetchAll(PDO::FETCH_COLUMN);
        $dateCol = 'data';
        if (!in_array('data', $columns)) {
            if (in_array('created_at', $columns)) $dateCol = 'created_at';
            elseif (in_array('data_zminy', $columns)) $dateCol = 'data_zminy';
            elseif (in_array('timestamp', $columns)) $dateCol = 'timestamp';
            elseif (in_array('chas', $columns)) $dateCol = 'chas';
            else $dateCol = null; // немає колонки дати – не виводимо лог
        }
        
        if ($dateCol) {
            $stmt = $pdo->prepare("
                SELECT opys, koristuvach, $dateCol AS diary_date
                FROM log_zmin 
                ORDER BY $dateCol DESC LIMIT 5
            ");
            $stmt->execute();
            $ostanni_dii = $stmt->fetchAll();
        }
    } catch (PDOException $e) {
        // Таблиці log_zmin може не існувати – ігноруємо
        $ostanni_dii = [];
    }
}

include 'includes/header.php';
?>

<h1 class="mb-4">Вітаємо, <?= h($_SESSION['login']) ?>!</h1>

<?php if (chy_rol('klasnyi_kerivnyk') && $klas): ?>
    <!-- Блок класного керівника -->
    <div class="row g-3 mb-4">
        <div class="col-md-3">
            <div class="card text-bg-primary h-100">
                <div class="card-body text-center">
                    <h6 class="card-title text-uppercase">Клас</h6>
                    <p class="display-6 mb-0"><?= h($klas['nazva_klasu']) ?></p>
                    <small><?= h($klas['navchalnyi_rik']) ?></small>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card text-bg-success h-100">
                <div class="card-body text-center">
                    <h6 class="card-title text-uppercase">Учнів</h6>
                    <p class="display-6 mb-0"><?= $klas['kilkist_uchniv'] ?></p>
                    <small>активних</small>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card text-bg-info h-100">
                <div class="card-body text-center">
                    <h6 class="card-title text-uppercase">Середній бал</h6>
                    <p class="display-6 mb-0"><?= $klas['seredniy_bal'] ?? '—' ?></p>
                    <small>з 12-бальної шкали</small>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card text-bg-warning h-100">
                <div class="card-body text-center">
                    <h6 class="card-title text-uppercase">Відвідуваність</h6>
                    <p class="display-6 mb-0"><?= $klas['vidsotok_vidvid'] ?? '—' ?>%</p>
                    <small>за 30 днів</small>
                </div>
            </div>
        </div>
    </div>
    <div class="row">
        <div class="col-md-6">
            <h4>Останні оцінки</h4>
            <table class="table table-sm">
                <thead><tr><th>Учень</th><th>Предмет</th><th>Бал</th><th>Дата</th></tr></thead>
                <tbody>
                <?php foreach ($ostanni_otsinky as $o): ?>
                    <tr>
                        <td><?= h($o['prizvyshche'] . ' ' . $o['im_ya']) ?></td>
                        <td><?= h($o['predmet']) ?></td>
                        <td><strong><?= $o['bal'] ?></strong></td>
                        <td><?= formatDate($o['data']) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <div class="col-md-6">
            <h4>Найближчі заходи</h4>
            <ul class="list-group">
                <?php foreach ($nayblyzhchi_zakhody as $z): ?>
                    <li class="list-group-item">
                        <strong><?= formatDate($z['data']) ?></strong> — <?= h($z['nazva']) ?>
                        <?php if ($z['mistse']): ?><small class="text-muted">(<?= h($z['mistse']) ?>)</small><?php endif; ?>
                    </li>
                <?php endforeach; ?>
            </ul>
        </div>
    </div>

<?php elseif (chy_rol('administrator')): ?>
    <!-- Панель адміністратора -->
    <div class="row g-3 mb-4">
        <div class="col-md-3">
            <div class="card text-bg-primary h-100">
                <div class="card-body text-center">
                    <h6 class="card-title text-uppercase">Учні</h6>
                    <p class="display-6 mb-0"><?= $zagalna_stat['kilkist_uchniv'] ?></p>
                    <small>активних</small>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card text-bg-success h-100">
                <div class="card-body text-center">
                    <h6 class="card-title text-uppercase">Класи</h6>
                    <p class="display-6 mb-0"><?= $zagalna_stat['kilkist_klasiv'] ?></p>
                    <small>активних</small>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card text-bg-info h-100">
                <div class="card-body text-center">
                    <h6 class="card-title text-uppercase">Вчителі</h6>
                    <p class="display-6 mb-0"><?= $zagalna_stat['kilkist_vchyteliv'] ?></p>
                    <small>активних</small>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card text-bg-warning h-100">
                <div class="card-body text-center">
                    <h6 class="card-title text-uppercase">Сер. бал</h6>
                    <p class="display-6 mb-0"><?= $zagalna_stat['seredniy_bal_shkoly'] ?></p>
                    <small>по школі</small>
                </div>
            </div>
        </div>
    </div>
    <?php if (!empty($ostanni_dii)): ?>
    <div class="row">
        <div class="col-md-12">
            <h4>Останні дії в системі</h4>
            <table class="table table-sm">
                <thead><tr><th>Час</th><th>Користувач</th><th>Дія</th></tr></thead>
                <tbody>
                <?php foreach ($ostanni_dii as $d): ?>
                    <tr>
                        <td><?= formatDate($d['diary_date'] ?? '') ?></td>
                        <td><?= h($d['koristuvach'] ?? '') ?></td>
                        <td><?= h($d['opys'] ?? '') ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            读e
        </div>
    </div>
    <?php endif; ?>
    
<?php else: ?>
    <div class="alert alert-info">Вашій ролі не передбачено відображення статистики на головній сторінці.</div>
<?php endif; ?>

<?php include 'includes/footer.php'; ?>