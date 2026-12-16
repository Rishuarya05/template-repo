<?php
/**
 * Title area for storefront subpages: breadcrumb, title and one line, kept slim.
 * Set before including (all optional except $ph_title):
 *   $ph_title    : main title text
 *   $ph_accent   : trailing word(s) added after the title (e.g. "Wishlist")
 *   $ph_eyebrow  : short line, used under the title when there is no $ph_sub
 *   $ph_sub      : subtitle line
 *   $ph_badge    : trusted raw HTML placed after the title (e.g. a live count chip)
 *   $ph_icon     : accepted for older pages, not shown
 *   $ph_crumbs   : [label => url|null] breadcrumb trail (Home is added automatically)
 *   $ph_compact  : bool — slimmer banner for task pages (checkout, search, listing)
 *   $ph_petals   : bool — accepted for older pages, not shown
 * Variables are cleared after rendering so they never leak into the next include.
 */
if (!defined('ROOT_PATH')) { require_once __DIR__ . '/../config/config.php'; }

$ph_title   = $ph_title ?? '';
$ph_accent  = $ph_accent ?? '';
$ph_sub     = ($ph_sub ?? '') !== '' ? $ph_sub : ($ph_eyebrow ?? '');
$ph_badge   = $ph_badge ?? '';
$ph_crumbs  = $ph_crumbs ?? [];
$ph_compact = $ph_compact ?? false;
?>
<section class="lx-phero<?= $ph_compact ? ' lx-phero--compact' : '' ?>">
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
