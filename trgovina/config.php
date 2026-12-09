<?php
// ---------------------------------------------------------------------------
// Nastavitve povezave s podatkovno bazo.
// Privzete vrednosti ustrezajo novi namestitvi XAMPP (uporabnik root brez gesla).
// ---------------------------------------------------------------------------

const DB_HOST = '127.0.0.1';
const DB_PORT = 3306;
const DB_NAME = 'skytrack_shop';
const DB_USER = 'root';
const DB_PASS = '';

// Največja velikost naložene slike izdelka (2 MB).
const MAX_IMAGE_BYTES = 2 * 1024 * 1024;

// Viri podatkov ADS-B za stran Letala v bližini (api/letala.php).
// Oba sta brezplačna in brez ključa; če prvi ne odgovori, se uporabi drugi.
// %1$s = zemljepisna širina, %2$s = dolžina, %3$d = polmer v navtičnih miljah.
const ADSB_SOURCES = [
    'adsb.lol'        => 'https://api.adsb.lol/v2/point/%1$s/%2$s/%3$d',
    'airplanes.live'  => 'https://api.airplanes.live/v2/point/%1$s/%2$s/%3$d',
];
