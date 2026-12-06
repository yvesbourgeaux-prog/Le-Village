<?php
declare(strict_types=1);
// Localized HTML is built offline; visitors never pay for a translation here.
$path = rawurldecode((string) parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH));
$parts = explode('/', trim($path, '/'), 2);
$lang = $parts[0] ?? '';
$allowed = ['en','sv','da','nl','de','it','es','ja','zh-CN','nb','ru','pl'];
if (!in_array($lang, $allowed, true)) { http_response_code(404); exit; }
$slug = trim($parts[1] ?? '', '/');
$slug = preg_replace('/\.html$/', '', $slug);
if ($slug === 'index') $slug = '';
$file = __DIR__ . '/i18n/pages/' . $lang . '.json.gz';
if (!is_file($file)) { http_response_code(503); exit('Temporarily unavailable'); }
$data = json_decode(gzdecode(file_get_contents($file)), true);
if (!is_array($data)) { http_response_code(503); exit('Temporarily unavailable'); }
// Supplemental Christmas pages preserve all unrelated prepared translations.
$christmasPack = __DIR__ . '/i18n/pages/christmas-2026-' . $lang . '.json.gz';
if (is_file($christmasPack)) {
    $christmasPages = json_decode(gzdecode(file_get_contents($christmasPack)), true);
    if (is_array($christmasPages)) $data = array_replace($data, $christmasPages);
}
if (!isset($data[$slug])) { http_response_code(404); $slug = '404'; }
header('Content-Type: text/html; charset=UTF-8');
header('Content-Language: ' . $lang);
header('Cache-Control: public, max-age=300');
// Refresh the shared stylesheet in existing language packs as well as new builds.
$document = $data[$slug] ?? '';
// Repair the exhibition breadcrumbs in already generated language packs.
// The generator also prevents this duplicate locale prefix in future builds.
if ($slug === 'exposition-80-ans-chateau-musee-grimaldi-cagnes-sur-mer') {
    $document = str_replace(
        ['href="/' . $lang . '/' . $lang . '/"', 'href="/' . $lang . '/' . $lang . '/blog-list"'],
        ['href="/' . $lang . '/"', 'href="/' . $lang . '/blog-list"'],
        $document
    );
}
require_once __DIR__ . '/page-delivery.php';
$document = lvPageDelivery($document, $lang, $slug);
require_once __DIR__ . '/autumn-menu-delivery.php';
$document = lvAutumnMenuDelivery($document, $lang, $slug);
// The hotel entrance is at 6 Place du Château; the restaurant remains at number 4.
if ($slug === 'hotel-cagnes-sur-mer-le-grimaldi') {
    $document = preg_replace('~/assets/js/home\\.js\\?v=[^"\\s<>]*~', '/assets/js/home.js?v=20261020-ipad-video', $document);
    $document = preg_replace('~/assets/css/hotel\\.css\\?v=[^"\\s<>]*~', '/assets/css/hotel.css?v=20261020-ipad-video', $document);
    $document = str_replace('4 Place du Château', '6 Place du Château', $document);
    $document = str_replace('Le%20Village%2C%204%20Place%20du%20Ch%C3%A2teau', 'H%C3%B4tel%20Le%20Grimaldi%2C%206%20Place%20du%20Ch%C3%A2teau', $document);
}
// Older translated homepages also carry a copy of the hotel schema.
if ($slug === '') {
    $document = preg_replace_callback('~<script type="application/ld\\+json">([^<]+)</script>~', static function ($match) {
        $data = json_decode($match[1], true);
        if (!is_array($data) || !isset($data['@graph']) || !is_array($data['@graph'])) return $match[0];
        $changed = false;
        foreach ($data['@graph'] as &$entity) {
            // Keep the shared restaurant entity consistent with the restaurant page.
            if (($entity['@type'] ?? '') === 'Restaurant') {
                $entity['openingHoursSpecification'] = [[
                    '@type' => 'OpeningHoursSpecification',
                    'dayOfWeek' => ['Monday','Wednesday','Thursday','Friday','Saturday','Sunday'],
                    'opens' => '09:00', 'closes' => '21:15'
                ]];
                $changed = true;
            }
            if (($entity['@type'] ?? '') === 'Hotel' && ($entity['address']['streetAddress'] ?? '') === '4 Place du Château') {
                $entity['address']['streetAddress'] = '6 Place du Château';
                $changed = true;
            }
        }
        unset($entity);
        return $changed ? '<script type="application/ld+json">' . json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . '</script>' : $match[0];
    }, $document);
}
// This legacy press page has conflicting April/May dates; keep its snippets neutral.
if ($slug === 'brunch-musical-cagnes-sur-mer') {
    $ambiguousDates = ['en' => 'April 26 ', 'sv' => ' den 26 april', 'da' => ' den 26. april', 'nl' => ' op 26 april', 'de' => ' am 26. April', 'it' => ' del 26 aprile', 'es' => ' del 26 de abril', 'nb' => ' 26. april', 'ru' => ' 26 апреля', 'pl' => ' 26 kwietnia'];
    $headParts = explode('</head>', $document, 2);
    if (isset($headParts[1], $ambiguousDates[$lang])) {
        $headParts[0] = str_replace($ambiguousDates[$lang], '', $headParts[0]);
        $document = implode('</head>', $headParts);
    }
}

