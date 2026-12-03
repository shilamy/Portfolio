<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/site.php';

$content = portfolio_read_content();
$urls = [
    ['loc' => portfolio_site_url(), 'lastmod' => ''],
    ['loc' => portfolio_site_url('blog/'), 'lastmod' => ''],
    ['loc' => portfolio_site_url('resources/'), 'lastmod' => ''],
];
foreach ($content['articles'] ?? [] as $article) {
    if (is_array($article) && ($article['status'] ?? '') === 'published'
        && !empty($article['slug']) && !empty($article['body'])) {
        $urls[] = [
            'loc' => portfolio_site_url('blog/' . rawurlencode((string) $article['slug']) . '/'),
            'lastmod' => (string) ($article['updatedAt'] ?? $article['publishedAt'] ?? ''),
        ];
    }
}
foreach ($content['resources'] ?? [] as $resource) {
    if (is_array($resource) && ($resource['status'] ?? '') === 'published'
        && !empty($resource['slug']) && !empty($resource['file'])) {
        $urls[] = [
            'loc' => portfolio_site_url('resources/' . rawurlencode((string) $resource['slug']) . '/'),
            'lastmod' => (string) ($resource['updatedAt'] ?? ''),
        ];
    }
}

header('Content-Type: application/xml; charset=utf-8');
header('X-Content-Type-Options: nosniff');
echo '<?xml version="1.0" encoding="UTF-8"?>' . PHP_EOL;
echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . PHP_EOL;
foreach ($urls as $url) {
    echo "  <url>\n";
    echo '    <loc>' . htmlspecialchars($url['loc'], ENT_XML1 | ENT_QUOTES, 'UTF-8') . "</loc>\n";
    $timestamp = strtotime($url['lastmod']);
    if ($timestamp !== false) {
        echo '    <lastmod>' . gmdate('Y-m-d', $timestamp) . "</lastmod>\n";
    }
    echo "  </url>\n";
}
echo '</urlset>';
