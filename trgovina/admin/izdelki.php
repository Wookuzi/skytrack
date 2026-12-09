<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_admin();

// ---------------------------------------------------------------------------
// CRUD – Read in Delete: seznam vseh izdelkov in brisanje.
// Create in Update sta v admin/izdelek.php.
// ---------------------------------------------------------------------------

// Prenos fotografij z Wikimedia Commons za izdelke brez slike.
if (is_post() && post_str('action') === 'wiki_images') {
    verify_csrf();
    require_once __DIR__ . '/../includes/wiki-images.php';
    $report = wiki_refresh_product_images();
    $ok = count(array_filter($report, fn($r) => $r[1] === true));
    $failed = array_filter($report, fn($r) => $r[1] !== true);
    if (!$report) {
        flash('info', 'Vsi izdelki že imajo fotografije');
    } else {
        flash($failed ? 'error' : 'success', 'Prenesenih fotografij: ' . $ok . ' od ' . count($report));
        foreach ($failed as [$name, $reason]) {
            flash('error', $name . ': ' . $reason);
        }
    }
    redirect('admin/izdelki.php');
}

if (is_post() && post_str('action') === 'delete') {
    verify_csrf();
    $id = (int) post_str('id');

    $stmt = db()->prepare('SELECT name, image FROM products WHERE id = ?');
    $stmt->execute([$id]);
    $product = $stmt->fetch();

    if ($product) {
        db()->prepare('DELETE FROM products WHERE id = ?')->execute([$id]);

        // Izbriše samo slike, naložene prek administracije (začetne slike ostanejo v repozitoriju).
        if ($product['image'] && preg_match('/^(img|wiki)_/', $product['image'])) {
            $file = __DIR__ . '/../uploads/' . basename($product['image']);
            if (is_file($file)) {
                unlink($file);
            }
        }
        flash('success', 'Izdelek „' . $product['name'] . '“ je izbrisan');
    } else {
        flash('error', 'Izdelek ne obstaja');
    }
    redirect('admin/izdelki.php');
}

$q = trim((string) ($_GET['q'] ?? ''));
$sql = 'SELECT p.*, c.name AS category_name FROM products p LEFT JOIN categories c ON c.id = p.category_id';
$params = [];
if ($q !== '') {
    $sql .= ' WHERE p.name LIKE ? OR p.brand LIKE ?';
    $params = ['%' . $q . '%', '%' . $q . '%'];
}
$sql .= ' ORDER BY p.id DESC';
$stmt = db()->prepare($sql);
$stmt->execute($params);
$products = $stmt->fetchAll();

$pageTitle = 'Izdelki – administracija';
$activeNav = 'admin';
$adminTab = 'products';
require __DIR__ . '/../includes/header.php';
?>

<div class="page-title">
    <h1>Izdelki</h1>
</div>
<?php require __DIR__ . '/../includes/admin-nav.php'; ?>

<div class="toolbar">
    <form method="get" class="toolbar-search" role="search">
        <?= icon('search') ?>
        <input type="search" name="q" value="<?= e($q) ?>" placeholder="Išči po imenu ali znamki" aria-label="Iskanje izdelkov">
    </form>
    <div class="form-actions">
        <form method="post" class="inline-form">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="wiki_images">
            <button type="submit" class="btn btn-secondary" title="Prenese manjkajoče fotografije z Wikimedia Commons">Prenesi fotografije</button>
        </form>
        <a class="btn btn-primary" href="<?= e(url('admin/izdelek.php')) ?>"><?= icon('plus') ?> Nov izdelek</a>
    </div>
</div>

<div class="card table-card">
    <table class="table">
        <thead>
        <tr>
            <th>Izdelek</th>
            <th>Kategorija</th>
            <th class="num">Cena</th>
            <th class="num">Zaloga</th>
            <th class="num">Dejanja</th>
        </tr>
        </thead>
        <tbody>
        <?php if (!$products): ?>
            <tr><td colspan="5" class="muted center">Ni izdelkov<?= $q !== '' ? ' za „' . e($q) . '“' : '' ?></td></tr>
        <?php endif; ?>
        <?php foreach ($products as $p): ?>
            <tr>
                <td data-label="Izdelek">
                    <a class="cart-product" href="<?= e(url('izdelek.php?id=' . $p['id'])) ?>">
                        <img src="<?= e(product_image($p['image'], $p['id'])) ?>" data-photo-id="<?= (int) $p['id'] ?>" alt="">
                        <span><span class="name"><?= e($p['name']) ?></span><span class="code"><?= e(product_code($p['id'])) ?><?= $p['brand'] ? ' · ' . e($p['brand']) : '' ?></span></span>
                    </a>
                </td>
                <td data-label="Kategorija" class="muted"><?= e($p['category_name'] ?? 'Brez kategorije') ?></td>
                <td data-label="Cena" class="num"><?= price($p['price']) ?></td>
                <td data-label="Zaloga" class="num">
                    <?php [$stockClass] = stock_status($p['stock']); ?>
                    <span class="status <?= $stockClass ?>"><?= (int) $p['stock'] ?></span>
                </td>
                <td class="num actions">
                    <a class="btn btn-icon" href="<?= e(url('admin/izdelek.php?id=' . $p['id'])) ?>" title="Uredi" aria-label="Uredi <?= e($p['name']) ?>"><?= icon('edit') ?></a>
                    <form method="post" data-confirm="Res želiš izbrisati izdelek „<?= e($p['name']) ?>“? Tega ni mogoče razveljaviti">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="id" value="<?= (int) $p['id'] ?>">
                        <button type="submit" class="btn btn-icon btn-danger" title="Izbriši" aria-label="Izbriši <?= e($p['name']) ?>"><?= icon('trash') ?></button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
