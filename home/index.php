<?php
/** Home Page */
require_once __DIR__ . '/../config/config.php';
require_once ROOT_PATH . '/includes/home-sections.php';   // House Favourites / occasions / wedding trunk: automatic or hand-picked

// ---- Data ----
$cats = db()->query(
    "SELECT c.*, (SELECT COUNT(*) FROM products p WHERE p.category_id = c.id AND p.status IN ('active','out_of_stock')) AS product_count
       FROM categories c WHERE c.status = 'active' AND c.parent_id IS NULL ORDER BY c.sort_order, c.id"
)->fetchAll();

$arrivals = fetch_products("WHERE p.status='active' ORDER BY p.created_at DESC, p.id DESC", [], 8);   // one row that scrolls sideways

$best = home_best_products();   // Admin → Homepage sections (automatic: Featured sarees)

// Hero slider — active top banners (none = the built-in hero: a flowing saree behind a ring of real sarees)
$bannerLive  = "status='active' AND (starts_at IS NULL OR starts_at <= NOW()) AND (ends_at IS NULL OR ends_at > NOW())";
$heroBanners = db()->query("SELECT * FROM banners WHERE $bannerLive AND position='home_top' ORDER BY sort_order, id LIMIT 5")->fetchAll();
$heroBuiltIn = !$heroBanners;
if ($heroBuiltIn) {
    $heroBanners = [[
        'title'    => 'Six yards, chosen well.',
        'subtitle' => 'Silks, Banarasis and everyday cottons, picked one at a time and checked before they reach you.',
        'image_url'=> '',
        'redirect_url' => url('products/'),
    ]];
}

$offer = db()->query("SELECT * FROM banners WHERE $bannerLive AND position='home_middle' ORDER BY sort_order, id LIMIT 1")->fetch();

// The offer band advertises a real, currently valid promo code (newest first) — never a hardcoded one.
$offerCoupon = db()->query(
    "SELECT * FROM coupons WHERE status='active' AND (starts_at IS NULL OR starts_at <= NOW()) AND (ends_at IS NULL OR ends_at > NOW())
        AND (usage_limit IS NULL OR used_count < usage_limit) ORDER BY id DESC LIMIT 1"
)->fetch();

$freeShipAbove = (int)get_setting('free_shipping_above', 1499);

// Watch it move: short saree videos, each with a Shop button (Admin → Homepage sections → Watch it move).
// No videos = section hidden; a video whose saree is hidden is skipped.
$videos = home_videos();

// Where are you wearing it? (shows the category photo once one is uploaded).
// Admin → Homepage sections: the built-in five rows, or categories the admin picks.
$catBySlug = [];
foreach ($cats as $c) { $catBySlug[$c['slug']] = $c; }
$occasions = home_occasion_tiles($cats);

// The wedding trunk: three photos, the admin's picks topped up with Featured / wedding sarees
$bridal = home_bridal_products();

// What they wore, what they said — real, approved 4–5★ reviews only (section hidden when there are none)
$patrons = [];
try {
    $patrons = db()->query(
        "SELECT r.rating, r.title, r.body, r.order_id, u.full_name, p.name AS product_name, p.id AS product_id
           FROM product_reviews r JOIN users u ON u.id = r.user_id JOIN products p ON p.id = r.product_id
          WHERE r.status = 'approved' AND r.rating >= 4 ORDER BY r.created_at DESC LIMIT 8"
    )->fetchAll();
} catch (Throwable $e) { $patrons = []; }

// Photos for the built-in hero (and the occasion rows while a category has no photo): real sarees from the catalogue
$heroPhotos = [];
foreach (fetch_products("WHERE p.status='active' ORDER BY p.is_featured DESC, p.id DESC", [], 18) as $hp) {
    if (trim((string)($hp['primary_image'] ?? '')) !== '') { $heroPhotos[] = [image_url($hp['primary_image'], $hp['name'], (int)$hp['id']), (int)$hp['id'], $hp['name'], $hp['selling_price'], saree_tone((string)($hp['color'] ?? '') . ' ' . $hp['name'])]; }
}

// open on the richest colour of the six
$rich = [];
foreach (array_slice($heroPhotos, 0, 6) as $k => $hp) { $rgb = sscanf($hp[4], '#%02x%02x%02x'); $rich[$k] = max($rgb) - min($rgb); }
if ($rich) { $k = array_search(max($rich), $rich, true); array_unshift($heroPhotos, array_splice($heroPhotos, $k, 1)[0]); }

