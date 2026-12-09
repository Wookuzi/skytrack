<?php
// ---------------------------------------------------------------------------
// Fotografije izdelkov z Wikimedia Commons.
//
// Za vsak izdelek z izpolnjenim wiki_title:
//   1. Wikipedia API (prop=pageimages) vrne glavno prosto sliko članka o letalu
//      (pilicense=free je privzeto, zato slike pod "fair use" niso nikoli izbrane),
//   2. Commons API vrne naslov pomanjšane slike, avtorja in licenco,
//   3. slika se shrani v uploads/wiki_<id>.jpg, avtor in licenca v image_credit.
// Licence CC BY in CC BY-SA zahtevajo navedbo avtorja, zato jo izdelek.php izpiše.
// ---------------------------------------------------------------------------

const WIKI_USER_AGENT = 'SkyTrackShop/1.0 (solski projekt; PHP)';
const WIKI_IMAGE_WIDTH = 1280;

/** GET zahteva; vrne telo odgovora ali null. Uporabi cURL, če je na voljo. */
function http_get(string $url, int $timeout = 15): ?string
{
    if (function_exists('curl_init')) {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_TIMEOUT        => $timeout,
            CURLOPT_USERAGENT      => WIKI_USER_AGENT,
        ]);
        $body = curl_exec($ch);
        $status = curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        curl_close($ch);
        return ($body !== false && $status === 200) ? $body : null;
    }
    $context = stream_context_create(['http' => [
        'timeout'       => $timeout,
        'header'        => 'User-Agent: ' . WIKI_USER_AGENT,
        'ignore_errors' => true,
    ]]);
    $body = @file_get_contents($url, false, $context);
    $status = isset($http_response_header[0]) && preg_match('/\s(\d{3})\s/', $http_response_header[0], $m) ? (int) $m[1] : 0;
    return ($body !== false && $status === 200) ? $body : null;
}

function http_get_json(string $url): ?array
{
    $body = http_get($url);
    $data = $body !== null ? json_decode($body, true) : null;
    return is_array($data) ? $data : null;
}

/**
 * Poišče fotografijo za članek in jo shrani v $dir.
 * Vrne ['file' => ime datoteke, 'credit' => avtor · licenca, 'source' => stran na Commons]
 * ali niz z razlogom, zakaj slike ni bilo mogoče dobiti.
 */
function wiki_fetch_image(string $title, string $dir, string $baseName): array|string
{
    $page = http_get_json('https://en.wikipedia.org/w/api.php?' . http_build_query([
        'action' => 'query', 'format' => 'json', 'formatversion' => 2, 'redirects' => 1,
        'prop' => 'pageimages', 'piprop' => 'name', 'titles' => $title,
    ]));
    if ($page === null) {
        return 'Wikipedia ni dosegljiva';
    }
    $fileName = $page['query']['pages'][0]['pageimage'] ?? null;
    if (!$fileName) {
        return 'članek nima proste glavne slike';
    }

    $info = http_get_json('https://commons.wikimedia.org/w/api.php?' . http_build_query([
        'action' => 'query', 'format' => 'json', 'formatversion' => 2,
        'prop' => 'imageinfo', 'iiprop' => 'url|extmetadata|mime', 'iiurlwidth' => WIKI_IMAGE_WIDTH,
        'iiextmetadatafilter' => 'Artist|LicenseShortName',
        'titles' => 'File:' . $fileName,
    ]));
    $ii = $info['query']['pages'][0]['imageinfo'][0] ?? null;
    if (!$ii) {
        return 'slika ni na Wikimedia Commons';
    }
    $mime = $ii['mime'] ?? '';
    $ext = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'][$mime] ?? null;
    $url = $ii['thumburl'] ?? $ii['url'] ?? null;
    if (!$ext || !$url) {
        return 'nepodprta vrsta slike (' . $mime . ')';
    }

    $bytes = http_get($url, 30);
    if ($bytes === null || @getimagesizefromstring($bytes) === false) {
        return 'prenos slike ni uspel';
    }
    $file = $baseName . '.' . $ext;
    if (file_put_contents($dir . '/' . $file, $bytes) === false) {
        return 'slike ni bilo mogoče shraniti v uploads/';
    }

    $artist = trim(html_entity_decode(strip_tags($ii['extmetadata']['Artist']['value'] ?? ''), ENT_QUOTES, 'UTF-8'));
    $license = trim($ii['extmetadata']['LicenseShortName']['value'] ?? '');
    $credit = implode(' · ', array_filter([mb_substr($artist, 0, 120, 'UTF-8') ?: 'Neznan avtor', $license, 'Wikimedia Commons']));

    $result = ['file' => $file, 'credit' => $credit, 'source' => $ii['descriptionurl'] ?? null, 'title' => $title];
    // Avtor in licenca tudi ob sliki, da ostaneta, če bazo uvoziš znova.
    file_put_contents($dir . '/' . $baseName . '.json', json_encode($result, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT));
    return $result;
}

/**
 * Obdela en izdelek z wiki_title. Če je slika že v uploads/ (npr. iz repozitorija),
 * samo zapiše njeno ime in avtorja v bazo; sicer jo prenese. Vrne true ali razlog.
 */
function wiki_process_product(array $row, bool $force = false): bool|string
{
    $dir = __DIR__ . '/../uploads';
    $existing = product_image_file($row['image'], $row['id']);
    $update = db()->prepare('UPDATE products SET image = ?, image_credit = ?, image_source = ? WHERE id = ?');

    if ($existing && !$force) {
        $meta = is_file($dir . '/wiki_' . (int) $row['id'] . '.json')
            ? json_decode((string) file_get_contents($dir . '/wiki_' . (int) $row['id'] . '.json'), true) : [];
        if ($existing !== $row['image']) {
            $update->execute([$existing, $meta['credit'] ?? null, $meta['source'] ?? null, $row['id']]);
        }
        return true;
    }
    $result = wiki_fetch_image($row['wiki_title'], $dir, 'wiki_' . (int) $row['id']);
    if (is_array($result)) {
        $update->execute([$result['file'], $result['credit'], $result['source'], $row['id']]);
        return true;
    }
    return $result;
}

/** Izdelki z wiki_title, ki še nimajo fotografije v uploads/. */
function wiki_missing_products(): array
{
    $rows = db()->query("SELECT id, name, image, wiki_title FROM products WHERE wiki_title IS NOT NULL AND wiki_title <> '' ORDER BY id")->fetchAll();
    return array_values(array_filter($rows, fn($r) => product_image_file($r['image'], $r['id']) === null || $r['image'] === null));
}

/**
 * Prenese slike za vse izdelke z wiki_title, ki še nimajo slike (ali $all = true za vse).
 * Vrne seznam vrstic [ime izdelka, true|razlog].
 */
function wiki_refresh_product_images(bool $all = false): array
{
    @set_time_limit(300);
    $rows = $all
        ? db()->query("SELECT id, name, image, wiki_title FROM products WHERE wiki_title IS NOT NULL AND wiki_title <> '' ORDER BY id")->fetchAll()
        : wiki_missing_products();
    $report = [];
    foreach ($rows as $row) {
        $report[] = [$row['name'], wiki_process_product($row, $all)];
    }
    return $report;
}
