<?php
require_once __DIR__ . '/includes/bootstrap.php';

// ---------------------------------------------------------------------------
// Seznam izdelkov z iskanjem, filtri in razvrščanjem (parametri GET).
// Pogoji WHERE se sestavijo dinamično, vrednosti pa gredo v pripravljen stavek.
// ---------------------------------------------------------------------------

$q        = trim((string) ($_GET['q'] ?? ''));
$category = (int) ($_GET['kategorija'] ?? 0);
$minPrice = ($_GET['cena_od'] ?? '') !== '' ? max(0, (float) $_GET['cena_od']) : null;
$maxPrice = ($_GET['cena_do'] ?? '') !== '' ? max(0, (float) $_GET['cena_do']) : null;
$inStock  = isset($_GET['na_zalogi']);
$sort     = (string) ($_GET['razvrsti'] ?? 'novo');

// Dovoljeni načini razvrščanja (bela lista, ker ORDER BY ne more biti parameter).
$sorts = [
    'novo'      => ['p.created_at DESC, p.id DESC', 'Najnovejši'],
    'cena_asc'  => ['p.price ASC', 'Cena: najnižja'],
    'cena_desc' => ['p.price DESC', 'Cena: najvišja'],
    'ime'       => ['p.name ASC', 'Ime A–Ž'],
];
if (!isset($sorts[$sort])) {
    $sort = 'novo';
}

$where = [];
$params = [];
if ($q !== '') {
    $where[] = '(p.name LIKE :q1 OR p.brand LIKE :q2 OR p.description LIKE :q3)';
    $like = '%' . $q . '%';
    $params += [':q1' => $like, ':q2' => $like, ':q3' => $like];
}
if ($category > 0) {
    $where[] = 'p.category_id = :cat';
    $params[':cat'] = $category;
}
if ($minPrice !== null) {
    $where[] = 'p.price >= :minp';
    $params[':minp'] = $minPrice;
}
if ($maxPrice !== null) {
    $where[] = 'p.price <= :maxp';
    $params[':maxp'] = $maxPrice;
}
if ($inStock) {
    $where[] = 'p.stock > 0';
}

$sql = 'SELECT p.*, c.name AS category_name
          FROM products p LEFT JOIN categories c ON c.id = p.category_id'
     . ($where ? ' WHERE ' . implode(' AND ', $where) : '')
     . ' ORDER BY ' . $sorts[$sort][0];

$stmt = db()->prepare($sql);
$stmt->execute($params);
$products = $stmt->fetchAll();

$categories = db()->query('SELECT id, name FROM categories ORDER BY name')->fetchAll();

$pageTitle = 'Izdelki';
$activeNav = 'products';
require __DIR__ . '/includes/header.php';
?>

<div class="page-title">
    <h1>Izdelki</h1>
    <p><span class="mono"><?= count($products) ?></span> <?= count($products) === 1 ? 'izdelek' : 'izdelkov' ?><?= $q !== '' ? ' za „' . e($q) . '“' : '' ?></p>
</div>

<div class="shop-layout">
    <aside class="card filters">
        <form method="get" action="<?= e(url('izdelki.php')) ?>" id="filter-form">
            <label class="field">
                <span>Iskanje</span>
                <input type="search" name="q" value="<?= e($q) ?>" placeholder="Ime, znamka, opis">
            </label>

            <label class="field">
                <span>Kategorija</span>
                <select name="kategorija" data-autosubmit>
                    <option value="0">Vse kategorije</option>
                    <?php foreach ($categories as $c): ?>
                        <option value="<?= (int) $c['id'] ?>" <?= $category === (int) $c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>

            <div class="field-row">
                <label class="field">
                    <span>Cena od (€)</span>
                    <input type="number" name="cena_od" min="0" step="0.01" value="<?= e($minPrice !== null ? (string) $minPrice : '') ?>">
                </label>
                <label class="field">
                    <span>do (€)</span>
                    <input type="number" name="cena_do" min="0" step="0.01" value="<?= e($maxPrice !== null ? (string) $maxPrice : '') ?>">
                </label>
            </div>

            <label class="check">
                <input type="checkbox" name="na_zalogi" value="1" <?= $inStock ? 'checked' : '' ?> data-autosubmit>
                <span>Samo na zalogi</span>
            </label>

            <label class="field">
                <span>Razvrsti</span>
                <select name="razvrsti" data-autosubmit>
                    <?php foreach ($sorts as $key => [, $label]): ?>
                        <option value="<?= e($key) ?>" <?= $sort === $key ? 'selected' : '' ?>><?= e($label) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>

            <div class="form-actions">
                <button type="submit" class="btn btn-secondary">Filtriraj</button>
                <a href="<?= e(url('izdelki.php')) ?>" class="btn btn-ghost">Počisti</a>
            </div>
        </form>
    </aside>

    <section>
        <?php if (!$products): ?>
            <div class="card empty">
                <h2>Ni zadetkov</h2>
                <p class="muted">Poskusi z drugim iskalnim nizom ali odstrani kakšen filter</p>
                <a href="<?= e(url('izdelki.php')) ?>" class="btn btn-secondary">Počisti filtre</a>
            </div>
        <?php else: ?>
            <div class="product-grid">
                <?php foreach ($products as $p) { require __DIR__ . '/includes/product-card.php'; } ?>
            </div>
        <?php endif; ?>
    </section>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
