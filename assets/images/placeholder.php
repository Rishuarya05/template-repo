<?php
/**
 * On-the-fly SVG shown when a saree or category has no photo yet.
 * Usage: placeholder.php?c=2&name=Kanjivaram+Silk
 * A folded-cloth card: flat colour, a woven buta, a temple border and the name on the pallu.
 */
header('Content-Type: image/svg+xml; charset=utf-8');
header('Cache-Control: public, max-age=604800');

$name = preg_replace('/[^\p{L}\p{N}\s&\-]/u', '', trim((string)($_GET['name'] ?? '')));
$name = mb_substr((string)$name, 0, 38) ?: 'Saree';
$seed = (int)($_GET['c'] ?? 0);

// [cloth, border, buta]
$sets = [
    ['#FBE8F0', '#C8195F', '#E0558C'],
    ['#E6EEE9', '#0E3B2E', '#2B6B56'],
    ['#F7E7C1', '#B01454', '#C98A1E'],
    ['#D3E0D9', '#C8195F', '#0E3B2E'],
    ['#F4CBDC', '#0E3B2E', '#C8195F'],
    ['#EEF1E3', '#B01454', '#7C8A3A'],
];
[$cloth, $border, $buta] = $sets[(($seed % count($sets)) + count($sets)) % count($sets)];

$teeth = '';
for ($x = 0; $x < 600; $x += 30) { $teeth .= 'M' . $x . ' 640l15-28 15 28z'; }
$nameEsc = htmlspecialchars($name, ENT_QUOTES, 'UTF-8');
$size    = mb_strlen($name) > 24 ? 26 : 34;

echo <<<SVG
<svg xmlns="http://www.w3.org/2000/svg" width="600" height="800" viewBox="0 0 600 800" role="img" aria-label="{$nameEsc}">
  <rect width="600" height="800" fill="{$cloth}"/>
  <g fill="none" stroke="{$buta}" stroke-width="2"><path opacity="0.5" d="M295 105h10v10h10v10h10v10h10v10h10v10h10v10h10v10h10v10h10v10h10v10h10v10h10v10h10v10h10v10h10v10h10v10h10v10h10v10h10v10h10v10h-10v10h-10v10h-10v10h-10v10h-10v10h-10v10h-10v10h-10v10h-10v10h-10v10h-10v10h-10v10h-10v10h-10v10h-10v10h-10v10h-10v10h-10v10h-10v10h-10v-10h-10v-10h-10v-10h-10v-10h-10v-10h-10v-10h-10v-10h-10v-10h-10v-10h-10v-10h-10v-10h-10v-10h-10v-10h-10v-10h-10v-10h-10v-10h-10v-10h-10v-10h-10v-10h-10v-10h10v-10h10v-10h10v-10h10v-10h10v-10h10v-10h10v-10h10v-10h10v-10h10v-10h10v-10h10v-10h10v-10h10v-10h10v-10h10v-10h10v-10h10v-10h10v-10z"/><path opacity="0.9" d="M295 145h10v10h10v10h10v10h10v10h10v10h10v10h10v10h10v10h10v10h10v10h10v10h10v10h10v10h10v10h10v10h10v10h-10v10h-10v10h-10v10h-10v10h-10v10h-10v10h-10v10h-10v10h-10v10h-10v10h-10v10h-10v10h-10v10h-10v10h-10v10h-10v-10h-10v-10h-10v-10h-10v-10h-10v-10h-10v-10h-10v-10h-10v-10h-10v-10h-10v-10h-10v-10h-10v-10h-10v-10h-10v-10h-10v-10h-10v-10h10v-10h10v-10h10v-10h10v-10h10v-10h10v-10h10v-10h10v-10h10v-10h10v-10h10v-10h10v-10h10v-10h10v-10h10v-10z"/><path opacity="0.5" d="M295 195h10v10h10v10h10v10h10v10h10v10h10v10h10v10h10v10h10v10h10v10h10v10h-10v10h-10v10h-10v10h-10v10h-10v10h-10v10h-10v10h-10v10h-10v10h-10v10h-10v-10h-10v-10h-10v-10h-10v-10h-10v-10h-10v-10h-10v-10h-10v-10h-10v-10h-10v-10h-10v-10h10v-10h10v-10h10v-10h10v-10h10v-10h10v-10h10v-10h10v-10h10v-10h10v-10z"/></g>
  <path fill="{$buta}" fill-rule="evenodd" d="M295 245h10v10h10v10h10v10h10v10h10v10h10v10h-10v10h-10v10h-10v10h-10v10h-10v10h-10v-10h-10v-10h-10v-10h-10v-10h-10v-10h-10v-10h10v-10h10v-10h10v-10h10v-10h10v-10zM295 265h10v10h10v10h10v10h10v10h-10v10h-10v10h-10v10h-10v-10h-10v-10h-10v-10h-10v-10h10v-10h10v-10h10v-10z"/><path fill="{$buta}" d="M295 285h10v10h10v10h-10v10h-10v-10h-10v-10h10v-10z"/>
  <path fill="{$border}" d="{$teeth}"/><rect y="640" width="600" height="160" fill="{$border}"/>
  <text x="300" y="734" text-anchor="middle" fill="#fff" font-family="Georgia, 'Times New Roman', serif" font-size="{$size}">{$nameEsc}</text>
</svg>
SVG;
