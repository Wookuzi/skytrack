<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_admin();

// ---------------------------------------------------------------------------
// CRUD – Create in Update.
//   admin/izdelek.php        -> nov izdelek (INSERT)
//   admin/izdelek.php?id=5   -> urejanje obstoječega (UPDATE)
// ---------------------------------------------------------------------------

$id = (int) ($_GET['id'] ?? 0);
$isEdit = $id > 0;

$product = ['name' => '', 'brand' => '', 'scale' => '', 'wiki_title' => '', 'description' => '', 'price' => '', 'stock' => '0', 'category_id' => '', 'image' => null];
if ($isEdit) {
    $stmt = db()->prepare('SELECT * FROM products WHERE id = ?');
    $stmt->execute([$id]);
    $product = $stmt->fetch();
    if (!$product) {
        flash('error', 'Izdelek ne obstaja');
        redirect('admin/izdelki.php');
    }
}

$categories = db()->query('SELECT id, name FROM categories ORDER BY name')->fetchAll();
$categoryIds = array_map('intval', array_column($categories, 'id'));
$errors = [];

/**
 * Preveri in shrani naloženo sliko. Vrne novo ime datoteke ali null, če slike ni.
 * Vrsta datoteke se preveri po vsebini (finfo), ne po končnici, ki jo lahko kdo ponaredi.
 */
function handle_upload(array &$errors): ?string
{
    $file = $_FILES['image'] ?? null;
    if (!$file || $file['error'] === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    if ($file['error'] !== UPLOAD_ERR_OK) {
        $errors['image'] = 'Nalaganje slike ni uspelo, koda ' . (int) $file['error'];
        return null;
    }
    if ($file['size'] > MAX_IMAGE_BYTES) {
        $errors['image'] = 'Slika je prevelika, največ 2 MB';
        return null;
    }

    $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'image/gif' => 'gif'];
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    if (!isset($allowed[$mime]) || @getimagesize($file['tmp_name']) === false) {
        $errors['image'] = 'Dovoljene so samo slike JPG, PNG, WEBP ali GIF';
        return null;
    }

    // Naključno ime: prepreči prepisovanje datotek in nevarna imena.
    $name = 'img_' . bin2hex(random_bytes(8)) . '.' . $allowed[$mime];
    if (!move_uploaded_file($file['tmp_name'], __DIR__ . '/../uploads/' . $name)) {
        $errors['image'] = 'Slike ni bilo mogoče shraniti v mapo uploads/';
        return null;
    }
    return $name;
}

