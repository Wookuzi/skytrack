<?php
// Podnavigacija administratorskega dela. Stran nastavi $adminTab.
$adminTab = $adminTab ?? '';
$tabs = [
    'dashboard' => ['admin/index.php', 'Pregled'],
    'products'  => ['admin/izdelki.php', 'Izdelki'],
    'orders'    => ['admin/narocila.php', 'Naročila'],
    'users'     => ['admin/uporabniki.php', 'Uporabniki'],
];
?>
<nav class="admin-tabs" aria-label="Administracija">
    <?php foreach ($tabs as $key => [$href, $label]): ?>
        <a href="<?= e(url($href)) ?>"<?= $key === $adminTab ? ' class="active" aria-current="page"' : '' ?>><?= e($label) ?></a>
    <?php endforeach; ?>
</nav>
