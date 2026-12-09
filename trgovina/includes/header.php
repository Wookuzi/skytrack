<?php
// Glava vsake strani. Pred vključitvijo lahko stran nastavi $pageTitle in $activeNav.
$pageTitle = $pageTitle ?? 'SkyTrack Shop';
$activeNav = $activeNav ?? '';
$extraHead = $extraHead ?? '';   // dodatni <link>/<script> samo za to stran
$bodyClass = $bodyClass ?? '';
$mainClass = $mainClass ?? 'container page';
$user = current_user();

/** Razred za aktivno povezavo v navigaciji. */
$navClass = fn(string $key): string => $key === $activeNav ? 'nav-link active' : 'nav-link';
?>
<!DOCTYPE html>
<html lang="sl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($pageTitle) ?> · SkyTrack Shop</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=JetBrains+Mono:wght@400;500&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= e(url('assets/css/style.css')) ?>">
    <script src="<?= e(url('assets/js/main.js')) ?>" defer></script>
    <?= $extraHead ?>
</head>
<body<?= $bodyClass ? ' class="' . e($bodyClass) . '"' : '' ?>>
<header class="site-header">
    <div class="container header-inner">
        <a class="logo" href="<?= e(url('index.php')) ?>">
            <span class="logo-mark"><?= icon('plane') ?></span>
            <span>SkyTrack <span class="logo-word">Shop</span></span>
        </a>

        <button class="nav-toggle" type="button" aria-expanded="false" aria-controls="main-nav" aria-label="Odpri meni">
            <?= icon('menu') ?>
        </button>

        <nav id="main-nav" class="main-nav" aria-label="Glavna navigacija">
            <a class="<?= $navClass('home') ?>" href="<?= e(url('index.php')) ?>">Domov</a>
            <a class="<?= $navClass('products') ?>" href="<?= e(url('izdelki.php')) ?>">Modeli</a>
            <a class="<?= $navClass('radar') ?>" href="<?= e(url('letala.php')) ?>">Radar</a>
            <a class="<?= $navClass('about') ?>" href="<?= e(url('o-nas.php')) ?>">O trgovini</a>

            <?php if ($user): ?>
                <a class="<?= $navClass('orders') ?>" href="<?= e(url('narocila.php')) ?>">Moja naročila</a>
                <?php if (is_admin()): ?>
                    <a class="<?= $navClass('admin') ?>" href="<?= e(url('admin/index.php')) ?>"><?= icon('shield') ?> Administracija</a>
                <?php endif; ?>
            <?php endif; ?>

            <span class="nav-spacer"></span>

            <a class="<?= $navClass('cart') ?>" href="<?= e(url('kosarica.php')) ?>">
                <?= icon('cart') ?> Košarica
                <?php if (cart_count() > 0): ?><span class="count" aria-label="<?= cart_count() ?> kosov"><?= cart_count() ?></span><?php endif; ?>
            </a>

            <?php if ($user): ?>
                <span class="nav-user" title="<?= e($user['email']) ?>"><?= icon('user') ?> <?= e($user['username']) ?></span>
                <form method="post" action="<?= e(url('odjava.php')) ?>" class="inline-form">
                    <?= csrf_field() ?>
                    <button type="submit" class="btn btn-ghost btn-sm">Odjava</button>
                </form>
            <?php else: ?>
                <a class="btn btn-ghost btn-sm" href="<?= e(url('prijava.php')) ?>">Prijava</a>
                <a class="btn btn-secondary btn-sm" href="<?= e(url('registracija.php')) ?>">Registracija</a>
            <?php endif; ?>
        </nav>
    </div>
</header>

<main class="<?= e($mainClass) ?>">
<?php $flashes = take_flashes(); if ($flashes): ?>
    <div class="flashes<?= str_contains($mainClass, 'container') ? '' : ' container flashes-floating' ?>">
        <?php foreach ($flashes as $f): ?>
            <div class="alert alert-<?= e($f['type']) ?>" role="status"><?= e($f['message']) ?></div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