// Serve the iPad-compatible H.264 hero and its visual fallback in every locale.
if ($slug === 'hotel-cagnes-sur-mer-le-grimaldi') {
    $document = str_replace('https://assets.zyrosite.com/gnKoPAn3rxzY53IR/aqm4soio0xloxztsws6x4nupsvbght8jageg2zyehwjn33zkk9uci_dbwaiyy8fnhr_fr1vchhy2gl7nclhj5-ip0y8tcbdelwg-1-ceLDQbBcGe5vb2LJ.mp4', '/assets/video/hotel-grimaldi-hero-h264.mp4', $document);
}
// Remove stale generic video posters from prebuilt language packs.
// They can flash for a split second before the real video frame appears.
$document = preg_replace_callback('~<video\\b[^>]*>~i', static function ($match) {
    if (str_contains($match[0], 'data-lv-native-video')) return $match[0];
    return preg_replace('~\\s+poster=(?:"[^"]*"|\\x27[^\\x27]*\\x27)~i', '', $match[0]);
}, $document);

if ($slug === 'hotel-cagnes-sur-mer-le-grimaldi') {
    $document = preg_replace('~(<video\\b[^>]*)(>)~i', '$1 poster="https://img.holidu.com/images/da29199d-ce71-4bc4-9ebc-179b92ee3630/l.avif"$2', $document, 1);
}

// Keep the short booking label in prebuilt translations.
$bookingLabels = ["en" => "Book", "sv" => "Boka", "da" => "Book", "nl" => "Reserveer", "de" => "Reservieren", "it" => "Prenota", "es" => "Reservar", "ja" => "予約", "zh-CN" => "预订", "nb" => "Reserver", "ru" => "Забронировать", "pl" => "Zarezerwuj"];
$document = preg_replace_callback('~(<span\b[^>]*data-i18n=[^>]*c9f6b527c374d720[^>]*>)[^<]*(</span>)~u', static fn($m) => $m[1] . ($bookingLabels[$lang] ?? 'Réserver') . $m[2], $document);
define('LV_PRESS_PAGE', true);
require_once __DIR__ . '/press-downloads.php';
$document = lvPressDownloadButtons($document, $slug, $lang);
// Older prepared packs predate the three new languages; expose their page equivalents.
if (!str_contains($document, 'hreflang="nb"')) {
    $newLanguages = ['nb' => 'Norsk', 'ru' => 'Русский', 'pl' => 'Polski'];
    $alternates = '';
    $choices = '';
    foreach ($newLanguages as $code => $name) {
        $path = '/' . $code . ($slug !== '' ? '/' . $slug : '/');
        $alternates .= '<link href="https://legrimaldibylevillage.com' . $path . '" hreflang="' . $code . '" rel="alternate"/>';
        $choices .= '<a href="' . $path . '" lang="' . $code . '" hreflang="' . $code . '" data-language="' . $code . '">' . $name . '</a>';
    }
    $document = str_replace('</head>', $alternates . '</head>', $document);
    $document = preg_replace('~(<button\b[^>]*\bdata-language-auto\b[^>]*>)~', $choices . '$1', $document, 1);
}
$document = preg_replace('~/assets/css/languages\.css\?v=[^"\s<>]*~', '/assets/css/languages.css?v=20261004-13', $document);
$document = preg_replace('~/assets/js/(language-route|languages)\.js\?v=[^"\s<>]*~', '/assets/js/$1.js?v=20261013-13', $document);
$document = preg_replace('~/assets/js/site\.js(?:\?v=[^"\s<>]*)?~', '/assets/js/site.js?v=20261006-gtm1', $document);
require_once __DIR__ . '/privacy-delivery.php';
$document = lvPrivacyDelivery($document);
// Override the version after privacy delivery, which otherwise resets it to an older cache key.
$document = preg_replace('~/assets/js/zenchef\.js(?:\?v=[^"\s<>]*)?~', '/assets/js/zenchef.js?v=20261008-autumn-fix1', $document);
// Add the seasonal popup on localized home and restaurant pages, including older language packs.
if ($slug === '' || $slug === 'le-village-restaurant-haut-de-cagnes-sur-mer') {
    // Avoid duplicate assets if a localized pack is rebuilt with the popup already included.
    $document = preg_replace('~<link\\b[^>]*automne-popup\\.css[^>]*>~i', '', $document);
    $document = preg_replace('~<script\\b[^>]*automne-popup\\.js[^>]*>\\s*</script>~i', '', $document);
    $assets = '<link rel="stylesheet" href="/assets/css/automne-popup.css?v=20261027-style2"/>'
        . '<script defer src="/assets/js/automne-popup.js?v=20261027-style2"></script>';
    $document = str_replace('</head>', $assets . '</head>', $document);
}

