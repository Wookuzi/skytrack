<?php
require_once __DIR__ . '/includes/bootstrap.php';

// Odjava poteka samo z obrazcem POST in žetonom CSRF,
// da tuja stran uporabnika ne more odjaviti s skrito povezavo.
if (!is_post()) {
    redirect('index.php');
}
verify_csrf();

logout_user();

// Seja je uničena; za sporočilo o odjavi začnemo novo, prazno sejo z novim ID-jem.
session_start();
session_regenerate_id(true);
flash('info', 'Odjavljen si. Na svidenje!');
redirect('index.php');