$page_title    = store_name() . ' | Handpicked sarees online';
$page_desc     = 'Shop handpicked premium sarees online — pure silk, Banarasi, Kanjeevaram, wedding, party and everyday sarees. Free shipping above ' . money($freeShipAbove) . ', secure online payment and easy returns across India.';
// Tells Google who the store is and that it has a search box
$biz = business_info();
$page_jsonld = [
    '@context' => 'https://schema.org',
    '@graph'   => array_values(array_filter([
        ['@type' => 'OnlineStore', '@id' => abs_url('') . '#store', 'name' => $biz['brand'], 'legalName' => $biz['legal_name'] ?: null,
         'url' => abs_url(''), 'logo' => abs_url('assets/images/icon-512.png'), 'image' => abs_url('assets/images/og-default.png'),
         'email' => $biz['email'] ?: null, 'telephone' => $biz['phone'] ?: null,
         'address' => $biz['address'] ? ['@type' => 'PostalAddress', 'streetAddress' => $biz['address'], 'addressCountry' => 'IN'] : null,
         'sameAs' => array_values(array_filter([get_setting('instagram_url', ''), get_setting('facebook_url', ''), get_setting('youtube_url', ''), get_setting('pinterest_url', '')]))],
        ['@type' => 'WebSite', 'name' => $biz['brand'], 'url' => abs_url(''),
         'potentialAction' => ['@type' => 'SearchAction', 'target' => abs_url('search/') . '?q={search_term_string}', 'query-input' => 'required name=search_term_string']],
    ])),
];
// drop empty fields so Google doesn't see nulls
$page_jsonld['@graph'][0] = array_filter($page_jsonld['@graph'][0], fn($v) => $v !== null && $v !== []);
$page_css      = [asset('css/home.css')];
$body_class    = 'page-home';
$page_js       = [asset('js/pleats.js'), asset('js/cloth.js'), asset('js/home.js')];
$active_nav    = 'home';
$header_search = true;
require_once __DIR__ . '/../includes/header.php';
?>

<!-- Announcement line (phones; on desktop the bar above the header says it) -->
<p class="announce mobile-only">Free shipping above <?= money($freeShipAbove) ?> · <?= (int)return_window_days() ?>-day returns</p>

