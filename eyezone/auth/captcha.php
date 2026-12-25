<?php
// Prevent caching
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Cache-Control: post-check=0, pre-check=0', false);
header('Pragma: no-cache');

require_once __DIR__ . '/../config/db.php';

// Generate math problem
$a = rand(1, 9);
$b = rand(1, 9);
$_SESSION['captcha_answer'] = $a + $b;

// Always render high-resolution, reliable SVG
header('Content-Type: image/svg+xml');

$label = "$a + $b = ?";
$noiseCircles = '';
for ($i = 0; $i < 12; $i++) {
    $cx = rand(5, 115);
    $cy = rand(5, 35);
    $r = rand(1, 3);
    $op = rand(15, 45) / 100;
    $noiseCircles .= "<circle cx=\"$cx\" cy=\"$cy\" r=\"$r\" fill=\"#f97316\" opacity=\"$op\" />";
}

$x1 = rand(5, 30);
$y1 = rand(10, 30);
$x2 = rand(80, 115);
$y2 = rand(10, 30);
$lineNoise = "<line x1=\"$x1\" y1=\"$y1\" x2=\"$x2\" y2=\"$y2\" stroke=\"#ec4899\" stroke-width=\"1.5\" opacity=\"0.4\" stroke-dasharray=\"3,3\" />";

echo <<<SVG
<svg xmlns="http://www.w3.org/2000/svg" width="120" height="40" viewBox="0 0 120 40">
    <defs>
        <linearGradient id="capBg" x1="0%" y1="0%" x2="100%" y2="100%">
            <stop offset="0%" stop-color="#0f0c29" />
            <stop offset="100%" stop-color="#302b63" />
        </linearGradient>
        <linearGradient id="capTxt" x1="0%" y1="0%" x2="100%" y2="0%">
            <stop offset="0%" stop-color="#f97316" />
            <stop offset="100%" stop-color="#fbbf24" />
        </linearGradient>
    </defs>
    <rect width="120" height="40" rx="8" fill="url(#capBg)" stroke="#374151" stroke-width="1" />
    $noiseCircles
    $lineNoise
    <text x="60" y="26" font-family="'Segoe UI', Roboto, sans-serif" font-size="18" font-weight="bold" fill="url(#capTxt)" text-anchor="middle" letter-spacing="2">
        $label
    </text>
</svg>
SVG;
