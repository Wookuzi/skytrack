<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_admin();

// Pregled vseh naročil in sprememba stanja.
$statuses = ['novo', 'v obdelavi', 'poslano', 'preklicano'];

if (is_post()) {
    verify_csrf();
    $id = (int) post_str('id');
    $status = post_str('status');
    if (in_array($status, $statuses, true)) {
        db()->prepare('UPDATE orders SET status = ? WHERE id = ?')->execute([$status, $id]);
        flash('success', 'Stanje naročila #' . $id . ' je zdaj „' . $status . '“');
    }
    redirect('admin/narocila.php');
}

$orders = db()->query(
    'SELECT o.*, u.username, u.email,
            (SELECT SUM(quantity) FROM order_items i WHERE i.order_id = o.id) AS pieces
       FROM orders o JOIN users u ON u.id = o.user_id
      ORDER BY o.created_at DESC, o.id DESC'
)->fetchAll();

$pageTitle = 'Naročila – administracija';
$activeNav = 'admin';
$adminTab = 'orders';
require __DIR__ . '/../includes/header.php';
?>

<div class="page-title">
    <h1>Naročila</h1>
</div>
<?php require __DIR__ . '/../includes/admin-nav.php'; ?>

<div class="card table-card">
    <table class="table">
        <thead>
        <tr>
            <th>#</th>
            <th>Kupec</th>
            <th>Dostava</th>
            <th>Datum</th>
            <th class="num">Kosov</th>
            <th class="num">Skupaj</th>
            <th>Stanje</th>
        </tr>
        </thead>
        <tbody>
        <?php if (!$orders): ?>
            <tr><td colspan="7" class="muted center">Ni še naročil</td></tr>
        <?php endif; ?>
        <?php foreach ($orders as $o): ?>
            <tr>
                <td data-label="#" class="mono"><?= (int) $o['id'] ?></td>
                <td data-label="Kupec"><span class="stack"><span><?= e($o['username']) ?></span><span class="muted small"><?= e($o['email']) ?></span></span></td>
                <td data-label="Dostava"><span class="stack"><span><?= e($o['full_name']) ?></span><span class="muted small"><?= e($o['address']) ?></span></span></td>
                <td data-label="Datum" class="muted"><?= e(date('d. m. Y, H:i', strtotime($o['created_at']))) ?></td>
                <td data-label="Kosov" class="num"><?= (int) $o['pieces'] ?></td>
                <td data-label="Skupaj" class="num"><?= price($o['total']) ?></td>
                <td data-label="Stanje">
                    <form method="post" class="inline-form status-form">
                        <span class="status <?= ORDER_STATUS_CLASS[$o['status']] ?? '' ?>" aria-hidden="true"></span>
                        <?= csrf_field() ?>
                        <input type="hidden" name="id" value="<?= (int) $o['id'] ?>">
                        <select name="status" data-autosubmit aria-label="Stanje naročila #<?= (int) $o['id'] ?>">
                            <?php foreach ($statuses as $s): ?>
                                <option value="<?= e($s) ?>" <?= $s === $o['status'] ? 'selected' : '' ?>><?= e($s) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <noscript><button type="submit" class="btn btn-ghost btn-sm">Shrani</button></noscript>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
