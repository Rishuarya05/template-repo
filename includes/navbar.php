<?php
/**
 * Global header.
 * A page may set before including header.php:
 *   $header_variant : 'default' (hamburger+centered logo) | 'back' | 'title'
 *   $header_title   : title text for the 'title' variant (e.g. "All Sarees")
 *   $header_note    : right-side plain label (e.g. "Secure Checkout")
 *   $header_search  : bool — show prominent search bar under the header (phones)
 *   $active_nav     : home | shop | wishlist | cart | account | orders
 *
 * Phones: one compact row (back · store name) + the bottom tab bar; no search icon (owner's choice: the homepage and the Search page have their own search bar).
 * Desktop: utility bar · one row: store name | menu (with the "Sarees" mega menu) | search + icons.
 */
if (!defined('ROOT_PATH')) { require_once __DIR__ . '/../config/config.php'; }

$header_variant = $header_variant ?? 'default';
$header_title   = $header_title ?? '';
$header_note    = $header_note ?? '';
$header_search  = $header_search ?? false;
$active_nav     = $active_nav ?? '';

// Mega-menu data (tolerant of an empty catalogue)
$mm_cats = $mm_fabrics = $mm_occasions = [];
try {
    $mm_cats      = db()->query("SELECT name, slug, image_url FROM categories WHERE status='active' AND parent_id IS NULL ORDER BY sort_order, id LIMIT 8")->fetchAll();
    $mm_fabrics   = array_slice(product_distinct('fabric'), 0, 8);
    $mm_occasions = array_slice(product_distinct('occasion'), 0, 8);
} catch (Throwable $e) { /* catalogue not ready */ }
$mm_prices = [
    'Under ₹2,000'        => 'products/?max=2000',
    '₹2,000 – ₹5,000'     => 'products/?min=2000&max=5000',
    '₹5,000 – ₹10,000'    => 'products/?min=5000&max=10000',
    'Above ₹10,000'       => 'products/?min=10000',
];
$freeShip = (int)get_setting('free_shipping_above', 1499);

$ico = [
    'search' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.2-3.2"/></svg>',
    'heart'  => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"><path d="M12 20.5s-7.5-4.6-9.3-9.1C1.5 8.2 3.4 4.5 7 4.5c2.1 0 3.6 1.1 5 3 1.4-1.9 2.9-3 5-3 3.6 0 5.5 3.7 4.3 6.9-1.8 4.5-9.3 9.1-9.3 9.1Z"/></svg>',
    'bag'    => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M6 8h12l-1 12H7L6 8Z"/><path d="M9 8V6.5a3 3 0 0 1 6 0V8"/></svg>',
    'user'   => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><circle cx="12" cy="8" r="3.4"/><path d="M5.5 19a6.5 6.5 0 0 1 13 0"/></svg>',
    'chev'   => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>',
];
$lotus = lx_lotus();
?>
<!-- Desktop utility bar (scrolls away with the page; outside the sticky header so the header never changes height) -->
<div class="util-bar">
    <div class="container util-inner">
        <span class="util-note" data-lines>
            <span class="on">Free shipping above <?= money($freeShip) ?><?php if (cod_enabled()): ?> &nbsp;·&nbsp; Cash on Delivery across India<?php endif; ?></span>
            <span>Easy returns within <?= (int)return_window_days() ?> days of delivery</span>
            <span>Every saree checked by hand before it is packed</span>
        </span>
        <nav class="util-links" aria-label="Help">
            <a href="<?= url('orders/track-order.php') ?>">Track Order</a>
            <a href="<?= url('legal/contact.php') ?>">Contact</a>
            <?php if (whatsapp_configured()): // help number from Admin → Settings → Website ?>
                <a class="util-wa" href="<?= e(whatsapp_link('Hello ' . store_name() . ', I need help.')) ?>" target="_blank" rel="noopener" title="Chat on WhatsApp"><?= wa_icon_svg('') ?> WhatsApp</a>
            <?php endif; ?>
            <a href="<?= url('legal/return-refund-policy.php') ?>">Returns</a>
            <?php if (is_logged_in()): ?>
                <a href="<?= url('profile/') ?>">My Account</a>
            <?php else: ?>
                <a href="<?= url('profile/login.php') ?>">Sign in</a>
            <?php endif; ?>
        </nav>
    </div>
</div>

