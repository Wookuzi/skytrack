<?php
// ---------------------------------------------------------------------------
// Avtentikacija (kdo je uporabnik) in avtorizacija (kaj sme početi).
//
// Po prijavi so v seji shranjeni: $_SESSION['user'] = [id, username, email, role].
// Strani, ki zahtevajo prijavo ali vlogo administratorja, na vrhu pokličejo
// require_login() oziroma require_admin(). Preverjanje poteka na strežniku,
// zato ga ni mogoče zaobiti z neposrednim vnosom URL-ja.
// ---------------------------------------------------------------------------

/**
 * Ob vsaki zahtevi osveži podatke prijavljenega uporabnika iz baze.
 * Če administrator komu odvzame vlogo ali uporabnika izbriše, to velja takoj,
 * ne šele ob naslednji prijavi.
 */
function refresh_session_user(): void
{
    if (empty($_SESSION['user']['id'])) {
        return;
    }
    $stmt = db()->prepare('SELECT id, username, email, role FROM users WHERE id = ?');
    $stmt->execute([$_SESSION['user']['id']]);
    $row = $stmt->fetch();
    if ($row) {
        $_SESSION['user'] = ['id' => (int) $row['id']] + $row;
    } else {
        unset($_SESSION['user']);
    }
}

/** Trenutno prijavljen uporabnik ali null. */
function current_user(): ?array
{
    return $_SESSION['user'] ?? null;
}

function is_logged_in(): bool
{
    return current_user() !== null;
}

function is_admin(): bool
{
    return (current_user()['role'] ?? null) === 'admin';
}

/** Shrani uporabnika v sejo. Nov ID seje prepreči prevzem seje (session fixation). */
function login_user(array $user): void
{
    session_regenerate_id(true);
    $_SESSION['user'] = [
        'id'       => (int) $user['id'],
        'username' => $user['username'],
        'email'    => $user['email'],
        'role'     => $user['role'],
    ];
}

/** Popolnoma zaključi sejo: izbriše podatke, piškotek in sejo na strežniku. */
function logout_user(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    session_destroy();
}

/** Stran je dostopna samo prijavljenim. Gosta preusmeri na prijavo in ga nato vrne nazaj. */
function require_login(): void
{
    if (!is_logged_in()) {
        $_SESSION['after_login'] = $_SERVER['REQUEST_URI'];
        flash('info', 'Za to stran se moraš prijaviti.');
        redirect('prijava.php');
    }
}

/** Stran je dostopna samo administratorju. Navaden uporabnik dobi napako 403. */
function require_admin(): void
{
    require_login();
    if (!is_admin()) {
        http_response_code(403);
        $pageTitle = 'Dostop zavrnjen';
        require __DIR__ . '/header.php';
        echo '<section class="card narrow center">'
           . '<div class="big-icon">' . icon('shield') . '</div>'
           . '<h1>403 – dostop zavrnjen</h1>'
           . '<p class="muted">Ta del trgovine je namenjen samo administratorjem.</p>'
           . '<a class="btn btn-primary" href="' . e(url('index.php')) . '">Nazaj v trgovino</a>'
           . '</section>';
        require __DIR__ . '/footer.php';
        exit;
    }
}
