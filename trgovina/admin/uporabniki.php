<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_admin();

// Seznam uporabnikov in sprememba vloge (user <-> admin).
if (is_post()) {
    verify_csrf();
    $id = (int) post_str('id');
    $role = post_str('role');

    if ($id === current_user()['id']) {
        flash('error', 'Svoje vloge ne moreš spremeniti, sicer bi ostal brez dostopa');
    } elseif (in_array($role, ['user', 'admin'], true)) {
        db()->prepare('UPDATE users SET role = ? WHERE id = ?')->execute([$role, $id]);
        flash('success', 'Vloga uporabnika je spremenjena');
    }
    redirect('admin/uporabniki.php');
}

$users = db()->query(
    'SELECT u.id, u.username, u.email, u.role, u.created_at, COUNT(o.id) AS orders
       FROM users u LEFT JOIN orders o ON o.user_id = u.id
      GROUP BY u.id, u.username, u.email, u.role, u.created_at
      ORDER BY u.created_at DESC, u.id DESC'
)->fetchAll();

$pageTitle = 'Uporabniki – administracija';
$activeNav = 'admin';
$adminTab = 'users';
require __DIR__ . '/../includes/header.php';
?>

<div class="page-title">
    <h1>Uporabniki</h1>
</div>
<?php require __DIR__ . '/../includes/admin-nav.php'; ?>

<div class="card table-card">
    <table class="table">
        <thead>
        <tr>
            <th>Uporabnik</th>
            <th>E-pošta</th>
            <th>Registriran</th>
            <th class="num">Naročil</th>
            <th>Vloga</th>
        </tr>
        </thead>
        <tbody>
        <?php foreach ($users as $u): ?>
            <tr>
                <td data-label="Uporabnik"><?= e($u['username']) ?></td>
                <td data-label="E-pošta" class="muted"><?= e($u['email']) ?></td>
                <td data-label="Registriran" class="muted"><?= e(date('d. m. Y', strtotime($u['created_at']))) ?></td>
                <td data-label="Naročil" class="num"><?= (int) $u['orders'] ?></td>
                <td data-label="Vloga">
                    <?php if ((int) $u['id'] === current_user()['id']): ?>
                        <span class="muted">administrator, ti</span>
                    <?php else: ?>
                        <form method="post" class="inline-form" data-confirm="Spremenim vlogo uporabnika <?= e($u['username']) ?>?">
                            <?= csrf_field() ?>
                            <input type="hidden" name="id" value="<?= (int) $u['id'] ?>">
                            <select name="role" data-autosubmit aria-label="Vloga za <?= e($u['username']) ?>">
                                <option value="user" <?= $u['role'] === 'user' ? 'selected' : '' ?>>uporabnik</option>
                                <option value="admin" <?= $u['role'] === 'admin' ? 'selected' : '' ?>>administrator</option>
                            </select>
                            <noscript><button type="submit" class="btn btn-ghost btn-sm">Shrani</button></noscript>
                        </form>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
