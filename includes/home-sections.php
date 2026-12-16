<?php
/**
 * Homepage sections the admin can curate (Admin → Marketing → Homepage sections).
 * Each section is either "auto" (the built-in rule, exactly as before) or "manual" (the admin's own
 * picks, in their order). Stored in `settings` as JSON: home_occasion / home_best / home_bridal =
 * {"mode":"auto|manual","ids":[…]}. The picks are kept while "auto" is on, so switching back is one click.
 * The "Watch it move" row (home_videos, Admin → Homepage sections → Videos) is at the end of this file.
 * Used by home/index.php, admin/homepage/index.php and admin/homepage/videos.php.
 */

const HOME_SECTIONS = [
    'occasion' => ['title' => 'Where are you wearing it?', 'kind' => 'category', 'max' => 5],
    'best'     => ['title' => 'House Favourites',          'kind' => 'product',  'max' => 8],
    'bridal'   => ['title' => 'The Wedding Trunk',         'kind' => 'product',  'max' => 3],
];

/** ['mode' => 'auto'|'manual', 'ids' => [int, …]] for a section. */
function home_section(string $key): array {
    $v   = json_decode((string)get_setting('home_' . $key, ''), true);
    $v   = is_array($v) ? $v : [];
    $ids = array_values(array_unique(array_filter(array_map('intval', (array)($v['ids'] ?? [])))));
    return [
        'mode' => ($v['mode'] ?? '') === 'manual' ? 'manual' : 'auto',
        'ids'  => array_slice($ids, 0, HOME_SECTIONS[$key]['max'] ?? 8),
    ];
}

function save_home_section(string $key, string $mode, array $ids): void {
    $ids = array_values(array_unique(array_filter(array_map('intval', $ids))));
    $ids = array_slice($ids, 0, HOME_SECTIONS[$key]['max'] ?? 8);
    set_setting('home_' . $key, json_encode(['mode' => $mode === 'manual' ? 'manual' : 'auto', 'ids' => $ids]), 'json', 'homepage');
}

/** Hand-picked products that are live on the store, in the admin's order. */
function home_live_picks(array $ids): array {
    return array_values(array_filter(products_by_ids($ids), fn($p) => ($p['status'] ?? '') === 'active'));
}

/* ---- House Favourites ---- */

/** Automatic: sarees marked Featured (latest change first); with fewer than 4 Featured, the 8 highest-priced. */
function home_best_auto(): array {
    $best = fetch_products("WHERE p.status='active' AND p.is_featured=1 ORDER BY p.updated_at DESC", [], 8);
    if (count($best) < 4) {
        $best = fetch_products("WHERE p.status='active' ORDER BY p.selling_price DESC", [], 8);
    }
    return $best;
}

/** What the homepage shows: the admin's live picks, or the automatic list. */
function home_best_products(): array {
    $s = home_section('best');
    if ($s['mode'] === 'manual' && ($picks = home_live_picks($s['ids']))) {
        return $picks;
    }
    return home_best_auto();
}

/* ---- The Wedding Trunk (three photos) ---- */

/** Automatic: Featured sarees first, then Wedding Sarees, newest first ($skip = product ids already shown). */
function home_bridal_auto(int $limit = 3, array $skip = []): array {
    if ($limit < 1) { return []; }
    $skip = array_values(array_filter(array_map('intval', $skip)));
    $not  = $skip ? ' AND p.id NOT IN (' . implode(',', array_fill(0, count($skip), '?')) . ')' : '';
    try {
        return fetch_products("WHERE p.status='active' AND (c.slug = 'wedding-sarees' OR p.is_featured = 1)$not ORDER BY p.is_featured DESC, p.created_at DESC", $skip, $limit);
    } catch (Throwable $e) {
        return [];
    }
}

/** The admin's live picks first; any empty places are filled automatically so there are always three photos. */
function home_bridal_products(): array {
    $s     = home_section('bridal');
    $picks = $s['mode'] === 'manual' ? array_slice(home_live_picks($s['ids']), 0, 3) : [];
    return array_merge($picks, home_bridal_auto(3 - count($picks), array_column($picks, 'id')));
}

/* ---- Where are you wearing it? (up to 5 rows, in order) ---- */

/** The built-in rows: [title, small line, category slug, colour]. Each shows that category's photo. */
function home_occasion_default(): array {
    return [
        ['At the wedding',   'For the bride and her side of the family', 'wedding-sarees',  'maroon'],
        ['At the puja',      'Banarasis that come out every festival',   'banarasi-sarees', 'gold'],
        ['Out for dinner',   'Party sarees that move with you',          'party-wear',      'plum'],
        ['At a reception',   'Pure silk, front-row ready',               'silk-sarees',     'rose'],
        ['On a Tuesday',     'Light cottons for ordinary days',          'daily-wear',      'sage'],
    ];
}