<!-- Hero: banner slides (Admin → Banners), or the built-in one: a length of saree flows across the page and a ring of sarees turns in front of it -->
<section class="hero2<?= $heroBuiltIn ? ' hero2--built' : '' ?>" aria-label="Featured" data-hero>
    <div class="hero-track">
        <?php foreach ($heroBanners as $i => $b):
            $hasImg = trim((string)($b['image_url'] ?? '')) !== '' && strpos((string)$b['image_url'], 'placeholder.php') === false;
            $himg = $hasImg ? image_url($b['image_url'], store_name() . ' Saree', $i + 1) : '';
            $hlink = link_href($b['redirect_url'] ?? '');
        ?>
        <?php if ($hasImg): ?>
        <div class="hero-slide<?= $i === 0 ? ' active' : '' ?>">
            <div class="hero-bg" style="background-image:url('<?= e($himg) ?>')"></div>
            <div class="hero-inner">
                <div class="hero-copy">
                    <h1 class="hero-h1"><?= e($b['title'] ?? 'Six yards, chosen well.') ?></h1>
                    <p class="hero-sub"><?= e($b['subtitle'] ?? 'Silks, Banarasis and everyday cottons, picked one at a time.') ?></p>
                    <div class="hero-ctas">
                        <a href="<?= e($hlink) ?>" class="btn btn-primary btn-lux">Shop sarees</a>
                        <a href="<?= url('products/?category=wedding-sarees') ?>" class="link-more">Shopping for a wedding?</a>
                    </div>
                </div>
            </div>
        </div>
        <?php else: $show = $heroBuiltIn ? array_slice($heroPhotos, 0, 6) : []; $hasRing = count($show) >= 3; ?>
        <div class="hero-slide hero-slide--art<?= $hasRing ? ' has-ring' : '' ?><?= $i === 0 ? ' active' : '' ?>">
            <?php if ($heroBuiltIn): /* the flowing saree; it takes the colour of the one in front (cloth.js) */ ?><canvas class="cloth" data-cloth="<?= e($hasRing ? $show[0][4] : '#4A1E40') ?>" aria-hidden="true"></canvas><?php endif; ?>
            <div class="hero-inner container">
                <div class="hero-copy">
                    <h1 class="hero-h1"><?= e($b['title'] ?? 'Six yards, chosen well.') ?></h1>
                    <p class="hero-sub"><?= e($b['subtitle'] ?? 'Silks, Banarasis and everyday cottons, picked one at a time.') ?></p>
                    <div class="hero-ctas">
                        <a href="<?= e($hlink) ?>" class="btn btn-primary btn-lux">Shop sarees</a>
                        <a href="<?= url('products/?category=wedding-sarees') ?>" class="link-more">Shopping for a wedding?</a>
                    </div>
                </div>
                <?php if ($hasRing): ?>
                <div class="ring" data-ring role="group" aria-label="Sarees to look at">
                    <?php foreach ($show as $k => [$src, $hpId, $hpName, $hpPrice, $hpTone]): ?>
                        <a class="ring-card<?= $k ? '' : ' on' ?>" data-tone="<?= e($hpTone) ?>" href="<?= url('products/product-details.php?id=' . $hpId) ?>" aria-label="<?= e($hpName) ?>, <?= money($hpPrice) ?>" draggable="false"<?= $k ? ' tabindex="-1"' : '' ?>><span class="ring-photo"><img src="<?= e($src) ?>" alt="" draggable="false"<?= $k ? '' : ' fetchpriority="high"' ?>></span></a>
                    <?php endforeach; ?>
                </div>
                <div class="ring-foot">
                    <button type="button" class="ring-go" data-ring-go="-1" aria-label="Previous saree"><svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="m14.5 6-6 6 6 6"/></svg></button>
                    <div class="ring-names">
                        <?php foreach ($show as $k => [$src, $hpId, $hpName, $hpPrice, $hpTone]): ?>
                            <a class="ring-name<?= $k ? '' : ' on' ?>" href="<?= url('products/product-details.php?id=' . $hpId) ?>"<?= $k ? ' tabindex="-1"' : '' ?>><span><?= e($hpName) ?></span><b><?= money($hpPrice) ?></b></a>
                        <?php endforeach; ?>
                        <i class="ring-clock" aria-hidden="true"></i>
                    </div>
                    <button type="button" class="ring-go" data-ring-go="1" aria-label="Next saree"><svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="m9.5 6 6 6-6 6"/></svg></button>
                </div>
                <?php endif; ?>
            </div>
        </div>
        <?php endif; ?>
        <?php endforeach; ?>
    </div>
    <?php if (count($heroBanners) > 1): ?>
        <div class="hero-dots" role="tablist">
            <?php foreach ($heroBanners as $i => $b): ?>
                <button type="button" class="<?= $i === 0 ? 'active' : '' ?>" data-hero-dot="<?= $i ?>" aria-label="Slide <?= $i + 1 ?>"></button>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>

<!-- Why shop here -->
<section class="trust-band">
    <div class="container">
        <div class="trust-strip">
            <div class="trust-item">
                <span class="t-ico"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round"><path d="M1 6h13v10H1zM14 9h4l3 3v4h-7"/><circle cx="5.5" cy="18" r="1.8"/><circle cx="17.5" cy="18" r="1.8"/></svg></span>
                <span class="t-txt"><b>Free Shipping</b><span>On orders above <?= money($freeShipAbove) ?></span></span>
            </div>
            <div class="trust-item">
                <span class="t-ico"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="6" width="20" height="12" rx="2"/><circle cx="12" cy="12" r="2.6"/><path d="M6 10v4M18 10v4"/></svg></span>
                <?php if (cod_enabled()): ?><span class="t-txt"><b>Cash on Delivery</b><span>Pay when it arrives</span></span>
                <?php else: ?><span class="t-txt"><b>Handpicked</b><span>Chosen for weave &amp; drape</span></span><?php endif; ?>
            </div>
            <div class="trust-item">
                <span class="t-ico"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M3 12a9 9 0 1 0 3-6.7L3 8"/><path d="M3 3v5h5"/></svg></span>
                <span class="t-txt"><b>Easy Returns</b><span>Within <?= (int)return_window_days() ?> days of delivery</span></span>
            </div>
            <div class="trust-item">
                <span class="t-ico"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round"><path d="M12 2 4 5v6c0 5 3.5 8 8 11 4.5-3 8-6 8-11V5z"/><path d="m9 12 2 2 4-4"/></svg></span>
                <span class="t-txt"><b>Secure Payments</b><span>UPI, cards and net banking</span></span>
            </div>
        </div>
    </div>
