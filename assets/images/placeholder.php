<?php
/**
 * On-the-fly SVG shown when a saree or category has no photo yet.
 * Usage: placeholder.php?c=2&name=Kanjivaram+Silk
 * A quiet card: soft tint, the fan of pleats and the name under it.
 */
header('Content-Type: image/svg+xml; charset=utf-8');
header('Cache-Control: public, max-age=604800');

$name = preg_replace('/[^\p{L}\p{N}\s&\-]/u', '', trim((string)($_GET['name'] ?? '')));
$name = mb_substr((string)$name, 0, 38) ?: 'Saree';
$seed = (int)($_GET['c'] ?? 0);

// [background, fan]
$sets = [['#F8F5F6', '#AAA1A7'], ['#F8F1E3', '#B58A4B'], ['#F6F0F3', '#90838C'], ['#F7EDE7', '#C98060'], ['#F5ECF2', '#81747D'], ['#F1F2EC', '#9A9F78']];
[$bg, $fan] = $sets[(($seed % count($sets)) + count($sets)) % count($sets)];
$nameEsc = htmlspecialchars($name, ENT_QUOTES, 'UTF-8');
$size    = mb_strlen($name) > 24 ? 25 : 31;

echo <<<SVG
<svg xmlns="http://www.w3.org/2000/svg" width="600" height="800" viewBox="0 0 600 800" role="img" aria-label="{$nameEsc}">
  <rect width="600" height="800" fill="{$bg}"/>
  <path transform="translate(210 250) scale(6)" fill="none" stroke="{$fan}" stroke-width=".6" stroke-linecap="round" stroke-linejoin="round" d="M15 26V5M15 26C13.5 18 11 11.5 7.8 7M15 26C16.5 18 19 11.5 22.2 7M15 26C11.5 20.5 7 16 2.5 13.5M15 26C18.5 20.5 23 16 27.5 13.5M2.5 13.5C3.6 10.6 5.4 8.4 7.8 7C9.8 5.6 12.2 5 15 5S20.2 5.6 22.2 7C24.6 8.4 26.4 10.6 27.5 13.5"/>
  <text x="300" y="486" text-anchor="middle" fill="#2B1F28" font-family="'Segoe UI', Arial, sans-serif" font-size="{$size}">{$nameEsc}</text>
</svg>
SVG;
