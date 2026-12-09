<?php
// ---------------------------------------------------------------------------
// Pomožne funkcije: izpis, povezave, sporočila, zaščita CSRF, oblikovanje.
// ---------------------------------------------------------------------------

/** Varen izpis besedila v HTML (zaščita pred XSS). */
function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

/**
 * Osnovni naslov aplikacije, npr. "/skytrack". Izračuna se iz poti trenutne
 * skripte, zato aplikacija deluje v katerikoli mapi pod htdocs.
 * Strani v mapi admin/ so en nivo globlje.
 */
function base_url(): string
{
    static $base = null;
    if ($base === null) {
        $dir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME']));
        if (in_array(basename($dir), ['admin', 'api', 'tools'], true)) {
            $dir = dirname($dir);
        }
        $base = rtrim(str_replace('\\', '/', $dir), '/');
    }
    return $base;
}

/** Absolutna povezava znotraj aplikacije, npr. url('izdelki.php'). */
function url(string $path = ''): string
{
    return base_url() . '/' . ltrim($path, '/');
}

/** Preusmeritev na drugo stran in konec izvajanja. */
function redirect(string $path): never
{
    header('Location: ' . url($path));
    exit;
}

/** Sporočilo, ki se prikaže na naslednji strani (npr. po shranjevanju). */
function flash(string $type, string $message): void
{
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

/** Vrne in izbriše vsa čakajoča sporočila. */
function take_flashes(): array
{
    $messages = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $messages;
}

/** Žeton CSRF: naključna vrednost v seji, ki jo mora vsebovati vsak obrazec POST. */
function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

/** Skrito polje z žetonom za vstavljanje v obrazce. */
function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

/** Zavrne zahtevo POST brez veljavnega žetona (zaščita pred ponarejenimi zahtevami). */
function verify_csrf(): void
{
    $sent = $_POST['csrf'] ?? '';
    if (!is_string($sent) || !hash_equals(csrf_token(), $sent)) {
        http_response_code(400);
        exit('Neveljavna zahteva (CSRF). Osveži stran in poskusi znova.');
    }
}

function is_post(): bool
{
    return $_SERVER['REQUEST_METHOD'] === 'POST';
}

/** Vrednost iz $_POST kot obrezan niz. */
function post_str(string $key): string
{
    $value = $_POST[$key] ?? '';
    return is_string($value) ? trim($value) : '';
}

/** Cena v evrih v slovenski obliki: 1.234,50 €. */
function price(float|string $amount): string
{
    return number_format((float) $amount, 2, ',', '.') . ' €';
}

/** Koda izdelka v slogu klicnega znaka letala, npr. ST-004 (podpis trgovine). */
function product_code(int|string $id): string
{
    return 'ST-' . str_pad((string) $id, 3, '0', STR_PAD_LEFT);
}

/** Stanje zaloge kot [razred, besedilo] za oznako s pikico. */
function stock_status(int|string $stock): array
{
    $stock = (int) $stock;
    if ($stock === 0) {
        return ['status-bad', 'Ni na zalogi'];
    }
    if ($stock <= 5) {
        return ['status-warn', 'Še ' . $stock . ' kos.'];
    }
    return ['status-ok', 'Na zalogi'];
}

/** Razred pikice za stanje naročila (narocila.php, admin/index.php, admin/narocila.php). */
const ORDER_STATUS_CLASS = [
    'novo'       => 'status-info',
    'v obdelavi' => 'status-warn',
    'poslano'    => 'status-ok',
    'preklicano' => 'status-bad',
];

/**
 * Ime datoteke s fotografijo izdelka v uploads/ ali null.
 * Če stolpec image ni nastavljen (npr. po ponovnem uvozu baze), poišče
 * fotografijo z Wikimedie po ID-ju izdelka: uploads/wiki_<id>.jpg.
 */
function product_image_file(?string $file, int|string|null $id = null): ?string
{
    $dir = __DIR__ . '/../uploads/';
    if ($file && is_file($dir . $file)) {
        return $file;
    }
    if ($id !== null) {
        foreach (['jpg', 'png', 'webp'] as $ext) {
            if (is_file($dir . 'wiki_' . (int) $id . '.' . $ext)) {
                return 'wiki_' . (int) $id . '.' . $ext;
            }
        }
    }
    return null;
}

/** Pot do slike izdelka ali nadomestne slike. */
function product_image(?string $file, int|string|null $id = null): string
{
    $found = product_image_file($file, $id);
    return $found ? url('uploads/' . rawurlencode($found)) : url('assets/img/no-image.svg');
}

/**
 * Avtor in vir fotografije z Wikimedie: iz baze ali iz datoteke uploads/wiki_<id>.json,
 * ki jo shrani prenos skupaj s sliko. Vrne [avtor · licenca, povezava] ali [null, null].
 */
function product_image_credit(array $p): array
{
    if (!empty($p['image_credit'])) {
        return [$p['image_credit'], $p['image_source'] ?? null];
    }
    $meta = __DIR__ . '/../uploads/wiki_' . (int) $p['id'] . '.json';
    if (product_image_file($p['image'] ?? null, $p['id']) && is_file($meta)) {
        $data = json_decode((string) file_get_contents($meta), true);
        return [$data['credit'] ?? null, $data['source'] ?? null];
    }
    return [null, null];
}

/** Dolžina niza v znakih (pravilno za šumnike). */
function str_len(string $value): int
{
    return mb_strlen($value, 'UTF-8');
}

/**
 * Preprosta ikona SVG (lastne poti, brez zunanjih knjižnic).
 * Uporaba: <?= icon('cart') ?>
 */
function icon(string $name): string
{
    $paths = [
        'plane'  => '<path d="M21 16v-2l-8-5V3.5a1.5 1.5 0 0 0-3 0V9l-8 5v2l8-2.5V19l-2 1.5V22l3.5-1 3.5 1v-1.5L13 19v-5.5z"/>',
        'cart'   => '<path d="M7 18a2 2 0 1 0 0 4 2 2 0 0 0 0-4zm10 0a2 2 0 1 0 0 4 2 2 0 0 0 0-4zM5.2 4H2V2h4.6l.9 2H21l-3.4 8H8.1l-.9 2H19v2H4l2.4-4.6z"/>',
        'user'   => '<path d="M12 12a5 5 0 1 0 0-10 5 5 0 0 0 0 10zm0 2c-5 0-9 2.5-9 6v2h18v-2c0-3.5-4-6-9-6z"/>',
        'shield' => '<path d="M12 1 3 5v6c0 5.5 3.8 10.7 9 12 5.2-1.3 9-6.5 9-12V5z"/>',
        'search' => '<path d="M10 2a8 8 0 0 1 6.3 12.9l5.4 5.4-1.4 1.4-5.4-5.4A8 8 0 1 1 10 2zm0 2a6 6 0 1 0 0 12 6 6 0 0 0 0-12z"/>',
        'login'  => '<path d="M10 17l1.4-1.4-2.6-2.6H20v-2H8.8l2.6-2.6L10 7l-5 5zM4 3h8v2H4v14h8v2H4a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2z" transform="matrix(-1 0 0 1 24 0)"/>',
        'logout' => '<path d="M16 17l-1.4-1.4 2.6-2.6H8v-2h9.2l-2.6-2.6L16 7l5 5zM4 3h8v2H4v14h8v2H4a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2z"/>',
        'box'    => '<path d="M12 2 3 6.5v11L12 22l9-4.5v-11zm0 2.2 6.6 3.3L12 10.8 5.4 7.5zM5 9.1l6 3v7.6l-6-3zm8 10.6v-7.6l6-3v7.6z"/>',
        'plus'   => '<path d="M11 4h2v7h7v2h-7v7h-2v-7H4v-2h7z"/>',
        'edit'   => '<path d="M3 17.3V21h3.7l11-11-3.7-3.7zM20.7 7a1 1 0 0 0 0-1.4l-2.3-2.3a1 1 0 0 0-1.4 0l-1.8 1.8 3.7 3.7z"/>',
        'trash'  => '<path d="M6 7h12l-1 14H7zm3-4h6l1 2h4v2H4V5h4z"/>',
        'menu'   => '<path d="M3 6h18v2H3zm0 5h18v2H3zm0 5h18v2H3z"/>',
        'list'   => '<path d="M4 5h2v2H4zm4 0h12v2H8zM4 11h2v2H4zm4 0h12v2H8zm-4 6h2v2H4zm4 0h12v2H8z"/>',
        'users'  => '<path d="M9 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8zm8 0a3 3 0 1 0 0-6 3 3 0 0 0 0 6zM9 13c-4 0-7 2-7 5v2h14v-2c0-3-3-5-7-5zm8 0c-.6 0-1.2.1-1.7.2A5.6 5.6 0 0 1 18 18v2h4v-2c0-2.8-2.2-5-5-5z"/>',
        'back'   => '<path d="M20 11H7.8l5.6-5.6L12 4l-8 8 8 8 1.4-1.4L7.8 13H20z"/>',
        'info'   => '<path d="M12 2a10 10 0 1 0 0 20 10 10 0 0 0 0-20zm1 15h-2v-6h2zm0-8h-2V7h2z"/>',
        'eye'    => '<path d="M12 5C6 5 2 12 2 12s4 7 10 7 10-7 10-7-4-7-10-7zm0 11a4 4 0 1 1 0-8 4 4 0 0 1 0 8z"/>',
    ];
    $path = $paths[$name] ?? $paths['info'];
    return '<svg class="icon" viewBox="0 0 24 24" aria-hidden="true" focusable="false">' . $path . '</svg>';
}