</section>

<?php if ($cats): ?>
<!-- Find your kind of saree: one upright photo per category, in one row -->
<section class="section cat-section">
    <div class="container">
        <div class="section-head-row">
            <h2>Find your kind of saree</h2>
            <a class="link-more" href="<?= url('products/') ?>">All sarees</a>
        </div>
        <div class="kinds" style="--n:<?= min(8, max(6, count($cats))) ?>">
            <?php foreach ($cats as $c):
                $cimg  = trim((string)($c['image_url'] ?? ''));
                $count = (int)$c['product_count']; ?>
                <a class="kind reveal" href="<?= url('products/?category=' . rawurlencode($c['slug'])) ?>">
                    <span class="kind-photo"><?php if ($cimg !== ''): ?><img src="<?= e(image_url($cimg, $c['name'], (int)$c['id'])) ?>" alt="" loading="lazy"><?php else: ?><?= lx_mandala('kind-fan') ?><?php endif; ?></span><?= lx_arch_line('kind-line') ?>
                    <span class="kind-name"><?= e($c['name']) ?></span>
                    <span class="kind-meta"><?= $count > 0 ? $count . ' saree' . ($count === 1 ? '' : 's') : 'Take a look' ?></span>
                </a>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php endif; ?>

<!-- Just Unfolded: the newest sarees in one row -->
<section class="section unfolded" data-rail-box>
    <div class="container">
        <div class="section-head-row">
            <h2>Just Unfolded</h2>
            <span class="head-side"><a class="link-more" href="<?= url('products/?sort=latest') ?>">See everything new</a><?php include __DIR__ . '/../includes/rail-nav.php'; ?></span>
        </div>
        <?php if ($arrivals): ?>
            <div class="new-rail" data-rail>
                <?php foreach ($arrivals as $p) { include __DIR__ . '/../includes/product-card.php'; } ?>
            </div>
        <?php else: ?>
            <div class="empty-state"><p>New sarees are on their way.</p></div>
        <?php endif; ?>
    </div>
</section>

<!-- Where are you wearing it? The photo beside the list changes with the row you point at (and by itself) -->
<section class="section occ-section">
    <div class="container">
        <div class="wear" data-wear>
            <div class="wear-list">
                <h2 class="wear-title">Where are you wearing it?</h2>
                <?php foreach ($occasions as $k => [$title, $caption, $slug, $tone]):
                    $cimg = trim((string)($catBySlug[$slug]['image_url'] ?? ''));
                    $wSrc = $cimg !== '' ? image_url($cimg, $title, $k + 20) : ($heroPhotos ? $heroPhotos[$k % count($heroPhotos)][0] : ''); ?>
                    <a class="wear-row<?= $k === 0 ? ' on' : '' ?>" href="<?= url('products/?category=' . rawurlencode($slug)) ?>" data-wear-row="<?= $k ?>">
                        <?php if ($wSrc !== ''): ?><img class="wear-thumb" src="<?= e($wSrc) ?>" alt="" loading="lazy"><?php endif; ?>
                        <span class="wear-txt"><span class="wear-name"><?= e($title) ?></span><span class="wear-cap"><?= e($caption) ?></span></span>
                        <span class="wear-go"><svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg></span>
                    </a>
                <?php endforeach; ?>
            </div>
            <div class="wear-stages" aria-hidden="true">
            <?php $occN = count($occasions); foreach ([0, 1] as $off): if ($off && $occN < 2) { break; } /* the photo, and beside it a smaller one of the occasion that comes next */ ?>
            <div class="wear-stage<?= $off ? ' wear-stage--next' : '' ?>" data-wear-stage="<?= $off ?>">
                <?php foreach ($occasions as $k => [$title, $caption, $slug, $tone]):
                    $cimg = trim((string)($catBySlug[$slug]['image_url'] ?? ''));
                    $wSrc = $cimg !== '' ? image_url($cimg, $title, $k + 20) : ($heroPhotos ? $heroPhotos[$k % count($heroPhotos)][0] : ''); ?>
                    <div class="wear-photo<?= $k === $off ? ' on' : '' ?>">
                        <?php if ($wSrc !== ''): ?><img src="<?= e($wSrc) ?>" alt="" loading="lazy"><?php else: ?><?= lx_mandala('kind-fan') ?><?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>
            <?php endforeach; ?>
            </div>
        </div>
    </div>
