<?php
require_once '../../config.php';
require_once '../../includes/db.php';
require_once '../../includes/auth.php';
require_once '../../includes/functions.php';

vymahaty_rol(['administrator']);

$pdo = getPdo();
$errors = [];
$data = [
    'prizvyshche' => '', 'im_ya' => '', 'po_batkovi' => '',
    'telefon' => '', 'email' => ''
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($data as $key => $_) {
        $data[$key] = trim($_POST[$key] ?? '');
    }

    if (empty($data['prizvyshche']) || mb_strlen($data['prizvyshche']) > 50) {
        $errors[] = "Прізвище має містити від 1 до 50 символів.";
    }
    if (empty($data['im_ya']) || mb_strlen($data['im_ya']) > 50) {
        $errors[] = "Ім'я має містити від 1 до 50 символів.";
    }
    if (!empty($data['email']) && !filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Невірний формат email.";
    }

    if (empty($errors)) {
        $stmt = $pdo->prepare("
            INSERT INTO uchitel (prizvyshche, im_ya, po_batkovi, telefon, email, aktyvnyi)
            VALUES (?, ?, ?, ?, ?, TRUE)
        ");
        try {
            $stmt->execute([
                $data['prizvyshche'], $data['im_ya'],
                $data['po_batkovi'] ?: null,
                $data['telefon'] ?: null,
                $data['email'] ?: null
            ]);
            flash_set('success', "Вчителя додано успішно");
            redirect('list.php');
        } catch (PDOException $e) {
            $errors[] = 'Помилка збереження: ' . $e->getMessage();
        }
    }
}

$pageTitle = 'Додати вчителя';
include '../../includes/header.php';
?>

<h1>Додати нового вчителя</h1>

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