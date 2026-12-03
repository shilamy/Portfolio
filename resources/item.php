<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/site.php';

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
if ($resource === null) {
    foreach ($content['resources'] ?? [] as $candidate) {
        if (!is_array($candidate)) {
            continue;
        }
        $previousSlugs = is_array($candidate['previousSlugs'] ?? null) ? $candidate['previousSlugs'] : [];
        if (($candidate['status'] ?? '') === 'published'
            && !empty($candidate['file']) && in_array($slug, $previousSlugs, true)
            && preg_match('/\A[a-z0-9]+(?:-[a-z0-9]+)*\z/D', (string) ($candidate['slug'] ?? '')) === 1) {
            http_response_code(301);
            header('Location: ' . portfolio_site_path('resources/' . $candidate['slug'] . '/'));
            exit;
        }
    }
}
if ($resource === null) {
    http_response_code(404);
}
$title = $resource === null ? 'Resource not found | Shilamy_dev'
    : (trim((string) ($resource['metaTitle'] ?? '')) ?: (string) $resource['title']);
$description = $resource === null ? 'The requested resource could not be found.'
    : (trim((string) ($resource['metaDescription'] ?? '')) ?: (string) $resource['description']);
$canonical = $resource === null ? portfolio_site_url('resources/')
    : portfolio_site_url('resources/' . rawurlencode((string) $resource['slug']) . '/');
$image = $resource === null ? '' : trim((string) ($resource['image'] ?? ''));
$imageUrl = filter_var($image, FILTER_VALIDATE_URL) !== false ? $image : portfolio_site_path($image);
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?php echo portfolio_escape($title); ?></title>
    <meta name="description" content="<?php echo portfolio_escape($description); ?>">
    <link rel="canonical" href="<?php echo portfolio_escape($canonical); ?>">
    <meta property="og:type" content="website">
    <meta property="og:title" content="<?php echo portfolio_escape($title); ?>">
    <meta property="og:description" content="<?php echo portfolio_escape($description); ?>">
    <meta property="og:url" content="<?php echo portfolio_escape($canonical); ?>">
    <?php if ($image !== ''): ?><meta property="og:image" content="<?php echo portfolio_escape($imageUrl); ?>"><?php endif; ?>
    <link rel="stylesheet" href="<?php echo portfolio_escape(portfolio_site_path('content.css')); ?>">
</head>
<body>
    <header class="content-nav">
        <a class="content-brand" href="<?php echo portfolio_escape(portfolio_site_path()); ?>">SHILAMY_DEV <span>/ RESOURCES</span></a>
        <nav class="content-nav-links" aria-label="Main navigation">
            <a href="<?php echo portfolio_escape(portfolio_site_path('resources/')); ?>">All resources</a>
            <a href="<?php echo portfolio_escape(portfolio_site_path('blog/')); ?>">Articles</a>
        </nav>
    </header>
    <main class="content-shell content-main">
        <article class="content-article">
            <a class="content-back" href="<?php echo portfolio_escape(portfolio_site_path('resources/')); ?>">← All resources</a>
            <?php if ($resource === null): ?>
                <h1>Resource not found</h1>
                <p class="content-intro">This resource may have been unpublished or moved.</p>
            <?php else: ?>
                <p class="content-kicker"><?php echo portfolio_escape($resource['category'] ?? 'Developer resource'); ?></p>
                <h1><?php echo portfolio_escape($resource['title']); ?></h1>
                <?php if ($image !== ''): ?><img class="content-hero-image" src="<?php echo portfolio_escape($imageUrl); ?>" alt="<?php echo portfolio_escape($resource['imageAlt'] ?? $resource['title']); ?>"><?php endif; ?>
                <p class="content-intro"><?php echo nl2br(portfolio_escape($resource['description'] ?? '')); ?></p>
                <?php if (!empty($resource['tags']) && is_array($resource['tags'])): ?>
                    <p class="content-card-meta">Includes: <?php echo portfolio_escape(implode(', ', $resource['tags'])); ?></p>
                <?php endif; ?>
                <?php if (!empty($resource['demoUrl'])): ?>
                    <p><a class="content-link" href="<?php echo portfolio_escape($resource['demoUrl']); ?>" target="_blank" rel="noopener noreferrer">Open live demo ↗</a></p>
                <?php endif; ?>
                <p><a class="content-button" href="<?php echo portfolio_escape(portfolio_site_path('resources/download.php?slug=' . rawurlencode((string) $resource['slug']))); ?>">Download <?php echo portfolio_escape(strtoupper(pathinfo((string) ($resource['fileName'] ?? ''), PATHINFO_EXTENSION))); ?></a></p>
                <section class="content-callout">
                    <h2>Need a custom version?</h2>
                    <p>I can adapt this tool or build a solution for your project.</p>
                    <a class="content-button" href="<?php echo portfolio_escape(portfolio_site_path('#contact')); ?>">Let's talk</a>
                </section>
            <?php endif; ?>
        </article>
    </main>
    <footer class="content-footer">© <?php echo date('Y'); ?> Sheila Mwangi · <a href="<?php echo portfolio_escape(portfolio_site_path()); ?>">Portfolio</a></footer>
</body>
</html>
