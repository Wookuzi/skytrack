<?php
// ---------------------------------------------------------------------------
// Povezava z MySQL prek PDO.
// Vse poizvedbe v aplikaciji uporabljajo pripravljene stavke (prepare/execute),
// zato vneseni podatki ne morejo spremeniti SQL ukaza (zaščita pred SQL injection).
// ---------------------------------------------------------------------------

require_once __DIR__ . '/../config.php';

function db(): PDO
{
    static $pdo = null;

    if ($pdo === null) {
        $dsn = 'mysql:host=' . DB_HOST . ';port=' . DB_PORT . ';dbname=' . DB_NAME . ';charset=utf8mb4';
        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]);
        } catch (PDOException $e) {
            http_response_code(500);
            echo '<!DOCTYPE html><html lang="sl"><meta charset="utf-8"><title>Napaka baze</title>'
               . '<body style="font-family:sans-serif;background:#0b0b0d;color:#f3f3f5;padding:40px">'
               . '<h1>Povezava s podatkovno bazo ni uspela</h1>'
               . '<p>Preveri, ali je v XAMPP zagnan MySQL in ali je uvožena datoteka '
               . '<code>database/skytrack_shop.sql</code>. Nastavitve so v <code>config.php</code>.</p>'
               . '</body></html>';
            exit;
        }
    }

    return $pdo;
}
