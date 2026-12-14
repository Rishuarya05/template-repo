<?php
/** Web app manifest ("Add to Home Screen"), built with the correct base path. */
require_once __DIR__ . '/config/config.php';
header('Content-Type: application/manifest+json; charset=UTF-8');
echo json_encode([
    'name'             => store_name() . ': sarees online',
    'short_name'       => store_name(),
    'description'      => 'Sarees picked by hand: silk, Banarasi, wedding, party and everyday wear.',
    'start_url'        => url(''),
    'scope'            => url(''),
    'display'          => 'standalone',
    'background_color' => '#F3F7F4',
    'theme_color'      => '#0E3B2E',
    'icons'            => [
        ['src' => asset('images/icon-192.png'), 'sizes' => '192x192', 'type' => 'image/png', 'purpose' => 'any'],
        ['src' => asset('images/icon-512.png'), 'sizes' => '512x512', 'type' => 'image/png', 'purpose' => 'any maskable'],
        ['src' => asset('images/favicon.svg'), 'sizes' => 'any', 'type' => 'image/svg+xml', 'purpose' => 'any'],
    ],
], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