</section>

<?php if ($cats): $weaves = array_values(array_filter(array_map(fn($c) => trim($c['name']), $cats))); ?>
<!-- A slim line of saree kinds that drifts past (decoration only) -->
<div class="ticker" aria-hidden="true">
    <div class="ticker-run">
        <?php for ($r = 0; $r < 2; $r++): ?><div><?php for ($q = 0; $q < max(1, (int)ceil(10 / max(1, count($weaves)))); $q++): foreach ($weaves as $w): ?><span><?= e($w) ?></span><?php endforeach; endfor; ?></div><?php endfor; ?>
    </div>
</div>
<?php endif; ?>

<!-- House Favourites (Admin → Homepage sections) -->
<?php $favN = count($best); $favThree = $favN === 3; // 3 sarees: heading at the side; otherwise one row of 4, 5 or 6, or two rows of 4 ?>
<section class="section favourites<?= $favThree ? ' favourites--side' : '' ?>">
    <div class="container">
        <div class="section-head-row">
            <div><h2>House Favourites</h2><p class="section-lede">The sarees we keep coming back to ourselves.</p></div>
            <a class="link-more" href="<?= url('products/?sort=best') ?>">See all favourites</a>
        </div>
        <?php if ($best): ?>
            <div class="product-grid<?= $favThree ? ' product-grid--three' : ($favN === 6 ? ' product-grid--six' : ($favN === 5 ? '' : ' product-grid--four')) ?>">
                <?php foreach ($best as $p) { include __DIR__ . '/../includes/product-card.php'; } ?>
            </div>
        <?php else: ?>
            <div class="empty-state"><p>We are still choosing our favourites.</p></div>
        <?php endif; ?>
    </div>
</section>

<!-- The Wedding Trunk -->
<section class="section trunk-section" aria-labelledby="trunkTitle">
    <canvas class="silk" data-silk="jamun" aria-hidden="true"></canvas>
    <div class="container">
        <div class="trunk">
            <div class="trunk-copy">
                <h2 id="trunkTitle">Packed for the big day</h2>
                <p>The wedding trunk holds our heaviest zari: Banarasi brocades and Kanjeevaram silks for the bride, her mother and everyone in the family photo.</p>
                <p>Not sure which one? Send us the date and the blouse colour and we will help you choose<?= cod_enabled() ? '. Cash on Delivery across India' : '' ?>.</p>
                <div class="trunk-ctas">
                    <a class="btn btn-trunk" href="<?= url('products/?category=wedding-sarees') ?>">Open the wedding trunk</a>
                    <a class="link-more" href="<?= url('products/?category=banarasi-sarees') ?>">Only Banarasi</a>
                </div>
            </div>
            <div class="trunk-art">
                <?php if ($bridal): ?>
                    <?php foreach ($bridal as $bp): ?>
                        <a class="trunk-card" href="<?= url('products/product-details.php?id=' . (int)$bp['id']) ?>">
                            <span class="tc-photo"><img src="<?= e(image_url($bp['primary_image'] ?? '', $bp['name'], (int)$bp['id'])) ?>" alt="" loading="lazy"></span>
                            <span class="tc-name"><?= e($bp['name']) ?></span>
                            <b><?= money($bp['selling_price']) ?></b>
                        </a>
                    <?php endforeach; ?>
                <?php else: ?>
                    <?= lx_mandala('trunk-fan') ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
</section>

