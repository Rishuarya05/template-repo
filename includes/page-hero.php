<?php
/**
 * Page banner for storefront subpages: breadcrumb, large title and one line, left-aligned on a
 * bottle-green band that ends in the temple border.
 * Set before including (all optional except $ph_title):
 *   $ph_title    : main title text
 *   $ph_accent   : trailing word(s) shown in the accent colour (e.g. "Wishlist")
 *   $ph_eyebrow  : short line, used under the title when there is no $ph_sub
 *   $ph_sub      : subtitle line
 *   $ph_badge    : trusted raw HTML placed after the title (e.g. a live count chip)
 *   $ph_icon     : accepted for older pages, not shown
 *   $ph_crumbs   : [label => url|null] breadcrumb trail (Home is added automatically)
 *   $ph_compact  : bool — slimmer banner for task pages (checkout, search, listing)
 *   $ph_petals   : bool — large woven motif on the right (default on; off on cart, checkout and order pages)
 * Variables are cleared after rendering so they never leak into the next include.
 */
if (!defined('ROOT_PATH')) { require_once __DIR__ . '/../config/config.php'; }

$ph_title   = $ph_title ?? '';
$ph_accent  = $ph_accent ?? '';
$ph_sub     = ($ph_sub ?? '') !== '' ? $ph_sub : ($ph_eyebrow ?? '');
$ph_badge   = $ph_badge ?? '';
$ph_crumbs  = $ph_crumbs ?? [];
$ph_compact = $ph_compact ?? false;
$ph_petals  = $ph_petals ?? true;
?>
<section class="lx-phero<?= $ph_compact ? ' lx-phero--compact' : '' ?>">
    <?php if ($ph_petals) { echo lx_mandala('lx-phero-buta'); } ?>
    <div class="container lx-phero-inner">
        <nav class="lx-crumbs" aria-label="Breadcrumb">
            <a href="<?= url('') ?>">Home</a>
            <?php foreach ($ph_crumbs as $label => $href): ?>
                <span class="sep" aria-hidden="true">/</span>
                <?php if ($href): ?><a href="<?= e($href) ?>"><?= e($label) ?></a><?php else: ?><span aria-current="page"><?= e($label) ?></span><?php endif; ?>
            <?php endforeach; ?>
        </nav>
        <h1 class="lx-phero-title">
            <span><?= e($ph_title) ?><?php if ($ph_accent !== ''): ?> <em><?= e($ph_accent) ?></em><?php endif; ?></span>
            <?= $ph_badge ?>
        </h1>
        <?php if ($ph_sub !== ''): ?>
            <p class="lx-phero-sub"><?= e($ph_sub) ?></p>
        <?php endif; ?>
    </div>
</section>
<?php
unset($ph_title, $ph_accent, $ph_eyebrow, $ph_sub, $ph_badge, $ph_icon, $ph_crumbs, $ph_compact, $ph_petals);