/**
 * Tiles to show. $cats = the live top-level categories (with product_count), as the homepage loads them.
 * Hand-picked tiles use the category's name, its short description (or how many sarees it has) and its photo.
 */
function home_occasion_tiles(array $cats): array {
    $s = home_section('occasion');
    if ($s['mode'] === 'manual') {
        $byId = [];
        foreach ($cats as $c) { $byId[(int)$c['id']] = $c; }
        $tones = ['maroon', 'gold', 'plum', 'rose', 'sage'];
        $tiles = [];
        foreach ($s['ids'] as $id) {
            if (!isset($byId[$id])) { continue; }                        // hidden or deleted since
            $c    = $byId[$id];
            $desc = trim((string)($c['description'] ?? ''));
            $n    = (int)($c['product_count'] ?? 0);
            $line = $desc !== '' ? mb_strimwidth($desc, 0, 60, '…') : ($n > 0 ? $n . ' saree' . ($n === 1 ? '' : 's') : 'Explore the collection');
            $tiles[] = [$c['name'], $line, $c['slug'], $tones[count($tiles) % count($tones)]];
        }
        if ($tiles) { return $tiles; }
    }
    return home_occasion_default();
}

/* ---- Watch it move (short saree videos with a Shop button; Admin → Homepage sections → Videos) ---- */

const VIDEO_MAX         = 10;          // videos in the homepage row
const VIDEO_MAX_MB      = 25;          // largest file the server keeps (the admin's browser makes them ~2–6 MB first)
const VIDEO_MAX_SECONDS = 60;          // longer videos are cut to their first minute while they are compressed
const VIDEO_POSTER_MAX  = 720;         // cover picture shown until the video starts (cards are ~240 px wide)
const VIDEO_DIR         = 'assets/uploads/videos/';

/** One video with every field present and sane. */
function home_video_clean(array $v): array {
    return [
        'id'      => preg_replace('/[^a-z0-9]/', '', strtolower((string)($v['id'] ?? ''))) ?: bin2hex(random_bytes(4)),
        'video'   => video_rel_path((string)($v['video'] ?? '')),
        'poster'  => video_rel_path((string)($v['poster'] ?? '')),
        'product' => (int)($v['product'] ?? 0),
        'link'    => video_link_clean((string)($v['link'] ?? '')),
        'sound'   => !empty($v['sound']),
        'size'    => max(0, (int)($v['size'] ?? 0)),
    ];
}

/** Only files inside assets/uploads/videos/ are ever used (or deleted). */
function video_rel_path(string $p): string {
    $p = trim($p);
    return ($p !== '' && strpos($p, VIDEO_DIR) === 0 && strpos($p, '..') === false) ? $p : '';
}

/** A link to the same video elsewhere (Instagram reel, Facebook, YouTube …): http(s) only, else ''. */
function video_link_clean(string $url): string {
    $url = trim($url);
    if ($url === '') { return ''; }
    if (!preg_match('#^https?://#i', $url)) { $url = 'https://' . ltrim($url, '/'); }
    return (filter_var($url, FILTER_VALIDATE_URL) && preg_match('#^https?://[^/\s]+\.[^/\s]+#i', $url)) ? mb_substr($url, 0, 500) : '';
}

/** Which icon a link gets: instagram | facebook | youtube | link. */
function video_link_kind(string $url): string {
    $host = strtolower((string)parse_url($url, PHP_URL_HOST));
    $host = preg_replace('/^(www|m|web)\./', '', $host);
    if ($host === 'instagram.com' || $host === 'instagr.am') { return 'instagram'; }
    if (in_array($host, ['facebook.com', 'fb.watch', 'fb.com'], true)) { return 'facebook'; }
    if (in_array($host, ['youtube.com', 'youtu.be'], true)) { return 'youtube'; }
    return 'link';
}

function video_link_label(string $kind): string {
    return ['instagram' => 'Instagram', 'facebook' => 'Facebook', 'youtube' => 'YouTube'][$kind] ?? 'the original post';
}

/** Small round icon for the link (inline SVG, currentColor). */
function video_link_icon(string $kind): string {
    switch ($kind) {
        case 'instagram':
            return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="3" width="18" height="18" rx="5"/><circle cx="12" cy="12" r="4.2"/><circle cx="17.4" cy="6.6" r=".6" fill="currentColor"/></svg>';
        case 'facebook':
            return '<svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M13.5 21v-7.6h2.6l.4-3h-3V8.5c0-.9.3-1.5 1.6-1.5h1.6V4.3c-.3 0-1.2-.1-2.3-.1-2.3 0-3.9 1.4-3.9 4v2.2H7.9v3h2.6V21h3Z"/></svg>';
        case 'youtube':
            return '<svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M21.6 7.2a2.5 2.5 0 0 0-1.8-1.8C18.2 5 12 5 12 5s-6.2 0-7.8.4A2.5 2.5 0 0 0 2.4 7.2C2 8.8 2 12 2 12s0 3.2.4 4.8a2.5 2.5 0 0 0 1.8 1.8C5.8 19 12 19 12 19s6.2 0 7.8-.4a2.5 2.5 0 0 0 1.8-1.8c.4-1.6.4-4.8.4-4.8s0-3.2-.4-4.8ZM10 15V9l5.2 3L10 15Z"/></svg>';
    }
    return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M14 4h6v6"/><path d="M20 4 11 13"/><path d="M18 14v5a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1V7a1 1 0 0 1 1-1h5"/></svg>';
}

