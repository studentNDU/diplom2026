<?php
require_once '../../config.php';
require_once '../../includes/db.php';
require_once '../../includes/auth.php';
require_once '../../includes/functions.php';

vymahaty_rol(['administrator', 'klasnyi_kerivnyk']);

$pdo = getPdo();
$errors = [];

// Визначаємо клас поточного користувача
if (chy_rol('klasnyi_kerivnyk')) {
    $stmt = $pdo->prepare("SELECT id_klasu FROM klas WHERE id_klasnoho_kerivnyka = ?");
    $stmt->execute([$_SESSION['id_uchytelia']]);
    $id_klasu = (int)$stmt->fetchColumn();
} else {
    $id_klasu = (int)($_POST['id_klasu'] ?? 1);
}

$typy = $pdo->query("SELECT id_typu, nazva FROM tip_zakhodu ORDER BY nazva")->fetchAll();
$uchni = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nazva = trim($_POST['nazva'] ?? '');
    $opys = trim($_POST['opys'] ?? '');
    $data = $_POST['data'] ?? '';
    $chas = $_POST['chas'] ?? null;
    $mistse = trim($_POST['mistse'] ?? '');
    $id_typu = (int)($_POST['id_typu'] ?? 0);
    $uchasnyky = $_POST['uchasnyky'] ?? [];
    $roli = $_POST['rol'] ?? [];

    if (empty($nazva)) $errors[] = 'Назва заходу обов\'язкова';
    if (empty($data)) $errors[] = 'Дата обов\'язкова';
    if ($id_typu <= 0) $errors[] = 'Оберіть тип заходу';

    if (empty($errors)) {
        $pdo->beginTransaction();
        try {
            // Вставка заходу
            $stmt = $pdo->prepare("
                INSERT INTO zakhid (nazva, opys, data, chas, mistse, id_typu, id_klasu, id_organizatora)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([$nazva, $opys, $data, $chas, $mistse, $id_typu, $id_klasu, $_SESSION['id_uchytelia']]);
            $id_zakhodu = $pdo->lastInsertId();

            // Участь учнів
            foreach ($uchasnyky as $id_uchnia) {
                $rol = $roli[$id_uchnia] ?? 'учасник';
                $stmt2 = $pdo->prepare("INSERT INTO uchast_u_zakhodi (id_zakhodu, id_uchnia, rol) VALUES (?, ?, ?)");
                $stmt2->execute([$id_zakhodu, $id_uchnia, $rol]);
            }

            $pdo->commit();
            flash_set('success', 'Захід створено успішно');
            redirect('list.php');
        } catch (Exception $e) {
            $pdo->rollback();
            $errors[] = 'Помилка: ' . $e->getMessage();
        }
    }
}

// Список учнів класу для чекбоксів
$stmt = $pdo->prepare("SELECT id_uchnia, prizvyshche, im_ya FROM uchen WHERE id_klasu = ? AND aktyvnyi = TRUE ORDER BY prizvyshche");
$stmt->execute([$id_klasu]);
$uchni = $stmt->fetchAll();

$pageTitle = 'Створити захід';
include '../../includes/header.php';
?>

<h1>Створити новий захід</h1>

<?php if (!empty($errors)): ?>
    <div class="alert alert-danger">
        <?php foreach ($errors as $e): ?>
            <div><?= h($e) ?></div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<form method="POST" class="row g-3">
    <div class="col-md-6">
        <label class="form-label">Назва *</label>
        <input type="text" name="nazva" class="form-control" value="<?= h($_POST['nazva'] ?? '') ?>" required>
    </div>
    <div class="col-md-3">
        <label class="form-label">Дата *</label>
        <input type="date" name="data" class="form-control" value="<?= h($_POST['data'] ?? date('Y-m-d')) ?>" required>
    </div>
    <div class="col-md-3">
        <label class="form-label">Час</label>
        <input type="time" name="chas" class="form-control" value="<?= h($_POST['chas'] ?? '') ?>">
    </div>
    <div class="col-md-6">
        <label class="form-label">Місце проведення</label>
        <input type="text" name="mistse" class="form-control" value="<?= h($_POST['mistse'] ?? '') ?>">
    </div>
    <div class="col-md-6">
        <label class="form-label">Тип заходу *</label>
        <select name="id_typu" class="form-select" required>
            <option value="">— оберіть —</option>
            <?php foreach ($typy as $t): ?>
                <option value="<?= $t['id_typu'] ?>" <?= ($_POST['id_typu'] ?? '') == $t['id_typu'] ? 'selected' : '' ?>>
                    <?= h($t['nazva']) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="col-12">
        <label class="form-label">Опис</label>
        <textarea name="opys" class="form-control" rows="3"><?= h($_POST['opys'] ?? '') ?></textarea>
    </div>

    <div class="col-12">
        <label class="form-label">Учні-учасники</label>
        <div class="border p-3" style="max-height: 200px; overflow-y: auto;">
            <?php foreach ($uchni as $u): ?>
                <div class="form-check mb-2">
                    <input class="form-check-input" type="checkbox" name="uchasnyky[]" value="<?= $u['id_uchnia'] ?>"
                        id="uch_<?= $u['id_uchnia'] ?>" <?= (isset($_POST['uchasnyky']) && in_array($u['id_uchnia'], $_POST['uchasnyky'])) ? 'checked' : '' ?>>
                    <label class="form-check-label" for="uch_<?= $u['id_uchnia'] ?>">
                        <?= h($u['prizvyshche'] . ' ' . $u['im_ya']) ?>
                    </label>
                    <select name="rol[<?= $u['id_uchnia'] ?>]" class="form-select form-select-sm d-inline-block w-auto ms-2">
                        <option value="учасник">учасник</option>
                        <option value="ведучий">ведучий</option>
                        <option value="доповідач">доповідач</option>
                        <option value="організатор">організатор</option>
                    </select>
                </div>
            <?php endforeach; ?>
        </div>
        <small class="text-muted">Виберіть учнів, які беруть участь у заході, та їхні ролі.</small>
    </div>

    <div class="col-12">
        <button type="submit" class="btn btn-primary">Зберегти</button>
        <a href="list.php" class="btn btn-secondary">Скасувати</a>
    </div>
</form>

<?php include '../../includes/footer.php'; ?>