// Add the December news card without freezing the rest of each translated page.
if (in_array($slug, ['', 'le-village-restaurant-haut-de-cagnes-sur-mer', 'hotel-cagnes-sur-mer-le-grimaldi', 'blog-list'], true)
    && !str_contains($document, 'data-christmas-day-card')) {
    $cardFile = __DIR__ . '/i18n/christmas-2026-cards.json';
    $cards = is_file($cardFile) ? json_decode(file_get_contents($cardFile), true) : null;
    $kind = $slug === 'blog-list' ? 'grid' : 'carousel';
    $card = is_array($cards) ? ($cards[$lang][$kind] ?? '') : '';
    $pattern = $kind === 'grid' ? '~(<div\b[^>]*\bclass="article-grid"[^>]*>)~i' : '~(<div\b[^>]*\bid="blog-track"[^>]*>)~i';
    if ($card !== '') $document = preg_replace_callback($pattern, static fn($match) => $match[1] . $card, $document, 1);
}

// Home contact hours use the same reviewed translations as the restaurant page.
// Keep every element/class intact and preserve the December article cards above.
if ($slug === '') {
    $hoursLabels = ["fr" => ["Ouvert tous les jours sauf le mardi","09h00 — 21h15"],"en" => ["Open every day except Tuesday","9:00 AM — 9:15 PM"],"sv" => ["Öppet alla dagar utom tisdag","09:00 — 21:15"],"da" => ["Åbent alle dage undtagen tirsdag","09:00 — 21:15"],"nl" => ["Elke dag open behalve dinsdag","09:00 — 21:15"],"de" => ["Täglich geöffnet außer dienstags","09:00 — 21:15"],"it" => ["Aperto tutti i giorni tranne il martedì","09:00 — 21:15"],"es" => ["Abierto todos los días excepto los martes","09:00 — 21:15"],"ja" => ["火曜日定休","09:00 — 21:15"],"zh-CN" => ["周二休息，其余每天营业","09:00 — 21:15"],"nb" => ["Åpent hver dag unntatt tirsdag","09:00 — 21:15"],"ru" => ["Открыто каждый день, кроме вторника","09:00 — 21:15"],"pl" => ["Otwarte codziennie z wyjątkiem wtorków","09:00 — 21:15"]];
    [$daysLabel, $timeLabel] = $hoursLabels[$lang];
    $document = preg_replace_callback('~(<p\b[^>]*data-i18n=[^>]*4ef46ba7ce79b63e[^>]*>\s*)[^<]*(<br\s*/?>)~u', static fn($m) => $m[1] . htmlspecialchars($daysLabel, ENT_QUOTES, 'UTF-8') . $m[2], $document);
    $document = preg_replace_callback('~(<span\b[^>]*data-i18n=[^>]*ed6fda53948bc7bb[^>]*>)[^<]*(</span>)~u', static fn($m) => str_replace('ed6fda53948bc7bb', '1bc004aa7d39b017', $m[1]) . htmlspecialchars($timeLabel, ENT_QUOTES, 'UTF-8') . $m[2], $document);
}
echo preg_replace('~/assets/css/navigation\.css\?v=[^"\s<>]*~', '/assets/css/navigation.css?v=20261003-mobile-video1', $document);

