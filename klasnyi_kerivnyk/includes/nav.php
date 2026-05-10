<?php
$rol = $_SESSION['rol'] ?? '';
$rol_label = match($rol) {
    'administrator' => 'Адміністратор',
    'klasnyi_kerivnyk' => 'Класний керівник',
    'uchytel' => 'Учитель',
    'administratsia' => 'Адміністрація',
    'perehliad' => 'Перегляд',
    default => 'Гість'
};
?>
<nav class="navbar navbar-expand-lg navbar-dark bg-primary">
  <div class="container">
    <a class="navbar-brand" href="<?= SITE_URL ?>/">
        Класний керівник
    </a>
    <button class="navbar-toggler" type="button"
            data-bs-toggle="collapse" data-bs-target="#nav">
        <span class="navbar-toggler-icon"></span>
    </button>
    <div class="collapse navbar-collapse" id="nav">
      <ul class="navbar-nav me-auto">
        <li class="nav-item">
            <a class="nav-link" href="<?= SITE_URL ?>/">Головна</a>
        </li>
        <?php if (chy_v_rolyakh(['administrator','klasnyi_kerivnyk'])): ?>
        <li class="nav-item">
            <a class="nav-link" href="<?= SITE_URL ?>/modules/uchni/list.php">Учні</a>
        </li>
        <?php endif; ?>
        <?php if (chy_rol('administrator')): ?>
        <li class="nav-item">
            <a class="nav-link" href="<?= SITE_URL ?>/modules/vchyteli/list.php">Вчителі</a>
        </li>
        <?php endif; ?>
        <?php if (chy_v_rolyakh(['administrator','klasnyi_kerivnyk','uchytel'])): ?>
        <li class="nav-item">
            <a class="nav-link" href="<?= SITE_URL ?>/modules/otsinky/zhurnal.php">
                Журнал оцінок</a>
        </li>
        <?php endif; ?>
        <?php if (chy_v_rolyakh(['administrator','klasnyi_kerivnyk'])): ?>
        <li class="nav-item">
            <a class="nav-link" href="<?= SITE_URL ?>/modules/zakhody/list.php">Заходи</a>
        </li>
        <?php endif; ?>
        <li class="nav-item">
            <a class="nav-link" href="<?= SITE_URL ?>/modules/zvity/po_klasu.php">Звіти</a>
        </li>
      </ul>
      <span class="navbar-text text-light me-3">
        <?= h($rol_label) ?>: <?= h($_SESSION['login'] ?? '') ?>
      </span>
      <a class="btn btn-outline-light btn-sm"
         href="<?= SITE_URL ?>/logout.php">Вихід</a>
    </div>
  </div>
</nav>