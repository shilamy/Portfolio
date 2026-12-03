<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/bootstrap.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, max-age=0');

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') {
    http_response_code(405);
    header('Allow: GET');
    echo json_encode(['error' => 'Method not allowed.']);
    exit;
}

try {
    $content = portfolio_read_content();
    $content['articles'] = array_values(array_filter(
        $content['articles'],
        static function ($article): bool {
            if (!is_array($article)) {
                return false;
            }
            if (!empty($article['body'])) {
                return ($article['status'] ?? '') === 'published';
            }
            $url = (string) ($article['link'] ?? '');
            return filter_var($url, FILTER_VALIDATE_URL) !== false
                && in_array(strtolower((string) parse_url($url, PHP_URL_SCHEME)), ['http', 'https'], true);
        }
    ));
    $content['articles'] = array_map(
        static function (array $article): array {
            return [
                'id' => $article['id'] ?? '',
                'title' => $article['title'] ?? '',
                'excerpt' => $article['excerpt'] ?? '',
                'category' => $article['category'] ?? '',
                'date' => $article['date'] ?? '',
                'image' => $article['image'] ?? '',
                'imageAlt' => $article['imageAlt'] ?? '',
                'link' => $article['link'] ?? '',
                'secondaryLink' => $article['secondaryLink'] ?? '',
            ];
        },
        $content['articles']
    );
    unset($content['resources']);
    echo json_encode($content, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
} catch (RuntimeException $error) {
    error_log($error->getMessage());
    http_response_code(500);
    echo json_encode(['error' => 'Portfolio content is temporarily unavailable.']);
}
