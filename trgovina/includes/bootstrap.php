<?php
// ---------------------------------------------------------------------------
// Skupna začetna datoteka. Vključi jo vsaka stran kot prvo vrstico:
//   require_once __DIR__ . '/includes/bootstrap.php';
// Zažene sejo, poveže bazo in naloži pomožne funkcije.
// ---------------------------------------------------------------------------

declare(strict_types=1);

// Varnejši piškotek seje: ni dostopen iz JavaScripta, ne pošilja se z drugih strani.
session_set_cookie_params([
    'httponly' => true,
    'samesite' => 'Lax',
]);
session_start();

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/cart.php';

refresh_session_user();