<!-- Offer -->
<section class="section offer-section">
    <div class="container">
        <?php
        // Offer band copy: banner text (Admin → Banners → offer band) over the live promo code (Admin → Promo codes).
        $ocHead = $ocSub = '';
        if ($offerCoupon) {
            $ocHead = $offerCoupon['discount_type'] === 'percentage'
                ? 'Flat ' . rtrim(rtrim(number_format((float)$offerCoupon['discount_value'], 2), '0'), '.') . '% off'
                : money($offerCoupon['discount_value']) . ' off';
            $ocSub = (float)$offerCoupon['min_order_amount'] > 0 ? 'On orders above ' . money($offerCoupon['min_order_amount']) : 'On your order';
            if ((float)$offerCoupon['max_discount_amount'] > 0) { $ocSub .= ' · save up to ' . money($offerCoupon['max_discount_amount']); }
            if ($offerCoupon['ends_at']) { $ocSub .= ' · ends ' . date('d M', strtotime($offerCoupon['ends_at'])); }
        }
        $offerEyebrow = trim((string)($offer['title'] ?? '')) ?: ($offerCoupon ? 'For a short while' : 'On us');
        $offerHead    = trim((string)($offer['subtitle'] ?? '')) ?: ($offerCoupon ? $ocHead : 'Free delivery above ' . money($freeShipAbove));
        $offerSub     = $offerCoupon ? $ocSub : (cod_enabled() ? 'Across India · Cash on Delivery available' : 'Across India · tracked to your door');
        $offerImg     = !empty($offer['image_url']) && strpos((string)$offer['image_url'], 'placeholder.php') === false;
        ?>
        <a class="ticket<?= $offerImg ? ' has-photo' : '' ?><?= $offerCoupon ? ' has-code' : '' ?> reveal" href="<?= e(link_href($offer['redirect_url'] ?? '')) ?>">
            <?php if ($offerImg): ?>
                <span class="ticket-photo" style="background-image:url('<?= e(image_url($offer['image_url'], 'Offer', 9)) ?>')"></span>
            <?php endif; ?>
            <span class="ticket-main">
                <span class="ticket-top"><?= e($offerEyebrow) ?></span>
                <span class="ticket-h"><?= e($offerHead) ?></span>
                <span class="ticket-sub"><?= e($offerSub) ?></span>
            </span>
            <?php if ($offerCoupon): ?>
            <span class="ticket-stub">
                <span class="ticket-hint">Your code</span>
                <span class="code-pill" data-copy="<?= e($offerCoupon['code']) ?>" role="button" tabindex="0"><?= e($offerCoupon['code']) ?>
                    <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><rect x="8" y="8" width="12" height="12" rx="1"/><path d="M16 8V5a1 1 0 0 0-1-1H5a1 1 0 0 0-1 1v10a1 1 0 0 0 1 1h3"/></svg>
                </span>
                <span class="ticket-hint">Tap to copy. T&amp;C apply.</span>
            </span>
            <?php endif; ?>
        </a>
    </div>
</section>