if (is_post()) {
    verify_csrf();

    $product['name']        = post_str('name');
    $product['brand']       = post_str('brand');
    $product['description'] = post_str('description');
    $product['price']       = str_replace(',', '.', post_str('price'));
    $product['stock']       = post_str('stock');
    $product['category_id'] = post_str('category_id');
    $product['scale']       = post_str('scale');
    $product['wiki_title']  = post_str('wiki_title');

    // Strežniška validacija.
    if (str_len($product['name']) < 2 || str_len($product['name']) > 120) {
        $errors['name'] = 'Ime naj ima 2–120 znakov';
    }
    if (str_len($product['brand']) > 60) {
        $errors['brand'] = 'Znamka ima lahko največ 60 znakov';
    }
    if (str_len($product['description']) < 10) {
        $errors['description'] = 'Opis naj ima vsaj 10 znakov';
    }
    if (!is_numeric($product['price']) || (float) $product['price'] < 0 || (float) $product['price'] > 99999999) {
        $errors['price'] = 'Cena mora biti pozitivno število, npr. 19.99';
    }
    if (!ctype_digit($product['stock']) || (int) $product['stock'] > 1000000) {
        $errors['stock'] = 'Zaloga mora biti celo število 0 ali več';
    }
    if ($product['scale'] !== '' && !preg_match('/^1:\d{1,4}$/', $product['scale'])) {
        $errors['scale'] = 'Merilo zapiši kot 1:72, 1:200 ...';
    }
    if (str_len($product['wiki_title']) > 120) {
        $errors['wiki_title'] = 'Naslov članka ima lahko največ 120 znakov';
    }
    if ($product['category_id'] !== '' && !in_array((int) $product['category_id'], $categoryIds, true)) {
        $errors['category_id'] = 'Izberi obstoječo kategorijo';
    }

    $newImage = $errors ? null : handle_upload($errors);
    if (!$isEdit && !$newImage && $product['wiki_title'] === '' && !$errors) {
        $errors['image'] = 'Dodaj sliko ali vpiši članek na Wikipediji, iz katerega se prenese';
    }

    if (!$errors) {
        $values = [
            $product['category_id'] === '' ? null : (int) $product['category_id'],
            $product['name'],
            $product['brand'] === '' ? null : $product['brand'],
            $product['description'],
            round((float) $product['price'], 2),
            (int) $product['stock'],
            $product['scale'] === '' ? null : $product['scale'],
            $product['wiki_title'] === '' ? null : $product['wiki_title'],
        ];

        if ($isEdit) {
            $oldImage = $product['image'];
            $image = $newImage ?? $oldImage;
            db()->prepare(
                'UPDATE products SET category_id = ?, name = ?, brand = ?, description = ?, price = ?, stock = ?, scale = ?, wiki_title = ?, image = ? WHERE id = ?'
            )->execute([...$values, $image, $id]);
            // Lastna slika nima avtorja z Wikimedie.
            if ($newImage) {
                db()->prepare('UPDATE products SET image_credit = NULL, image_source = NULL WHERE id = ?')->execute([$id]);
            }

            // Stara naložena slika ni več potrebna.
            if ($newImage && $oldImage && preg_match('/^(img|wiki)_/', $oldImage) && is_file(__DIR__ . '/../uploads/' . $oldImage)) {
                unlink(__DIR__ . '/../uploads/' . $oldImage);
            }
            flash('success', 'Izdelek „' . $product['name'] . '“ je posodobljen');
        } else {
            db()->prepare(
                'INSERT INTO products (category_id, name, brand, description, price, stock, scale, wiki_title, image) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
            )->execute([...$values, $newImage]);
            flash('success', 'Izdelek „' . $product['name'] . '“ je dodan');
        }
        redirect('admin/izdelki.php');
    } elseif ($newImage) {
        // Ob napaki v drugem polju naložene slike ne obdržimo.
        unlink(__DIR__ . '/../uploads/' . $newImage);
    }
}

$pageTitle = $isEdit ? 'Urejanje izdelka' : 'Nov izdelek';
$activeNav = 'admin';
$adminTab = 'products';
require __DIR__ . '/../includes/header.php';
?>

<a class="link back-link" href="<?= e(url('admin/izdelki.php')) ?>"><?= icon('back') ?> Izdelki</a>

<div class="page-title">
    <?php if ($isEdit): ?><span class="code"><?= e(product_code($id)) ?></span><?php endif; ?>
    <h1><?= $isEdit ? e($product['name']) : 'Nov izdelek' ?></h1>
</div>

