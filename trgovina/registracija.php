<?php
require_once __DIR__ . '/includes/bootstrap.php';

// ---------------------------------------------------------------------------
// Registracija novega uporabnika.
// 1. strežniška validacija vseh polj,
// 2. preverjanje, ali uporabniško ime ali e-pošta že obstajata,
// 3. zgoščevanje gesla s password_hash() (bcrypt) in shranjevanje v tabelo users.
// Nov uporabnik ima vedno vlogo 'user'; administratorja določi samo administrator.
// ---------------------------------------------------------------------------

if (is_logged_in()) {
    redirect('index.php');
}

$errors = [];
$username = '';
$email = '';

if (is_post()) {
    verify_csrf();
    $username = post_str('username');
    $email = mb_strtolower(post_str('email'), 'UTF-8');
    $password = $_POST['password'] ?? '';
    $password2 = $_POST['password2'] ?? '';
    $password = is_string($password) ? $password : '';
    $password2 = is_string($password2) ? $password2 : '';

    if (!preg_match('/^[A-Za-z0-9_.]{3,30}$/', $username)) {
        $errors['username'] = 'Uporabniško ime naj ima 3–30 znakov: črke brez šumnikov, številke, _ ali piko.';
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 120) {
        $errors['email'] = 'Vpiši veljaven e-poštni naslov.';
    }
    if (strlen($password) < 8 || !preg_match('/[A-Za-z]/', $password) || !preg_match('/\d/', $password)) {
        $errors['password'] = 'Geslo naj ima vsaj 8 znakov ter vsaj eno črko in eno številko.';
    } elseif (strlen($password) > 72) {
        $errors['password'] = 'Geslo je predolgo (največ 72 znakov).';
    }
    if ($password !== $password2) {
        $errors['password2'] = 'Gesli se ne ujemata.';
    }
    if (!isset($_POST['terms'])) {
        $errors['terms'] = 'Za registracijo se moraš strinjati s pogoji.';
    }

    // Ali uporabnik s tem imenom ali e-pošto že obstaja?
    if (!isset($errors['username']) || !isset($errors['email'])) {
        $stmt = db()->prepare('SELECT username, email FROM users WHERE username = ? OR email = ?');
        $stmt->execute([$username, $email]);
        foreach ($stmt->fetchAll() as $existing) {
            if (strcasecmp($existing['username'], $username) === 0) {
                $errors['username'] = 'To uporabniško ime je že zasedeno.';
            }
            if (strcasecmp($existing['email'], $email) === 0) {
                $errors['email'] = 'Ta e-poštni naslov je že registriran.';
            }
        }
    }

    if (!$errors) {
        $hash = password_hash($password, PASSWORD_DEFAULT);
        try {
            db()->prepare('INSERT INTO users (username, email, password_hash, role) VALUES (?, ?, ?, \'user\')')
                ->execute([$username, $email, $hash]);
        } catch (PDOException $e) {
            // Unikatni ključ v bazi je zadnja varovalka, če bi dva hkrati vzela isto ime.
            if ($e->getCode() === '23000') {
                $errors['username'] = 'Uporabniško ime ali e-pošta sta že zasedena.';
            } else {
                throw $e;
            }
        }

        if (!$errors) {
            flash('success', 'Registracija je uspela. Zdaj se lahko prijaviš.');
            redirect('prijava.php');
        }
    }
}

$pageTitle = 'Registracija';
require __DIR__ . '/includes/header.php';
?>

<section class="auth">
    <form method="post" class="card form auth-card" novalidate data-validate>
        <?= csrf_field() ?>
        <div class="auth-head">
            <div class="big-icon"><?= icon('user') ?></div>
            <h1>Registracija</h1>
            <p class="muted">Ustvari račun in oddajaj naročila.</p>
        </div>

        <label class="field <?= isset($errors['username']) ? 'has-error' : '' ?>">
            <span>Uporabniško ime</span>
            <input type="text" name="username" value="<?= e($username) ?>" required
                   minlength="3" maxlength="30" pattern="[A-Za-z0-9_.]{3,30}" autocomplete="username"
                   data-error="3–30 znakov: črke brez šumnikov, številke, _ ali pika.">
            <small class="error"><?= e($errors['username'] ?? '') ?></small>
        </label>

        <label class="field <?= isset($errors['email']) ? 'has-error' : '' ?>">
            <span>E-pošta</span>
            <input type="email" name="email" value="<?= e($email) ?>" required maxlength="120" autocomplete="email"
                   data-error="Vpiši veljaven e-poštni naslov.">
            <small class="error"><?= e($errors['email'] ?? '') ?></small>
        </label>

        <label class="field <?= isset($errors['password']) ? 'has-error' : '' ?>">
            <span>Geslo</span>
            <div class="password-wrap">
                <input type="password" name="password" required minlength="8" maxlength="72" autocomplete="new-password"
                       pattern="(?=.*[A-Za-z])(?=.*\d).{8,72}" data-strength
                       data-error="Vsaj 8 znakov, vsaj ena črka in ena številka.">
                <button type="button" class="btn-icon toggle-password" aria-label="Pokaži geslo"><?= icon('eye') ?></button>
            </div>
            <div class="strength" aria-hidden="true"><span></span></div>
            <small class="error"><?= e($errors['password'] ?? '') ?></small>
        </label>

        <label class="field <?= isset($errors['password2']) ? 'has-error' : '' ?>">
            <span>Ponovi geslo</span>
            <input type="password" name="password2" required autocomplete="new-password" data-match="password"
                   data-error="Gesli se ne ujemata.">
            <small class="error"><?= e($errors['password2'] ?? '') ?></small>
        </label>

        <label class="check <?= isset($errors['terms']) ? 'has-error' : '' ?>">
            <input type="checkbox" name="terms" value="1" required data-error="Strinjati se moraš s pogoji.">
            <span>Strinjam se s pogoji uporabe in obdelavo podatkov.</span>
            <small class="error"><?= e($errors['terms'] ?? '') ?></small>
        </label>

        <button type="submit" class="btn btn-primary btn-block btn-lg">Ustvari račun</button>
        <p class="muted center">Že imaš račun? <a class="link" href="<?= e(url('prijava.php')) ?>">Prijava</a></p>
    </form>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
