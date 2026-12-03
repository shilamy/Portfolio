<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/bootstrap.php';

$slug = (string) ($_GET['slug'] ?? '');
$content = portfolio_read_content();
$resource = null;
foreach ($content['resources'] ?? [] as $candidate) {
    if (is_array($candidate) && ($candidate['slug'] ?? '') === $slug
        && ($candidate['status'] ?? '') === 'published' && !empty($candidate['file'])) {
        $resource = $candidate;
        break;
    }
}
$storedName = is_array($resource) ? (string) ($resource['file'] ?? '') : '';
if (!is_array($resource) || preg_match('/\A[a-f0-9]{32}\.(?:zip|pdf)\z/D', $storedName) !== 1) {
    http_response_code(404);
    exit('Resource not found.');
}

$filePath = portfolio_storage_path('resources/' . $storedName);
if (!is_file($filePath) || !is_readable($filePath)) {
    http_response_code(404);
    exit('Resource file not found.');
}
$extension = strtolower((string) pathinfo($storedName, PATHINFO_EXTENSION));
$mime = $extension === 'pdf' ? 'application/pdf' : 'application/zip';
$downloadName = (string) ($resource['fileName'] ?? ('download.' . $extension));
if (preg_match('/\A[A-Za-z0-9._-]{1,120}\z/D', $downloadName) !== 1) {
    $downloadName = 'download.' . $extension;
}
$fileSize = filesize($filePath);
$handle = fopen($filePath, 'rb');
if ($fileSize === false || $handle === false) {
    if (is_resource($handle)) {
        fclose($handle);
    }
    http_response_code(500);
    exit('The resource file could not be opened.');
}

header('Content-Type: ' . $mime);
header('Content-Length: ' . (string) $fileSize);
header('Content-Disposition: attachment; filename="' . $downloadName . '"; filename*=UTF-8\'\'' . rawurlencode($downloadName));
header('X-Content-Type-Options: nosniff');
header('Cache-Control: private, no-store');
fpassthru($handle);
fclose($handle);
