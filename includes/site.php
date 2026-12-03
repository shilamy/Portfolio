<?php
declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

function portfolio_site_base_path(): string
{
    $projectRoot = realpath(dirname(__DIR__));
    $documentRoot = realpath((string) ($_SERVER['DOCUMENT_ROOT'] ?? ''));
    if ($projectRoot !== false && $documentRoot !== false) {
        $root = rtrim(str_replace('\\', '/', $projectRoot), '/');
        $document = rtrim(str_replace('\\', '/', $documentRoot), '/');
        if (stripos($root, $document . '/') === 0) {
            return '/' . trim(substr($root, strlen($document)), '/');
        }
        if (strcasecmp($root, $document) === 0) {
            return '';
        }
    }

    $scriptName = str_replace('\\', '/', (string) ($_SERVER['SCRIPT_NAME'] ?? '/index.php'));
    $directory = dirname($scriptName);
    if (in_array(basename($directory), ['admin', 'blog', 'resources'], true)) {
        $directory = dirname($directory);
    }
    return $directory === '/' || $directory === '.' ? '' : rtrim($directory, '/');
}

function portfolio_site_path(string $path = ''): string
{
    return portfolio_site_base_path() . '/' . ltrim($path, '/');
}

function portfolio_site_url(string $path = ''): string
{
    $host = (string) ($_SERVER['HTTP_HOST'] ?? '');
    if (preg_match('/\A[A-Za-z0-9.-]+(?::[0-9]{1,5})?\z/D', $host) !== 1) {
        return portfolio_site_path($path);
    }
    $scheme = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' ? 'https' : 'http';
    return $scheme . '://' . $host . portfolio_site_path($path);
}
