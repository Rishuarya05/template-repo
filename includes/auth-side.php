<?php
/**
 * Side panel of the log in / sign up pages: one saree photo above a green block that ends in the temple
 * border (a slim green band on phones). Set $as_title and $as_line first. The pages' stylesheet puts this
 * panel and the form side by side on wider screens.
 */
if (!defined('ROOT_PATH')) { exit; }
$as_photo = '';
try {
    foreach (fetch_products("WHERE p.status='active' ORDER BY p.is_featured DESC, p.id DESC", [], 6) as $as_p) {
        if (trim((string)($as_p['primary_image'] ?? '')) !== '') { $as_photo = image_url($as_p['primary_image'], $as_p['name'], (int)$as_p['id']); break; }
    }
} catch (Throwable $e) { /* catalogue not ready */ }
?>
<div class="auth-hero">
    <?php if ($as_photo !== ''): ?><div class="ah-photo" data-curtain="6" aria-hidden="true"><img src="<?= e($as_photo) ?>" alt=""></div><?php endif; ?>
    <div class="ah-copy">
        <p class="ah-title"><?= e($as_title ?? store_name()) ?></p>
        <p class="ah-line"><?= e($as_line ?? '') ?></p>
    </div>
</div>
<?php unset($as_photo, $as_p, $as_title, $as_line); ?>
