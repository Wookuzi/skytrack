<?php
// Podnavigacija administratorskega dela. Stran nastavi $adminTab.
$adminTab = $adminTab ?? '';
$tabs = [
    'dashboard' => ['admin/index.php', 'Pregled', 'shield'],
    'products'  => ['admin/izdelki.php', 'Izdelki', 'box'],
    'orders'    => ['admin/narocila.php', 'Naročila', 'list'],
    'users'     => ['admin/uporabniki.php', 'Uporabniki', 'users'],
];
?>
<nav class="admin-tabs" aria-label="Administracija">
    <?php foreach ($tabs as $key => [$href, $label, $ic]): ?>
        <a href="<?= e(url($href)) ?>" class="<?= $key === $adminTab ? 'active' : '' ?>"><?= icon($ic) ?> <?= e($label) ?></a>
    <?php endforeach; ?>
</nav>
