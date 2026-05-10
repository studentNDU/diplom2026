<?php
require_once '../../config.php';
require_once '../../includes/db.php';
require_once '../../includes/auth.php';
require_once '../../includes/functions.php';

vymahaty_rol(['administrator']);

$id = (int)($_GET['id'] ?? 0);
if ($id <= 0) redirect('list.php');

$pdo = getPdo();
$errors = [];

$stmt = $pdo->prepare("SELECT * FROM uchitel WHERE id_uchytelia = ?");
$stmt->execute([$id]);
$teacher = $stmt->fetch();
if (!$teacher) redirect('list.php');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $prizvyshche = trim($_POST['prizvyshche'] ?? '');
    $im_ya = trim($_POST['im_ya'] ?? '');
    $po_batkovi = trim($_POST['po_batkovi'] ?? '');
    $telefon = trim($_POST['telefon'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $aktyvnyi = isset($_POST['aktyvnyi']) ? 1 : 0;

    if (empty($prizvyshche) || mb_strlen($prizvyshche) > 50) {
        $errors[] = "Прізвище має містити від 1 до 50 символів.";
    }
    if (empty($im_ya) || mb_strlen($im_ya) > 50) {
        $errors[] = "Ім'я має містити від 1 до 50 символів.";
    }
    if (!empty($email) && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Невірний формат email.";
    }

    if (empty($errors)) {
        $stmt = $pdo->prepare("
            UPDATE uchitel SET prizvyshche=?, im_ya=?, po_batkovi=?, telefon=?, email=?, aktyvnyi=?
            WHERE id_uchytelia = ?
        ");
        $stmt->execute([
            $prizvyshche, $im_ya,
            $po_batkovi ?: null,
            $telefon ?: null,
            $email ?: null,
            $aktyvnyi, $id
        ]);
        flash_set('success', 'Зміни збережено');
        redirect('list.php');
    }
}

$pageTitle = 'Редагувати вчителя';
include '../../includes/header.php';
?>

<h1>Редагування: <?= h(PIB($teacher['prizvyshche'], $teacher['im_ya'], $teacher['po_batkovi'])) ?></h1>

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
        <input type="text" name="prizvyshche" class="form-control" value="<?= h($teacher['prizvyshche']) ?>" maxlength="50" required>
    </div>
    <div class="col-md-4">
        <label class="form-label">Ім'я *</label>
        <input type="text" name="im_ya" class="form-control" value="<?= h($teacher['im_ya']) ?>" maxlength="50" required>
    </div>
    <div class="col-md-4">
        <label class="form-label">По батькові</label>
        <input type="text" name="po_batkovi" class="form-control" value="<?= h($teacher['po_batkovi']) ?>" maxlength="50">
    </div>
    <div class="col-md-6">
        <label class="form-label">Телефон</label>
        <input type="tel" name="telefon" class="form-control" value="<?= h($teacher['telefon']) ?>" maxlength="15">
    </div>
    <div class="col-md-6">
        <label class="form-label">Email</label>
        <input type="email" name="email" class="form-control" value="<?= h($teacher['email']) ?>" maxlength="100">
    </div>
    <div class="col-md-12">
        <div class="form-check">
            <input type="checkbox" name="aktyvnyi" class="form-check-input" id="aktyvnyi" value="1" <?= $teacher['aktyvnyi'] ? 'checked' : '' ?>>
            <label class="form-check-label" for="aktyvnyi">Активний</label>
        </div>
    </div>
    <div class="col-12">
        <button type="submit" class="btn btn-primary">Зберегти</button>
        <a href="list.php" class="btn btn-secondary">Скасувати</a>
    </div>
</form>

<?php include '../../includes/footer.php'; ?>