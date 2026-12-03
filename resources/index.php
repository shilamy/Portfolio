<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/site.php';

$content = portfolio_read_content();
$resources = array_values(array_filter(
    $content['resources'] ?? [],
    static function ($resource): bool {
        return is_array($resource) && ($resource['status'] ?? '') === 'published'
            && !empty($resource['slug']) && !empty($resource['file']);
    }
));
usort($resources, static function (array $a, array $b): int {
    return strcmp((string) ($b['updatedAt'] ?? ''), (string) ($a['updatedAt'] ?? ''));
});
$title = 'Developer Resources & Downloads | Shilamy_dev';
$description = 'Download useful web templates, tools, and developer resources by Sheila Mwangi.';
$canonical = portfolio_site_url('resources/');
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
    <link rel="stylesheet" href="<?php echo portfolio_escape(portfolio_site_path('content.css')); ?>">
</head>
<body>
    <header class="content-nav">
        <a class="content-brand" href="<?php echo portfolio_escape(portfolio_site_path()); ?>">SHILAMY_DEV <span>/ RESOURCES</span></a>
        <nav class="content-nav-links" aria-label="Main navigation">
            <a href="<?php echo portfolio_escape(portfolio_site_path()); ?>">Portfolio</a>
            <a href="<?php echo portfolio_escape(portfolio_site_path('blog/')); ?>">Articles</a>
        </nav>
    </header>
    <main class="content-shell content-main">
        <p class="content-kicker">Tools to build with</p>
        <h1>Developer Resources</h1>
        <p class="content-intro">Downloadable templates, scripts, and practical tools. Each resource includes what it does and how to get started.</p>
        <?php if ($resources): ?>
            <div class="content-grid">
                <?php foreach ($resources as $resource): ?>
                    <?php
                    $image = trim((string) ($resource['image'] ?? ''));
                    $imageUrl = filter_var($image, FILTER_VALIDATE_URL) !== false ? $image : portfolio_site_path($image);
                    $resourceUrl = portfolio_site_path('resources/' . rawurlencode((string) $resource['slug']) . '/');
                    ?>
                    <article class="content-card">
                        <?php if ($image !== ''): ?><img src="<?php echo portfolio_escape($imageUrl); ?>" alt="<?php echo portfolio_escape($resource['imageAlt'] ?? $resource['title']); ?>" loading="lazy"><?php endif; ?>
                        <div class="content-card-body">
                            <p class="content-card-meta"><?php echo portfolio_escape((string) ($resource['category'] ?? 'Resource')); ?></p>
                            <h2><?php echo portfolio_escape($resource['title'] ?? 'Untitled resource'); ?></h2>
                            <p><?php echo portfolio_escape($resource['description'] ?? ''); ?></p>
                            <a class="content-link" href="<?php echo portfolio_escape($resourceUrl); ?>">View resource</a>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <p class="content-empty">New downloadable resources are coming soon.</p>
        <?php endif; ?>
        <section class="content-callout">
            <h2>Need something tailored to your project?</h2>
            <p>I build practical websites, tools, and applications for real needs.</p>
            <a class="content-button" href="<?php echo portfolio_escape(portfolio_site_path('#contact')); ?>">Let's discuss your project</a>
        </section>
    </main>
    <footer class="content-footer">© <?php echo date('Y'); ?> Sheila Mwangi · <a href="<?php echo portfolio_escape(portfolio_site_path('blog/')); ?>">Read the blog</a></footer>
</body>
</html>
