<?php
declare(strict_types=1);

// Render the same editorial additions in existing language packs, without rebuilding
// unrelated pages. French static pages receive them at build time as well.
function lvRestaurantLocalContent(string $document, string $lang, string $slug): string {
    $anchors = [
        'le-village-restaurant-haut-de-cagnes-sur-mer' => [
            ['e57473e8f92172bb', 0, 'location'],
            ['035bd49831bb185e', 1, 'meals'],
        ],
        '' => [['9824fe5060e95b62', 2, 'link']],
        'hotel-cagnes-sur-mer-le-grimaldi' => [['9616e47089cfcb47', 2, 'link']],
        'la-carte' => [['c9407ad327aa5877', 2, 'link']],
    ];
    if (!isset($anchors[$slug])) return $document;
    $translations = json_decode((string) file_get_contents(__DIR__ . '/tools/restaurant-local-content.json'), true);
    $texts = $translations[$lang] ?? null;
    if (!is_array($texts) || count($texts) !== 3) return $document;
    return preg_replace_callback('~(<main\b[^>]*>)(.*?)(</main>)~s', static function ($main) use ($anchors, $slug, $texts, $lang) {
        $body = $main[2];
        foreach ($anchors[$slug] as [$key, $index, $name]) {
            $marker = 'data-lv-restaurant-local-' . $name;
            if (str_contains($body, $marker)) continue;
            $text = htmlspecialchars($texts[$index], ENT_QUOTES, 'UTF-8');
            if ($name === 'link') {
                $prefix = $lang === 'fr' ? '' : '/' . $lang;
                $text = '<a href="' . $prefix . '/le-village-restaurant-haut-de-cagnes-sur-mer" style="color:inherit;text-decoration:underline;text-underline-offset:4px">' . $text . '</a>';
            }
            $addition = '<p ' . $marker . ' class="font-sans text-base text-village-dark/80 leading-relaxed" style="margin-top:1.25rem">' . $text . '</p>';
            $body = preg_replace_callback('~<p\b[^>]*' . $key . '[^>]*>.*?</p>~s', static fn($match) => $match[0] . $addition, $body, 1);
        }
        return $main[1] . $body . $main[3];
    }, $document, 1);
}
