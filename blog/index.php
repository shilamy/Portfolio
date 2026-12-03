<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/site.php';

$content = portfolio_read_content();
$articles = array_values(array_filter(
    $content['articles'] ?? [],
    static function ($article): bool {
        return is_array($article) && ($article['status'] ?? '') === 'published'
            && !empty($article['slug']) && !empty($article['body']);
    }
));
usort($articles, static function (array $a, array $b): int {
    return strcmp((string) ($b['publishedAt'] ?? ''), (string) ($a['publishedAt'] ?? ''));
});
$externalArticles = array_values(array_filter(
    $content['articles'] ?? [],
    static function ($article): bool {
        if (!is_array($article) || !empty($article['body'])) {
            return false;
        }
        $url = (string) ($article['link'] ?? '');
        return filter_var($url, FILTER_VALIDATE_URL) !== false
            && in_array(strtolower((string) parse_url($url, PHP_URL_SCHEME)), ['http', 'https'], true);
    }
));
$title = 'Articles & Blog | Shilamy_dev';
$description = 'Practical articles and ideas on software development, AI, learning, and technology by Sheila Mwangi.';
$canonical = portfolio_site_url('blog/');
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
        <a class="content-brand" href="<?php echo portfolio_escape(portfolio_site_path()); ?>">SHILAMY_DEV <span>/ WRITING</span></a>
        <nav class="content-nav-links" aria-label="Main navigation">
            <a href="<?php echo portfolio_escape(portfolio_site_path()); ?>">Portfolio</a>
            <a href="<?php echo portfolio_escape(portfolio_site_path('resources/')); ?>">Resources</a>
        </nav>
    </header>
    <main class="content-shell content-main">
        <p class="content-kicker">Ideas, lessons &amp; experiments</p>
        <h1>Articles &amp; Blog</h1>
        <p class="content-intro">Notes on building useful software, exploring technology, and learning along the way.</p>
        <?php if ($articles || $externalArticles): ?>
            <div class="content-grid">
                <?php foreach ($articles as $article): ?>
                    <?php
                    $slug = (string) $article['slug'];
                    $image = trim((string) ($article['image'] ?? ''));
                    $imageUrl = filter_var($image, FILTER_VALIDATE_URL) !== false ? $image : portfolio_site_path($image);
                    $articleUrl = portfolio_site_path('blog/' . rawurlencode($slug) . '/');
                    ?>
                    <article class="content-card">
                        <?php if ($image !== ''): ?><img src="<?php echo portfolio_escape($imageUrl); ?>" alt="<?php echo portfolio_escape($article['imageAlt'] ?? $article['title']); ?>" loading="lazy"><?php endif; ?>
                        <div class="content-card-body">
                            <p class="content-card-meta"><?php echo portfolio_escape(implode(' · ', array_filter([(string) ($article['date'] ?? ''), (string) ($article['category'] ?? '')]))); ?></p>
                            <h2><?php echo portfolio_escape($article['title'] ?? 'Untitled article'); ?></h2>
                            <p><?php echo portfolio_escape($article['excerpt'] ?? ''); ?></p>
                            <a class="content-link" href="<?php echo portfolio_escape($articleUrl); ?>">Read article</a>
                        </div>
                    </article>
                <?php endforeach; ?>
                <?php foreach ($externalArticles as $article): ?>
                    <?php
                    $image = trim((string) ($article['image'] ?? ''));
                    $imageUrl = filter_var($image, FILTER_VALIDATE_URL) !== false ? $image : portfolio_site_path($image);
                    $articleUrl = (string) $article['link'];
                    ?>
                    <article class="content-card">
                        <?php if ($image !== ''): ?><img src="<?php echo portfolio_escape($imageUrl); ?>" alt="<?php echo portfolio_escape($article['imageAlt'] ?? $article['title']); ?>" loading="lazy"><?php endif; ?>
                        <div class="content-card-body">
                            <p class="content-card-meta"><?php echo portfolio_escape(implode(' · ', array_filter([(string) ($article['date'] ?? ''), (string) ($article['category'] ?? '')]))); ?></p>
                            <h2><?php echo portfolio_escape($article['title'] ?? 'Untitled article'); ?></h2>
                            <p><?php echo portfolio_escape($article['excerpt'] ?? ''); ?></p>
                            <a class="content-link" href="<?php echo portfolio_escape($articleUrl); ?>" target="_blank" rel="noopener noreferrer">Read on the original site ↗</a>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <p class="content-empty">New articles are on the way. Please check back soon.</p>
        <?php endif; ?>
    </main>
    <footer class="content-footer">© <?php echo date('Y'); ?> Sheila Mwangi · <a href="<?php echo portfolio_escape(portfolio_site_path('resources/')); ?>">Browse resources</a></footer>
</body>
</html>