/** Every saved video, in the admin's order (the admin page). */
function home_videos_all(): array {
    $v = json_decode((string)get_setting('home_videos', ''), true);
    $list = is_array($v) && isset($v['videos']) && is_array($v['videos']) ? $v['videos'] : [];
    return array_values(array_filter(array_map('home_video_clean', $list), fn($x) => $x['video'] !== ''));
}

function save_home_videos(array $videos): void {
    $videos = array_slice(array_values(array_map('home_video_clean', $videos)), 0, VIDEO_MAX);
    set_setting('home_videos', json_encode(['videos' => $videos], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), 'json', 'homepage');
}

/**
 * What the homepage shows: videos whose file is there and whose saree is on the store
 * (active or sold out — the product page then offers "Notify me"). Each gets its product row as 'p'.
 */
function home_videos(): array {
    $all = home_videos_all();
    if (!$all) { return []; }
    $products = [];
    foreach (products_by_ids(array_column($all, 'product')) as $p) { $products[(int)$p['id']] = $p; }
    $out = [];
    foreach ($all as $v) {
        $p = $products[$v['product']] ?? null;
        if (!$p || !in_array($p['status'] ?? '', ['active', 'out_of_stock'], true)) { continue; }   // hidden / deleted saree
        if (!is_file(ROOT_PATH . '/' . $v['video'])) { continue; }
        $v['p'] = $p;
        $out[] = $v;
    }
    return $out;
}

/** Delete an uploaded video or cover picture (only ever inside assets/uploads/videos/). */
function drop_video_file(string $p): void {
    $p = video_rel_path($p);
    if ($p !== '' && is_file(ROOT_PATH . '/' . $p)) { @unlink(ROOT_PATH . '/' . $p); }
}

/* ---- The hero: the cloth that flows through the doorway takes the colour of the saree shown ---- */

/** A deep silk colour for a saree, from the first colour word in its colour / name ("Dusty Rose", "Teal & Navy"…). */
function saree_tone(string $text): string {
    static $tones = [
        'dusty rose' => '#A8566F', 'rose pink' => '#BC4C72', 'baby pink' => '#C9718A', 'hot pink' => '#B8195F', 'sea green' => '#2E7F78', 'sky blue' => '#4C84AD',
        'powder blue' => '#5E86AB', 'pastel gold' => '#B98B3E', 'black' => '#2C242C', 'magenta' => '#A9125B', 'rani' => '#B0135F', 'fuchsia' => '#B0135F', 'crimson' => '#9C1531',
        'maroon' => '#6E1426', 'wine' => '#5E1830', 'red' => '#A81B26', 'rust' => '#A0451F', 'orange' => '#C4601B', 'peach' => '#CF8468', 'coral' => '#C75B4C',
        'mango' => '#CC8A14', 'mustard' => '#B98416', 'lemon' => '#C2A32B', 'yellow' => '#CC9418', 'gold' => '#B98B3E', 'beige' => '#B39A78', 'cream' => '#C9B48E',
        'ivory' => '#C9B48E', 'white' => '#CDBFA8', 'brown' => '#6E4630', 'olive' => '#6C6A2C', 'sage' => '#6F8A68', 'mint' => '#4F9A82', 'emerald' => '#0F6B4C',
        'bottle' => '#14513B', 'green' => '#2B7350', 'teal' => '#17676B', 'turquoise' => '#1C8488', 'peacock' => '#0F6477', 'navy' => '#202F63', 'blue' => '#2A4F8F',
        'grey' => '#77727C', 'gray' => '#77727C', 'silver' => '#8C8790', 'lilac' => '#8E6FA8', 'lavender' => '#8B78B4', 'mauve' => '#8E5E7E', 'violet' => '#5E3A8A',
        'purple' => '#5B2A78', 'plum' => '#5C2450', 'blush' => '#C27C86', 'pink' => '#BE4674', 'rose' => '#B24A68',
    ];
    $text = mb_strtolower($text);
    $best = null; $at = PHP_INT_MAX;
    foreach ($tones as $word => $hex) {
        if (preg_match('/\b' . $word . '\b/', $text, $m, PREG_OFFSET_CAPTURE) && $m[0][1] < $at) { $at = $m[0][1]; $best = $hex; }
    }
    return $best ?? '#4A1E40';
}