<header class="site-header" data-smart-header>
    <div class="container header-main">
        <!-- LEFT -->
        <div class="header-left">
            <?php if ($header_variant === 'back' || $header_variant === 'title'): ?>
                <button class="icon-btn mobile-only" type="button" aria-label="Go back"
                        onclick="history.length&gt;1?history.back():location.href='<?= url('') ?>'">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="m15 5-7 7 7 7"/></svg>
                </button>
            <?php endif; // no hamburger: phones use the bottom bar (Home / Categories / Wishlist / Cart / Profile), desktop the header menu ?>
            <?php if ($header_variant === 'title'): ?>
                <span class="header-title mobile-only"><?= e($header_title) ?></span>
            <?php endif; ?>
        </div>

        <!-- Store name (phones hide it on the 'title' variant, which shows the page title instead) -->
        <a class="brand-center<?= $header_variant === 'title' ? ' desk-only' : '' ?>" href="<?= url('') ?>" aria-label="<?= e(store_name()) ?> home">
            <span class="lotus"><?= $lotus ?></span>
            <span class="mark<?= ($nl = mb_strlen(store_name())) > 18 ? ' is-long' : ($nl > 9 ? ' is-mid' : '') ?>"><?= e(store_name()) ?></span>
        </a>

        <!-- DESKTOP NAVIGATION ROW -->
        <nav class="desktop-nav nav-row" aria-label="Primary">
            <div class="nav-inner">
                <a href="<?= url('') ?>" class="nav-lo<?= $active_nav === 'home' ? ' active' : '' ?>">Home</a>
                <div class="mega-wrap">
                    <a href="<?= url('products/') ?>" class="mega-trigger<?= $active_nav === 'shop' ? ' active' : '' ?>" aria-haspopup="true" aria-expanded="false">Sarees <?= $ico['chev'] ?></a>
                    <div class="mega" role="region" aria-label="Shop menu">
                        <div class="container mega-inner">
                            <div class="mega-col">
                                <h4>Kinds of saree</h4>
                                <a href="<?= url('products/') ?>">All Sarees</a>
                                <?php foreach ($mm_cats as $c): ?>
                                    <a href="<?= url('products/?category=' . rawurlencode($c['slug'])) ?>"><?= e($c['name']) ?></a>
                                <?php endforeach; ?>
                            </div>
                            <?php if ($mm_fabrics): ?>
                            <div class="mega-col">
                                <h4>By Fabric</h4>
                                <?php foreach ($mm_fabrics as $f): ?><a href="<?= url('products/?fabric=' . rawurlencode($f)) ?>"><?= e($f) ?></a><?php endforeach; ?>
                            </div>
                            <?php endif; ?>
                            <div class="mega-col">
                                <h4>By Occasion</h4>
                                <?php if ($mm_occasions): foreach ($mm_occasions as $o): ?>
                                    <a href="<?= url('products/?occasion=' . rawurlencode($o)) ?>"><?= e($o) ?></a>
                                <?php endforeach; else: ?>
                                    <a href="<?= url('products/?category=wedding-sarees') ?>">Wedding</a>
                                    <a href="<?= url('products/?category=party-wear') ?>">Party &amp; Festive</a>
                                    <a href="<?= url('products/?category=daily-wear') ?>">Daily wear</a>
                                <?php endif; ?>
                            </div>
                            <div class="mega-col">
                                <h4>By Price</h4>
                                <?php foreach ($mm_prices as $label => $path): ?><a href="<?= url($path) ?>"><?= e($label) ?></a><?php endforeach; ?>
                                <a href="<?= url('products/?sort=price_high') ?>">Highest price first</a>
                            </div>
                            <a class="mega-feature" href="<?= url('products/?category=wedding-sarees') ?>">
                                <?= lx_mandala('mega-buta') ?>
                                <span class="mf-title">The Wedding Trunk</span>
                                <span class="mf-cta">Silks for the bride, her mother and every aunt in the front row</span>
                            </a>
                        </div>
                    </div>
                </div>
                <a href="<?= url('products/?sort=latest') ?>">Just In</a>
                <a href="<?= url('products/?category=wedding-sarees') ?>">Wedding</a>
                <a href="<?= url('products/?category=banarasi-sarees') ?>" class="nav-lo">Banarasi</a>
                <a href="<?= url('products/?sort=best') ?>">House Favourites</a>
                <a href="<?= url('legal/about.php') ?>">Our Story</a>
            </div>
        </nav>

        <!-- RIGHT -->
        <div class="header-right">
            <form class="desk-search" action="<?= url('search/') ?>" method="get" role="search">
                <?= $ico['search'] ?>
                <input type="search" name="q" placeholder="Search sarees…" aria-label="Search sarees" autocomplete="off" data-suggest>
            </form>
            <?php if ($header_note !== ''): ?>
                <span class="header-note">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><rect x="5" y="11" width="14" height="10" rx="2"/><path d="M8 11V8a4 4 0 0 1 8 0v3"/></svg>
                    <?= e($header_note) ?>
                </span>
            <?php else: ?>
                <a class="icon-btn" href="<?= url('wishlist/') ?>" aria-label="Wishlist"><?= $ico['heart'] ?><span class="badge-count wishlist-count">0</span></a>
                <a class="icon-btn" href="<?= url('cart/') ?>" aria-label="Cart"><?= $ico['bag'] ?><span class="badge-count cart-count">0</span></a>
                <a class="icon-btn account-desktop" href="<?= url('profile/') ?>" aria-label="Account"><?= $ico['user'] ?></a>
            <?php endif; ?>
        </div>
    </div>
</header>

<?php if ($header_search): ?>
<div class="header-search">
    <div class="container">
        <form class="search-field" action="<?= url('search/') ?>" method="get" role="search" data-suggest-form>
            <?= $ico['search'] ?>
            <input type="search" name="q" placeholder="Search silk, Banarasi, wedding, under 3000…" aria-label="Search for sarees" autocomplete="off" data-suggest>
        </form>
    </div>
</div>
<?php endif; ?>
