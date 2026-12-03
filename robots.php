<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/site.php';

header('Content-Type: text/plain; charset=utf-8');
header('X-Content-Type-Options: nosniff');
echo "User-agent: *\nAllow: /\nSitemap: " . portfolio_site_url('sitemap.xml') . "\n";
