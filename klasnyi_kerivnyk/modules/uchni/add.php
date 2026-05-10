<?php
require_once '../../config.php';
require_once '../../includes/db.php';
require_once '../../includes/auth.php';
require_once '../../includes/functions.php';
vymahaty_rol(['administrator', 'klasnyi_kerivnyk']);

$pdo = getPdo();
$errors = []; // FIXED: was '$errors =;'
$data = [
    'prizvyshche' => '', 'im_ya' => '', 'po_batkovi' => '',
    'data_narodzhennia' => '', 'stat' => 'Ч',
    'adresa' => '', 'telefon' => '', 'email' => '',
    'id_klasu' => '', 'id_sots_statusu' => '',
    'forma_navchannia' => 'денна'
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') { // FIXED: use $_SERVER['REQUEST_METHOD']
    foreach ($data as $key => $_) {
        $data[$key] = trim($_POST[$key] ?? '');
    }

    // Валідація
    if (empty($data['prizvyshche']) || mb_strlen($data['prizvyshche']) > 50) {
        $errors[] = "Прізвище: 1-50 символів, обов'язково";
    }
    if (empty($data['im_ya']) || mb_strlen($data['im_ya']) > 50) {
        $errors[] = "Ім'я: 1-50 символів, обов'язково";
    }
    if (!isValidDate($data['data_narodzhennia'])) {
        $errors[] = "Невірний формат дати народження";
    }
    if (!in_array($data['stat'], ['Ч', 'Ж'])) {
        $errors[] = "Стать має бути 'Ч' або 'Ж'";
    }
    if (!empty($data['email']) && !filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Невірний формат email";
    }
    if (empty($data['id_klasu'])) {
        $errors[] = "Клас обов'язковий";
    }

    if (empty($errors)) {
        $stmt = $pdo->prepare("
        INSERT INTO uchen
        (prizvyshche, im_ya, po_batkovi, data_narodzhennia, stat,
        adresa, telefon, email, id_klasu, id_sots_statusu,
        forma_navchannia, data_prybuttia)
        VALUES (?,?,?,?,?,?,?,?,?,?,?, CURDATE())");
        try {
            $stmt->execute([
                $data['prizvyshche'],
                $data['im_ya'],
                $data['po_batkovi'] ?: null,
                $data['data_narodzhennia'],
                $data['stat'],
                $data['adresa'] ?: null,
                $data['telefon'] ?: null,
                $data['email'] ?: null,
                (int)$data['id_klasu'],
                $data['id_sots_statusu'] ? (int)$data['id_sots_statusu'] : null,
                $data['forma_navchannia']
            ]);
            flash_set('success', "Учня додано успішно");
            redirect('list.php');
        } catch (PDOException $e) {
            $errors[] = 'Помилка збереження: ' . $e->getMessage();
        }
    }
}

// Завантаження довідників
$klasy = $pdo->query("SELECT id_klasu, nazva_klasu FROM klas WHERE aktyvnyi = TRUE")->fetchAll();
$statusy = $pdo->query("SELECT id_statusu, nazva FROM sotsialnyi_status")->fetchAll();

$pageTitle = 'Додати учня';
include '../../includes/header.php';
?>

<h1>Додати нового учня</h1>

<?php if (!empty($errors)): ?>
<div class="alert alert-danger">
    <ul class="mb-0">
        <?php foreach ($errors as $e): ?>
            <li><?= h($e) ?></li>
        <?php endforeach; ?>
    </ul>
</div>
<?php endif; ?>

<form method="POST" class="row g-3">
    <div class="col-md-4">
        <label class="form-label">Прізвище *</label>
        <input type="text" name="prizvyshche" class="form-control" value="<?= h($data['prizvyshche']) ?>" maxlength="50" required>
    </div>
    <div class="col-md-4">
        <label class="form-label">Ім'я *</label>
        <input type="text" name="im_ya" class="form-control" value="<?= h($data['im_ya']) ?>" maxlength="50" required>
    </div>
    <div class="col-md-4">
        <label class="form-label">По батькові</label>
        <input type="text" name="po_batkovi" class="form-control" value="<?= h($data['po_batkovi']) ?>" maxlength="50">
    </div>
    <div class="col-md-3">
        <label class="form-label">Дата народження *</label>
        <input type="date" name="data_narodzhennia" class="form-control" value="<?= h($data['data_narodzhennia']) ?>" required>
    </div>
    <div class="col-md-2">
        <label class="form-label">Стать *</label>
        <select name="stat" class="form-select" required>
            <option value="Ч" <?= $data['stat'] === 'Ч' ? 'selected' : '' ?>>Ч</option>
            <option value="Ж" <?= $data['stat'] === 'Ж' ? 'selected' : '' ?>>Ж</option>
        </select>
    </div>
    <div class="col-md-3">
        <label class="form-label">Клас *</label>
        <select name="id_klasu" class="form-select" required>
            <option value="">— оберіть —</option>
            <?php foreach ($klasy as $k): ?>
                <option value="<?= $k['id_klasu'] ?>" <?= $data['id_klasu'] == $k['id_klasu'] ? 'selected' : '' ?>>
                    <?= h($k['nazva_klasu']) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="col-md-4">
        <label class="form-label">Соціальний статус</label>
        <select name="id_sots_statusu" class="form-select">
            <option value="">— оберіть —</option>
            <?php foreach ($statusy as $s): ?>
                <option value="<?= $s['id_statusu'] ?>" <?= $data['id_sots_statusu'] == $s['id_statusu'] ? 'selected' : '' ?>>
                    <?= h($s['nazva']) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="col-12">
        <label class="form-label">Адреса</label>
        <input type="text" name="adresa" class="form-control" value="<?= h($data['adresa']) ?>" maxlength="255">
    </div>
    <div class="col-md-6">
        <label class="form-label">Телефон</label>
        <input type="tel" name="telefon" class="form-control" value="<?= h($data['telefon']) ?>" maxlength="15">
    </div>
    <div class="col-md-6">
        <label class="form-label">Email</label>
        <input type="email" name="email" class="form-control" value="<?= h($data['email']) ?>" maxlength="100">
    </div>
    <div class="col-12">
        <button type="submit" class="btn btn-primary">Зберегти</button>
        <a href="list.php" class="btn btn-secondary">Скасувати</a>
    </div>
</form>

<?php include '../../includes/footer.php'; ?>