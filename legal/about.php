<?php
/** Our Story (linked as "Our Story" in the menu and footer). Edit the words below to tell your own story. */
require_once __DIR__ . '/../config/config.php';

$page_title     = 'Our Story | ' . store_name();
$page_desc      = store_name() . ' is an online saree store. How we choose, check and send every saree.';
$page_css       = [url('legal/about.css')];
$active_nav     = '';
$header_variant = 'title';
$header_title   = 'Our Story';

$pics = [];
foreach (fetch_products("WHERE p.status='active' ORDER BY p.is_featured DESC, p.id DESC", [], 8) as $sp) {
    if (trim((string)($sp['primary_image'] ?? '')) !== '') { $pics[] = [image_url($sp['primary_image'], $sp['name'], (int)$sp['id']), $sp['name'], (int)$sp['id']]; }
}
require_once ROOT_PATH . '/includes/header.php';

$ph_title  = 'One saree at a time';
$ph_sub    = 'Who we are, and how a saree ends up in our store.';
$ph_crumbs = ['Our Story' => null];
include ROOT_PATH . '/includes/page-hero.php';
?>

<section class="section story">
    <div class="container story-grid">
        <div class="story-copy">
            <p class="story-lead"><?= e(store_name()) ?> is a saree store that would rather show you thirty good sarees than three thousand.</p>
            <h2 data-split-reveal>What we look for</h2>
            <p>The weave first: how tight it is, how it feels between two fingers, whether the zari sits flat. Then the fall, because a saree that photographs well but will not hold a pleat is no use to anyone.</p>
            <p>Silks, Banarasis and Kanjeevarams for the big days. Cottons and linens for the rest of the week.</p>
            <h2 data-split-reveal>What we promise</h2>
            <p>Every saree is looked over by hand before it is packed. You get tracking as soon as it ships. If the colour is wrong or the fabric has a defect, tell us within <?= (int)return_window_days() ?> days of delivery and we will exchange it.</p>
            <p>Fabric, length, blouse piece and care are written on every product page. If something is missing, ask and we will check the saree itself.</p>
            <div class="story-ctas">
                <a class="btn btn-rani btn-lux" href="<?= url('products/') ?>">See the sarees</a>
                <a class="btn btn-outline btn-lux" href="<?= url('legal/contact.php') ?>">Ask us something</a>
            </div>
        </div>
        <?php if ($pics): ?>
        <div class="story-pics">
            <?php foreach (array_slice($pics, 0, 3) as $k => [$src, $name, $pid]): ?>
                <a class="story-pic sp-<?= $k + 1 ?>" href="<?= url('products/product-details.php?id=' . $pid) ?>" data-curtain="5"><img src="<?= e($src) ?>" alt="<?= e($name) ?>" loading="lazy"></a>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </div>
</section>

<?php require_once ROOT_PATH . '/includes/footer.php'; ?>
