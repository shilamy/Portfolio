<?php
declare(strict_types=1);

function portfolio_storage_path(string $file = ''): string
{
    $base = dirname(__DIR__) . '/storage';
    return $file === '' ? $base : $base . '/' . $file;
}

function portfolio_read_content(): array
{
    $path = portfolio_storage_path('content.json');
    $json = @file_get_contents($path);
    if ($json === false) {
        throw new RuntimeException('Portfolio content could not be read from storage/content.json.');
    }

    $content = json_decode($json, true);
    if (json_last_error() !== JSON_ERROR_NONE || !is_array($content)
        || !isset($content['projects'], $content['articles'])
        || !is_array($content['projects']) || !is_array($content['articles'])) {
        throw new RuntimeException('Portfolio content is not valid JSON with projects and articles.');
    }

    return $content;
}

function portfolio_save_content(array $content): void
{
    $path = portfolio_storage_path('content.json');
    $lock = @fopen(portfolio_storage_path('content.lock'), 'c');
    if ($lock === false || !flock($lock, LOCK_EX)) {
        if (is_resource($lock)) {
            fclose($lock);
        }
        throw new RuntimeException('Could not lock the portfolio content store for writing.');
    }

    $temporary = portfolio_storage_path('content-' . bin2hex(random_bytes(8)) . '.tmp');
    $json = json_encode($content, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    if ($json === false || @file_put_contents($temporary, $json . PHP_EOL, LOCK_EX) === false) {
        flock($lock, LOCK_UN);
        fclose($lock);
        throw new RuntimeException('Could not write the updated portfolio content.');
    }

    if (!@rename($temporary, $path)) {
        @unlink($temporary);
        flock($lock, LOCK_UN);
        fclose($lock);
        throw new RuntimeException('Could not publish the updated portfolio content.');
    }

    flock($lock, LOCK_UN);
    fclose($lock);
}

function portfolio_escape($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
