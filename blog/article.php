<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/site.php';
require_once dirname(__DIR__) . '/includes/rich_text.php';

$slug = (string) ($_GET['slug'] ?? '');
$content = portfolio_read_content();
$article = null;
foreach ($content['articles'] ?? [] as $candidate) {
    if (is_array($candidate) && ($candidate['slug'] ?? '') === $slug
        && ($candidate['status'] ?? '') === 'published' && !empty($candidate['body'])) {
        $article = $candidate;
        break;
    }
}
if ($article === null) {
    foreach ($content['articles'] ?? [] as $candidate) {
        if (!is_array($candidate)) {
            continue;
        }
        $previousSlugs = is_array($candidate['previousSlugs'] ?? null) ? $candidate['previousSlugs'] : [];
        if (($candidate['status'] ?? '') === 'published'
            && !empty($candidate['body']) && in_array($slug, $previousSlugs, true)
            && preg_match('/\A[a-z0-9]+(?:-[a-z0-9]+)*\z/D', (string) ($candidate['slug'] ?? '')) === 1) {
            http_response_code(301);
            header('Location: ' . portfolio_site_path('blog/' . $candidate['slug'] . '/'));
            exit;
        }
    }
}
if ($article === null) {
    http_response_code(404);
    $title = 'Article not found | Shilamy_dev';
    $description = 'The requested article could not be found.';
    $body = '';
    $canonical = portfolio_site_url('blog/');
    $safeBody = '';
} else {
    $title = trim((string) ($article['metaTitle'] ?? '')) ?: (string) $article['title'];
    $description = trim((string) ($article['metaDescription'] ?? '')) ?: (string) ($article['excerpt'] ?? '');
    $canonical = portfolio_site_url('blog/' . rawurlencode((string) $article['slug']) . '/');
    $safeBody = portfolio_rich_text_html((string) $article['body']);
    $body = $safeBody;
}
$schema = $article === null ? null : [
    '@context' => 'https://schema.org',
    '@type' => 'BlogPosting',
    'headline' => (string) $article['title'],
    'description' => $description,
    'datePublished' => (string) ($article['publishedAt'] ?? ''),
    'dateModified' => (string) ($article['updatedAt'] ?? $article['publishedAt'] ?? ''),
    'author' => ['@type' => 'Person', 'name' => 'Sheila Mwangi'],
    'mainEntityOfPage' => $canonical,
];
$image = $article === null ? '' : trim((string) ($article['image'] ?? ''));
$imageUrl = filter_var($image, FILTER_VALIDATE_URL) !== false ? $image : portfolio_site_path($image);
if ($schema !== null && $image !== '') {
    $schema['image'] = $imageUrl;
}
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?php echo portfolio_escape($title); ?></title>
    <meta name="description" content="<?php echo portfolio_escape($description); ?>">
    <link rel="canonical" href="<?php echo portfolio_escape($canonical); ?>">
    <meta property="og:type" content="article">
    <meta property="og:title" content="<?php echo portfolio_escape($title); ?>">
    <meta property="og:description" content="<?php echo portfolio_escape($description); ?>">
    <meta property="og:url" content="<?php echo portfolio_escape($canonical); ?>">
    <?php if ($image !== ''): ?><meta property="og:image" content="<?php echo portfolio_escape($imageUrl); ?>"><?php endif; ?>
    <?php if ($schema !== null): ?><script type="application/ld+json"><?php echo json_encode($schema, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_SLASHES); ?></script><?php endif; ?>
    <link rel="stylesheet" href="<?php echo portfolio_escape(portfolio_site_path('content.css')); ?>">
</head>
<body>
    <header class="content-nav">
        <a class="content-brand" href="<?php echo portfolio_escape(portfolio_site_path()); ?>">SHILAMY_DEV <span>/ WRITING</span></a>
        <nav class="content-nav-links" aria-label="Main navigation">
            <a href="<?php echo portfolio_escape(portfolio_site_path('blog/')); ?>">All articles</a>
            <a href="<?php echo portfolio_escape(portfolio_site_path('resources/')); ?>">Resources</a>
        </nav>
    </header>
    <main class="content-shell content-main">
        <article class="content-article">
            <a class="content-back" href="<?php echo portfolio_escape(portfolio_site_path('blog/')); ?>">← All articles</a>
            <?php if ($article === null): ?>
                <h1>Article not found</h1>
                <p class="content-intro">This article may have been unpublished or moved.</p>
            <?php else: ?>
                <p class="content-kicker"><?php echo portfolio_escape($article['category'] ?? 'Article'); ?></p>
                <h1><?php echo portfolio_escape($article['title']); ?></h1>
                <p class="content-article-meta"><?php echo portfolio_escape($article['date'] ?? ''); ?></p>
                <?php
                ?>
                <?php if ($image !== ''): ?><img class="content-hero-image" src="<?php echo portfolio_escape($imageUrl); ?>" alt="<?php echo portfolio_escape($article['imageAlt'] ?? $article['title']); ?>"><?php endif; ?>
                <div class="rich-content"><?php echo $body; ?></div>
            <?php endif; ?>
        </article>
    </main>
    <footer class="content-footer">© <?php echo date('Y'); ?> Sheila Mwangi · <a href="<?php echo portfolio_escape(portfolio_site_path()); ?>">Portfolio</a></footer>
</body>
</html>
