<?php
require_once __DIR__ . '/includes/bootstrap.php';

// ---------------------------------------------------------------------------
// Prijava z e-pošto ali uporabniškim imenom in geslom.
// Geslo se preveri s password_verify() proti zgoščeni vrednosti iz baze.
// Po uspešni prijavi se podatki uporabnika shranijo v sejo (login_user).
// ---------------------------------------------------------------------------

if (is_logged_in()) {
    redirect('index.php');
}

$error = '';
$login = '';

if (is_post()) {
    verify_csrf();
    $login = post_str('login');
    $password = $_POST['password'] ?? '';
    $password = is_string($password) ? $password : '';

    if ($login === '' || $password === '') {
        $error = 'Vpiši e-pošto (ali uporabniško ime) in geslo.';
    } else {
        $stmt = db()->prepare('SELECT * FROM users WHERE email = ? OR username = ? LIMIT 1');
        $stmt->execute([mb_strtolower($login, 'UTF-8'), $login]);
        $user = $stmt->fetch();

        // Enako sporočilo za napačno ime in napačno geslo: ne izdamo, kateri računi obstajajo.
        if (!$user || !password_verify($password, $user['password_hash'])) {
            $error = 'Napačna e-pošta ali geslo.';
        } else {
            login_user($user);
            flash('success', 'Pozdravljen, ' . $user['username'] . '!');

            // Vrnitev na stran, ki je zahtevala prijavo (samo poti znotraj te aplikacije).
            $target = $_SESSION['after_login'] ?? '';
            unset($_SESSION['after_login']);
            if (is_string($target) && str_starts_with($target, base_url() . '/') && !str_starts_with($target, '//')) {
                header('Location: ' . $target);
                exit;
            }
            redirect($user['role'] === 'admin' ? 'admin/index.php' : 'index.php');
        }
    }
}

$pageTitle = 'Prijava';
require __DIR__ . '/includes/header.php';
?>

<section class="auth">
    <form method="post" class="card form auth-card" novalidate data-validate>
        <?= csrf_field() ?>
        <div class="auth-head">
            <div class="big-icon"><?= icon('login') ?></div>
            <h1>Prijava</h1>
            <p class="muted">Dobrodošel nazaj.</p>
        </div>

        <?php if ($error): ?>
            <div class="alert alert-error"><?= e($error) ?></div>
        <?php endif; ?>

        <label class="field">
            <span>E-pošta ali uporabniško ime</span>
            <input type="text" name="login" value="<?= e($login) ?>" required autocomplete="username"
                   data-error="To polje je obvezno.">
            <small class="error"></small>
        </label>

        <label class="field">
            <span>Geslo</span>
            <div class="password-wrap">
                <input type="password" name="password" required autocomplete="current-password"
                       data-error="Vpiši geslo.">
                <button type="button" class="btn-icon toggle-password" aria-label="Pokaži geslo"><?= icon('eye') ?></button>
            </div>
            <small class="error"></small>
        </label>

        <button type="submit" class="btn btn-primary btn-block btn-lg">Prijava</button>
        <p class="muted center">Nimaš računa? <a class="link" href="<?= e(url('registracija.php')) ?>">Registracija</a></p>
    </form>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
