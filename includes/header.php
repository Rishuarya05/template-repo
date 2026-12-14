<?php
/**
 * Page <head> + opening layout.
 * A page may define before including:
 *   $page_title, $page_desc, $page_css (array of URLs), $body_class, $active_nav
 */
if (!defined('ROOT_PATH')) {
    require_once __DIR__ . '/../config/config.php';
}
$page_title = $page_title ?? SITE_NAME . ' — ' . SITE_TAGLINE;
$page_desc  = $page_desc ?? store_name() . ' — premium handpicked sarees. Silk, Banarasi, Wedding, Party & Daily wear.';
$page_css   = $page_css ?? [];
$body_class = $body_class ?? '';
$active_nav = $active_nav ?? '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, minimum-scale=1, maximum-scale=1, user-scalable=no, viewport-fit=cover">
    <script src="<?= asset('js/no-zoom.js') ?>" defer></script>
    <meta name="theme-color" content="#0E3B2E">
    <meta name="description" content="<?= e($page_desc) ?>">
    <meta name="csrf" content="<?= e(csrf_token()) ?>">
    <script>/* attach the CSRF token to every same-site POST made by the store's scripts */(function(){var m=document.querySelector('meta[name="csrf"]');if(!m||!window.fetch)return;var tok=m.content,f=window.fetch;window.fetch=function(u,o){try{o=o||{};var meth=String(o.method||'GET').toUpperCase(),s=typeof u==='string'?u:(u&&u.url)||'';if(meth==='POST'&&(s.charAt(0)==='/'||s.indexOf(location.origin)===0)){var h=new Headers(o.headers||{});if(!h.has('X-CSRF-Token'))h.set('X-CSRF-Token',tok);o.headers=h;}}catch(e){}return f.call(this,u,o);};})();</script>
    <title><?= e($page_title) ?></title>
<?php
    // Share previews + canonical URL. Pages may set $page_image (absolute URL), $page_type, $page_jsonld, $page_noindex.
    $ag_reqPath   = strtok($_SERVER['REQUEST_URI'] ?? '/', '?');
    $ag_query     = [];
    foreach (['id', 'category', 'q'] as $k) { if (isset($_GET[$k]) && $_GET[$k] !== '') { $ag_query[$k] = $_GET[$k]; } }
    $ag_scheme    = APP_HTTPS ? 'https' : 'http';
    // Share image: the page's own photo, else the brand card (WhatsApp / Facebook can't show SVG images)
    if (empty($page_image) || preg_match('/\.svg(\?|$)/i', (string)$page_image)) { $page_image = abs_url('assets/images/og-default.png'); }
    $ag_canonical = $ag_scheme . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost') . $ag_reqPath . ($ag_query ? '?' . http_build_query($ag_query) : '');
    $ag_private   = (bool)preg_match('#/(cart|checkout|payment|profile|orders|wishlist)/#', $ag_reqPath) || !empty($page_noindex) || http_response_code() === 404;
?>
    <link rel="canonical" href="<?= e($ag_canonical) ?>">
<?php if ($ag_private): ?>
    <meta name="robots" content="noindex, follow">
<?php endif; ?>
    <meta property="og:site_name" content="<?= e(store_name()) ?>">
    <meta property="og:type" content="<?= e($page_type ?? 'website') ?>">
    <meta property="og:title" content="<?= e($page_title) ?>">
    <meta property="og:description" content="<?= e($page_desc) ?>">
    <meta property="og:url" content="<?= e($ag_canonical) ?>">
<?php if (!empty($page_image)): ?>
    <meta property="og:image" content="<?= e($page_image) ?>">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:image" content="<?= e($page_image) ?>">
<?php else: ?>
    <meta name="twitter:card" content="summary">
<?php endif; ?>
    <meta name="twitter:title" content="<?= e($page_title) ?>">
    <meta name="twitter:description" content="<?= e($page_desc) ?>">
    <link rel="icon" href="<?= asset('images/favicon.svg') ?>" type="image/svg+xml">
    <link rel="icon" href="<?= asset('images/icon-32.png') ?>" type="image/png" sizes="32x32">
    <link rel="apple-touch-icon" href="<?= asset('images/icon-180.png') ?>" sizes="180x180">
    <link rel="manifest" href="<?= url('manifest.php') ?>">
<?php if (!empty($page_jsonld)): ?>
    <script type="application/ld+json"><?= json_encode($page_jsonld, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?></script>
<?php endif; ?>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <?php /* loaded without blocking the page: a slow font server must never keep the store blank */ ?>
    <link href="https://fonts.googleapis.com/css2?family=Anek+Latin:wdth,wght@75..125,300..700&family=Rozha+One&display=swap" rel="stylesheet" media="print" onload="this.media='all'">
    <noscript><link href="https://fonts.googleapis.com/css2?family=Anek+Latin:wdth,wght@75..125,300..700&family=Rozha+One&display=swap" rel="stylesheet"></noscript>

    <link rel="stylesheet" href="<?= asset('css/main.css') ?>">
    <link rel="stylesheet" href="<?= asset('css/components.css') ?>">
    <?php foreach ($page_css as $css): ?>
        <link rel="stylesheet" href="<?= e(with_version($css)) ?>">
    <?php endforeach; ?>
    <link rel="stylesheet" href="<?= asset('css/lux.css') ?>">
    <link rel="stylesheet" href="<?= asset('css/couture.css') ?>">
    <link rel="stylesheet" href="<?= asset('css/mobile.css') ?>">

    <script>
        document.documentElement.classList.add('js');
        window.AG_BASE = "<?= e(rtrim(BASE_URL, '/')) ?>";
        window.AG_STORE = <?= json_encode(store_name(), JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) ?>;
        try { if (sessionStorage.getItem('xy_intro')) { document.documentElement.classList.add('no-intro'); }<?= ($active_nav ?? '') !== 'home' ? " else { sessionStorage.setItem('xy_intro', '1'); }" : '' ?> } catch (e) {}
    </script>
</head>
<body class="<?= e($body_class) ?>"
      data-auth="<?= is_logged_in() ? '1' : '0' ?>"
      data-cart-count="<?= cart_count() ?>"
      data-wish-count="<?= wishlist_count() ?>"
<?php if (is_logged_in()): $ag_mirror = account_mirror(); ?>
      data-mirror-cart="<?= e(json_encode($ag_mirror['cart'])) ?>"
      data-mirror-wish="<?= e(json_encode($ag_mirror['wish'])) ?>"
<?php endif; ?>
      data-active="<?= e($active_nav) ?>">

<?php if (($active_nav ?? '') === 'home'): /* welcome screen: woven strips that part; only when a visit starts on the homepage, never in front of a product or checkout */ ?>
<div class="lx-intro" aria-hidden="true" onpointerdown="this.classList.add('done')">
    <div class="wv"><?= str_repeat('<i></i>', 8) ?></div>
    <div class="lx-intro-mark"><?= lx_lotus('lx-intro-buta') ?><span><?= e(store_name()) ?></span></div>
</div>
<?php endif; ?>

<?php include __DIR__ . '/navbar.php'; ?>

<main class="site-main">