<form method="post" enctype="multipart/form-data" class="card form" novalidate data-validate>
    <?= csrf_field() ?>
    <div class="form-grid">
        <div>
            <label class="field <?= isset($errors['name']) ? 'has-error' : '' ?>">
                <span>Ime izdelka</span>
                <input type="text" name="name" value="<?= e($product['name']) ?>" required minlength="2" maxlength="120"
                       data-error="Ime naj ima 2–120 znakov">
                <small class="error"><?= e($errors['name'] ?? '') ?></small>
            </label>

            <div class="field-row">
                <label class="field <?= isset($errors['category_id']) ? 'has-error' : '' ?>">
                    <span>Kategorija</span>
                    <select name="category_id">
                        <option value="">Brez kategorije</option>
                        <?php foreach ($categories as $c): ?>
                            <option value="<?= (int) $c['id'] ?>" <?= (string) $product['category_id'] === (string) $c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <small class="error"><?= e($errors['category_id'] ?? '') ?></small>
                </label>
                <label class="field <?= isset($errors['brand']) ? 'has-error' : '' ?>">
                    <span>Proizvajalec modela</span>
                    <input type="text" name="brand" value="<?= e($product['brand']) ?>" maxlength="60">
                    <small class="error"><?= e($errors['brand'] ?? '') ?></small>
                </label>
            </div>

            <div class="field-row">
                <label class="field <?= isset($errors['scale']) ? 'has-error' : '' ?>">
                    <span>Merilo</span>
                    <input type="text" name="scale" value="<?= e((string) $product['scale']) ?>" maxlength="10" placeholder="1:72"
                           pattern="1:\d{1,4}" data-error="Merilo zapiši kot 1:72, 1:200 ...">
                    <small class="error"><?= e($errors['scale'] ?? '') ?></small>
                </label>
                <label class="field <?= isset($errors['wiki_title']) ? 'has-error' : '' ?>">
                    <span>Članek na angleški Wikipediji</span>
                    <input type="text" name="wiki_title" value="<?= e((string) $product['wiki_title']) ?>" maxlength="120" placeholder="Airbus A350">
                    <small class="error"><?= e($errors['wiki_title'] ?? '') ?></small>
                </label>
            </div>

            <div class="field-row">
                <label class="field <?= isset($errors['price']) ? 'has-error' : '' ?>">
                    <span>Cena (€)</span>
                    <input type="number" name="price" value="<?= e((string) $product['price']) ?>" required min="0" step="0.01"
                           data-error="Vpiši ceno, npr. 19.99">
                    <small class="error"><?= e($errors['price'] ?? '') ?></small>
                </label>
                <label class="field <?= isset($errors['stock']) ? 'has-error' : '' ?>">
                    <span>Zaloga (kos.)</span>
                    <input type="number" name="stock" value="<?= e((string) $product['stock']) ?>" required min="0" step="1"
                           data-error="Zaloga mora biti celo število 0 ali več">
                    <small class="error"><?= e($errors['stock'] ?? '') ?></small>
                </label>
            </div>

            <label class="field <?= isset($errors['description']) ? 'has-error' : '' ?>">
                <span>Opis</span>
                <textarea name="description" rows="6" required minlength="10" data-counter
                          data-error="Opis naj ima vsaj 10 znakov"><?= e($product['description']) ?></textarea>
                <small class="error"><?= e($errors['description'] ?? '') ?></small>
            </label>
        </div>

        <div>
            <label class="field <?= isset($errors['image']) ? 'has-error' : '' ?>">
                <span>Slika</span>
                <div class="image-preview">
                    <img src="<?= e(product_image($product['image'], $isEdit ? $id : null)) ?>" alt="Predogled slike" data-preview>
                </div>
                <input type="file" name="image" accept="image/jpeg,image/png,image/webp,image/gif" data-image-input
                       <?= $isEdit ? '' : 'required' ?> data-error="Izberi sliko izdelka">
                <small class="muted small">JPG, PNG, WEBP ali GIF, največ 2 MB<?= $isEdit ? '. Pusti prazno, če slike ne menjaš' : '' ?></small>
                <small class="error"><?= e($errors['image'] ?? '') ?></small>
            </label>
        </div>
    </div>

    <div class="form-actions">
        <button type="submit" class="btn btn-primary btn-lg"><?= $isEdit ? 'Shrani spremembe' : 'Dodaj izdelek' ?></button>
        <a class="btn btn-ghost" href="<?= e(url('admin/izdelki.php')) ?>">Prekliči</a>
    </div>
</form>

<?php require __DIR__ . '/../includes/footer.php'; ?>
