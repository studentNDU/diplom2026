<?php
require_once '../../config.php';
require_once '../../includes/db.php';
require_once '../../includes/auth.php';
require_once '../../includes/functions.php';
vymahaty_rol(['administrator', 'klasnyi_kerivnyk', 'uchytel']);
 
$pdo = getPdo();
$id_predmeta = (int)($_GET['predmet'] ?? 0);
 
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id_typu = (int)($_POST['id_typu_otsinky'] ?? 1);
    $data = $_POST['data'] ?? date('Y-m-d');
    $semestr = (int)$_POST['semestr'];
    $baly = $_POST['baly'] ?? [];
    
    $pdo->beginTransaction();
    try {
        $stmt = $pdo->prepare("
            INSERT INTO otsinka (id_uchnia, id_predmeta, id_typu_otsinky,
                bal, data, id_uchytelia, semestr)
            VALUES (?, ?, ?, ?, ?, ?, ?)");
        $kil_zapysiv = 0;
        foreach ($baly as $idUchnia => $bal) {
            if (empty($bal) || $bal < 1 || $bal > 12) continue;
            $stmt->execute([
                (int)$idUchnia, $id_predmeta, $id_typu, (int)$bal,
                $data, $_SESSION['id_uchytelia'], $semestr
            ]);
            $kil_zapysiv++;
        }
        $pdo->commit();
        flash_set('success', "Збережено $kil_zapysiv оцінок");
        redirect('zhurnal.php?predmet=' . $id_predmeta
                . '&semestr=' . $semestr);
    } catch (Exception $e) {
        $pdo->rollback();
        flash_set('danger', 'Помилка: ' . $e->getMessage());
    }
}
 
// Завантаження учнів і довідників
$stmt = $pdo->prepare("
    SELECT u.id_uchnia, u.prizvyshche, u.im_ya FROM uchen u
    INNER JOIN klas k ON u.id_klasu = k.id_klasu
    WHERE k.id_klasnoho_kerivnyka = ? AND u.aktyvnyi = TRUE
    ORDER BY u.prizvyshche");
$stmt->execute([$_SESSION['id_uchytelia']]);
$uchni = $stmt->fetchAll();
 
$predmet = $pdo->prepare("SELECT nazva FROM predmet WHERE id_predmeta=?");
$predmet->execute([$id_predmeta]);
$predmet_nazva = $predmet->fetchColumn();
 
$typy = $pdo->query("SELECT id_typu, nazva FROM tip_otsinky")->fetchAll();
 
$pageTitle = 'Виставити оцінки';
include '../../includes/header.php';
?>
 
<h1>Виставити оцінки — <?= h($predmet_nazva) ?></h1>
 
<form method="POST">
    <div class="row g-3 mb-3">
        <div class="col-md-3">
            <label class="form-label">Дата</label>
            <input type="date" name="data" class="form-control"
                   value="<?= date('Y-m-d') ?>" required>
        </div>
        <div class="col-md-3">
            <label class="form-label">Тип оцінки</label>
            <select name="id_typu_otsinky" class="form-select">
                <?php foreach ($typy as $t): ?>
                    <option value="<?= $t['id_typu'] ?>">
                      <?= h($t['nazva']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-3">
            <label class="form-label">Семестр</label>
            <select name="semestr" class="form-select">
                <option value="1">I</option>
                <option value="2">II</option>
            </select>
        </div>
    </div>
    
    <table class="table">
        <thead><tr><th>Учень</th><th style="width: 100px">Бал</th></tr></thead>
        <tbody>
        <?php foreach ($uchni as $u): ?>
            <tr>
                <td><?= h($u['prizvyshche'] . ' ' . $u['im_ya']) ?></td>
                <td>
                    <input type="number" min="1" max="12"
                        name="baly[<?= $u['id_uchnia'] ?>]"
                        class="form-control form-control-sm">
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    
    <input type="hidden" name="id_predmeta" value="<?= $id_predmeta ?>">
    <button type="submit" class="btn btn-primary">Зберегти оцінки</button>
    <a href="zhurnal.php?predmet=<?= $id_predmeta ?>"
       class="btn btn-secondary">Скасувати</a>
</form>
 
<?php include '../../includes/footer.php'; ?>