<?php if ($videos): ?>
<!-- Watch it move — Admin → Homepage sections → Watch it move -->
<section class="section shop-videos" id="shopVideos" aria-labelledby="shopVideosTitle">
    <div class="container">
        <div class="section-head">
            <h2 id="shopVideosTitle">Watch it move</h2>
            <p class="section-lede">How the fall swings, how the zari catches light. Tap a video to pause it.</p>
        </div>
        <div class="sv-row" data-sv-row>
            <?php foreach ($videos as $v):
                $vp     = $v['p'];
                $vpUrl  = url('products/product-details.php?id=' . (int)$vp['id']);
                $vCover = $v['poster'] !== '' ? url($v['poster']) : image_url($vp['primary_image'] ?? '', $vp['name'], (int)$vp['id']);
                $vSold  = ($vp['status'] ?? '') === 'out_of_stock' || (int)($vp['stock_quantity'] ?? 0) <= 0;
                $vKind  = $v['link'] !== '' ? video_link_kind($v['link']) : ''; ?>
                <article class="sv-card reveal">
                    <div class="sv-frame">
                        <video class="sv-video" muted loop playsinline preload="none" poster="<?= e($vCover) ?>" data-src="<?= e(url($v['video'])) ?>" aria-label="Video of <?= e($vp['name']) ?>"></video>
                        <span class="sv-play" aria-hidden="true"><svg viewBox="0 0 24 24" fill="currentColor"><path d="M8 5.5v13l10.5-6.5L8 5.5Z"/></svg></span>
                        <?php if ($v['sound']): ?>
                            <button type="button" class="sv-btn sv-sound" aria-label="Turn sound on" aria-pressed="false">
                                <svg class="sv-ico-off" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M11 5 6 9H3v6h3l5 4V5Z"/><path d="m22 9-6 6M16 9l6 6"/></svg>
                                <svg class="sv-ico-on" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M11 5 6 9H3v6h3l5 4V5Z"/><path d="M15.5 8.5a5 5 0 0 1 0 7M18.5 5.5a9 9 0 0 1 0 13"/></svg>
                            </button>
                        <?php endif; ?>
                        <?php if ($vKind !== ''): ?>
                            <a class="sv-btn sv-social sv-<?= e($vKind) ?>" href="<?= e($v['link']) ?>" target="_blank" rel="noopener" aria-label="Watch on <?= e(video_link_label($vKind)) ?>" title="Watch on <?= e(video_link_label($vKind)) ?>"><?= video_link_icon($vKind) ?></a>
                        <?php endif; ?>
                    </div>
                    <div class="sv-info">
                        <span class="sv-txt">
                            <a class="sv-name" href="<?= e($vpUrl) ?>"><?= e($vp['name']) ?></a>
                            <span class="sv-price"><?php if ($vSold): ?>Sold out<?php else: ?><?= money($vp['selling_price']) ?><?php if ((float)$vp['mrp'] > (float)$vp['selling_price']): ?> <s><?= money($vp['mrp']) ?></s><?php endif; ?><?php endif; ?></span>
                        </span>
                        <a class="sv-shop" href="<?= e($vpUrl) ?>" aria-label="Shop <?= e($vp['name']) ?>" title="Shop this saree">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 8h12l-1 12H7L6 8Z"/><path d="M9 8V6.5a3 3 0 0 1 6 0V8"/></svg>
                        </a>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php endif; ?>

<!-- How it reaches you: four steps, in order -->
<section class="section steps">
    <div class="container">
        <div class="section-head"><h2>How it reaches you</h2></div>
        <ol class="step-row">
            <li><b>We choose it</b><span>One saree at a time, for its weave, its fall and its finish.</span></li>
            <li><b>We check it</b><span>Looked over by hand, end to end, before it is packed.</span></li>
            <li><b>We fold it</b><span>Folded and wrapped so it arrives just as it left us.</span></li>
            <li><b>You unfold it</b><span>Tracked to your door anywhere in India. If the colour or fabric is wrong, tell us within <?= (int)return_window_days() ?> days.</span></li>
        </ol>
    </div>
</section>

<?php if ($patrons): ?>
<!-- What they wore, what they said — real approved reviews -->
<section class="section patrons">
    <div class="container">
        <div class="section-head-row">
            <h2>What they wore, what they said</h2>
            <?php if (count($patrons) > 1): ?>
            <div class="say-nav">
                <button type="button" class="rail-btn" data-say="-1" aria-label="Previous review"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="m15 5-7 7 7 7"/></svg></button>
                <button type="button" class="rail-btn" data-say="1" aria-label="Next review"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="m9 5 7 7-7 7"/></svg></button>
            </div>
            <?php endif; ?>
        </div>
        <div class="say-rail" data-say-rail>
            <?php foreach ($patrons as $r): ?>
                <figure class="say">
                    <?= stars_html((float)$r['rating'], 'stars stars-sm') ?>
                    <blockquote><?php if (!empty($r['title'])): ?><b><?= e($r['title']) ?></b> <?php endif; ?><?= e(mb_strimwidth((string)$r['body'], 0, 220, '…')) ?></blockquote>
                    <figcaption><?= e(reviewer_name((string)$r['full_name'])) ?><?= !empty($r['order_id']) ? ' (verified buyer)' : '' ?>, on the <a href="<?= url('products/product-details.php?id=' . (int)$r['product_id']) ?>"><?= e($r['product_name']) ?></a></figcaption>
                </figure>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php endif; ?>

<!-- Recently viewed (filled from this browser's history by commerce.js) -->
<section class="section recent-block hide" data-recent data-current="0">
    <div class="container">
        <div class="section-head-row">
            <h2>Still thinking about these?</h2>
            <?php include __DIR__ . '/../includes/rail-nav.php'; ?>
        </div>
        <div class="recent-rail" data-recent-grid></div>
    </div>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
