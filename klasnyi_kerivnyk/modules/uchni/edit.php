<?php
require_once '../../config.php';
require_once '../../includes/db.php';
require_once '../../includes/auth.php';
require_once '../../includes/functions.php';
vymahaty_rol(['administrator', 'klasnyi_kerivnyk']);

$id = (int)($_GET['id'] ?? 0);
if ($id <= 0) redirect('list.php');

$pdo = getPdo();
$errors = [];

// Завантаження поточних даних
$stmt = $pdo->prepare("SELECT * FROM uchen WHERE id_uchnia = ?");
$stmt->execute([$id]);
$data = $stmt->fetch();
if (!$data) redirect('list.php');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Деактивація — спеціальна дія
    if (isset($_POST['deaktyvuvaty'])) {
        $pdo->prepare("UPDATE uchen SET aktyvnyi = FALSE,
                      data_vybuttia = CURDATE() WHERE id_uchnia = ?")
            ->execute([$id]);
        flash_set('warning', 'Учня деактивовано');
        redirect('list.php');
    }
    
    // Звичайне оновлення
    $fields = ['prizvyshche','im_ya','po_batkovi','data_narodzhennia',
               'stat','adresa','telefon','email','forma_navchannia'];
    foreach ($fields as $f) {
        $data[$f] = trim($_POST[$f] ?? '');
    }
    $data['id_klasu'] = (int)($_POST['id_klasu'] ?? 0);
    $data['id_sots_statusu'] = $_POST['id_sots_statusu']
        ? (int)$_POST['id_sots_statusu'] : null;
    
    // Валідація
    if (empty($data['prizvyshche']) || empty($data['im_ya'])) {
        $errors[] = "Прізвище та ім'я обов'язкові";   // виправлено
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
    if ($data['id_klasu'] <= 0) {
        $errors[] = "Клас обов'язковий";
    }
    
    if (empty($errors)) {
        $stmt = $pdo->prepare("
            UPDATE uchen SET prizvyshche=?, im_ya=?, po_batkovi=?,
                data_narodzhennia=?, stat=?, adresa=?, telefon=?,
                email=?, id_klasu=?, id_sots_statusu=?,
                forma_navchannia=?
            WHERE id_uchnia = ?");
        $stmt->execute([
            $data['prizvyshche'], $data['im_ya'],
            $data['po_batkovi'] ?: null,
            $data['data_narodzhennia'], $data['stat'],
            $data['adresa'] ?: null, $data['telefon'] ?: null,
            $data['email'] ?: null,
            $data['id_klasu'], $data['id_sots_statusu'],
            $data['forma_navchannia'], $id
        ]);
        flash_set('success', 'Зміни збережено');
        redirect('view.php?id=' . $id);
    }
}

// Завантаження довідників
$klasy = $pdo->query("SELECT id_klasu, nazva_klasu FROM klas WHERE aktyvnyi = TRUE")->fetchAll();
$statusy = $pdo->query("SELECT id_statusu, nazva FROM sotsialnyi_status")->fetchAll();

$pageTitle = 'Редагувати учня';
include '../../includes/header.php';
?>

<h1>Редагування: <?= h(PIB($data['prizvyshche'], $data['im_ya'], $data['po_batkovi'] ?? '')) ?></h1>

<?php if ($errors): ?>
    <div class="alert alert-danger">
        <?php foreach ($errors as $e): ?>
            <div><?= h($e) ?></div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<form method="POST" class="row g-3">
    <div class="col-md-4">
        <label class="form-label">Прізвище *</label>
        <input type="text" name="prizvyshche" class="form-control" 
               value="<?= h($data['prizvyshche']) ?>" maxlength="50" required>
    </div>
    <div class="col-md-4">
        <label class="form-label">Ім'я *</label>
        <input type="text" name="im_ya" class="form-control" 
               value="<?= h($data['im_ya']) ?>" maxlength="50" required>
    </div>
    <div class="col-md-4">
        <label class="form-label">По батькові</label>
        <input type="text" name="po_batkovi" class="form-control" 
               value="<?= h($data['po_batkovi'] ?? '') ?>" maxlength="50">
    </div>
    <div class="col-md-3">
        <label class="form-label">Дата народження *</label>
        <input type="date" name="data_narodzhennia" class="form-control" 
               value="<?= h($data['data_narodzhennia']) ?>" required>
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
                <option value="<?= $k['id_klasu'] ?>" 
                    <?= ($data['id_klasu'] == $k['id_klasu']) ? 'selected' : '' ?>>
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
                <option value="<?= $s['id_statusu'] ?>" 
                    <?= ($data['id_sots_statusu'] == $s['id_statusu']) ? 'selected' : '' ?>>
                    <?= h($s['nazva']) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="col-12">
        <label class="form-label">Адреса</label>
        <input type="text" name="adresa" class="form-control" 
               value="<?= h($data['adresa'] ?? '') ?>" maxlength="255">
    </div>
    <div class="col-md-6">
        <label class="form-label">Телефон</label>
        <input type="tel" name="telefon" class="form-control" 
               value="<?= h($data['telefon'] ?? '') ?>" maxlength="15">
    </div>
    <div class="col-md-6">
        <label class="form-label">Email</label>
        <input type="email" name="email" class="form-control" 
               value="<?= h($data['email'] ?? '') ?>" maxlength="100">
    </div>
    <div class="col-12">
        <label class="form-label">Форма навчання</label>
        <select name="forma_navchannia" class="form-select">
            <option value="денна" <?= ($data['forma_navchannia'] ?? 'денна') === 'денна' ? 'selected' : '' ?>>Денна</option>
            <option value="заочна" <?= ($data['forma_navchannia'] ?? '') === 'заочна' ? 'selected' : '' ?>>Заочна</option>
        </select>
    </div>
    <div class="col-12 mt-4">
        <button type="submit" class="btn btn-primary">Зберегти</button>
        <a href="view.php?id=<?= $id ?>" class="btn btn-secondary">Скасувати</a>
        <button type="submit" name="deaktyvuvaty" value="1"
                class="btn btn-outline-danger float-end"
                onclick="return confirm('Деактивувати учня?')">
            Деактивувати
        </button>
    </div>
</form>

<?php include '../../includes/footer.php'; ?>