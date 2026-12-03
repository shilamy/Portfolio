<?php
declare(strict_types=1);

require_once __DIR__ . '/shared.php';
require_once dirname(__DIR__) . '/includes/site.php';
require_once dirname(__DIR__) . '/includes/rich_text.php';

function admin_blog_slug(string $value): string
{
    $ascii = @iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $value);
    if ($ascii !== false) {
        $value = $ascii;
    }
    $slug = strtolower(trim((string) preg_replace('/[^a-zA-Z0-9]+/', '-', $value), '-'));
    return rtrim(substr($slug, 0, 120), '-');
}

function admin_blog_form(array $article, bool $isNew = false): string
{
    $id = $isNew ? '' : (string) ($article['id'] ?? '');
    $rawBody = (string) ($article['body'] ?? '');
    $safeBody = $rawBody === '' ? '' : portfolio_rich_text_html($rawBody);
    $externalUrl = (string) ($article['externalUrl'] ?? ($rawBody === '' ? ($article['link'] ?? '') : ''));
    $status = (string) ($article['status'] ?? ($rawBody === '' && $externalUrl !== '' ? 'external' : 'draft'));
    $html = '<details' . ($isNew ? ' id="new-post" open' : '') . ' class="record-editor"><summary>'
        . portfolio_escape($isNew ? 'Create a blog post' : (string) ($article['title'] ?? 'Untitled post')) . '</summary>';
    $html .= '<form method="post" enctype="multipart/form-data" class="editor-form"><input type="hidden" name="action" value="save_article">'
        . admin_csrf_input() . '<input type="hidden" name="id" value="' . portfolio_escape($id) . '">';
    $html .= admin_field('Post title', 'title', (string) ($article['title'] ?? ''), 'text', true);
    $html .= admin_field('URL slug', 'slug', (string) ($article['slug'] ?? ''), 'text', false, 'Leave blank to generate it from the title. Published URLs use /blog/your-slug/.');
    $html .= admin_field('Category', 'category', (string) ($article['category'] ?? ''), 'text', false);
    $html .= admin_field('Date label', 'date', (string) ($article['date'] ?? date('F Y')), 'text', false);
    $html .= admin_textarea('Short summary', 'excerpt', (string) ($article['excerpt'] ?? ''), true);
    $html .= '<div class="field field-full"><span>Article content</span><div class="editor-toolbar" role="toolbar" aria-label="Article formatting">'
        . '<button type="button" data-command="bold" aria-label="Bold"><strong>B</strong></button>'
        . '<button type="button" data-command="italic" aria-label="Italic"><em>I</em></button>'
        . '<button type="button" data-command="formatBlock" data-value="h2">Heading</button>'
        . '<button type="button" data-command="formatBlock" data-value="h3">Subheading</button>'
        . '<button type="button" data-command="insertUnorderedList">Bulleted list</button>'
        . '<button type="button" data-command="insertOrderedList">Numbered list</button>'
        . '<button type="button" data-command="formatBlock" data-value="blockquote">Quote</button>'
        . '<button type="button" data-command="createLink">Link</button></div>'
        . '<div class="rich-editor" contenteditable="true" role="textbox" aria-multiline="true" data-rich-editor>' . $safeBody . '</div>'
        . '<textarea class="rich-editor-source" name="body" aria-label="Article content source" hidden>'
        . portfolio_escape($safeBody) . '</textarea><small>Use the toolbar for headings, links, lists, and emphasis. Formatting is cleaned before publication.</small></div>';
    $html .= admin_field('Search result title', 'meta_title', (string) ($article['metaTitle'] ?? ''), 'text', false, 'Optional; leave blank to use the post title.');
    $html .= admin_textarea('Search result description', 'meta_description', (string) ($article['metaDescription'] ?? ''), false);
    $html .= admin_field('External article link (optional)', 'external_url', $externalUrl, 'url', false, 'Use this for an existing LinkedIn/Medium version or related reference.');
    $html .= admin_field('Current image path or URL', 'image', (string) ($article['image'] ?? ''), 'text', false, 'Optional cover image; or upload a JPEG, PNG, WebP, or GIF (up to 5 MB).');
    $html .= admin_image_preview((string) ($article['image'] ?? ''));
    $html .= admin_field('Image description (alt text)', 'image_alt', (string) ($article['imageAlt'] ?? ''), 'text', false);
    $html .= '<label class="field"><span>Upload cover image</span><input type="file" name="image_upload" accept="image/jpeg,image/png,image/webp,image/gif"></label>';
    $html .= '<label class="field"><span>Publication status</span><select name="status">';
    if ($status === 'external') {
        $html .= '<option value="external" selected>External link (portfolio card)</option>';
    }
    $html .= '<option value="draft"' . ($status === 'draft' ? ' selected' : '') . '>Draft (private)</option><option value="published"'
        . ($status === 'published' ? ' selected' : '') . '>Published</option></select></label>';
    $html .= '<div class="form-actions"><button class="button button-primary" type="submit">Save post</button></div></form>';
    if (!$isNew) {
        $html .= '<form method="post" class="delete-form" onsubmit="return confirm(\'Delete this article?\')"><input type="hidden" name="action" value="delete_article">'
            . admin_csrf_input() . '<input type="hidden" name="id" value="' . portfolio_escape($id) . '">'
            . '<button class="button button-danger" type="submit">Delete article</button></form>';
    }
    return $html . '</details>';
}

if (($_SESSION['admin_authenticated'] ?? false) !== true || !is_file(portfolio_storage_path('admin.json'))) {
    header('Location: ' . admin_url());
    exit;
}
$error = '';
$notice = (string) ($_SESSION['flash'] ?? '');
unset($_SESSION['flash']);
$content = portfolio_read_content();
$content['articles'] = is_array($content['articles'] ?? null) ? $content['articles'] : [];

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    try {
        admin_require_csrf();
        $action = admin_post('action');
        $id = admin_post('id');
        $index = null;
        if ($id !== '') {
            foreach ($content['articles'] as $articleIndex => $article) {
                if (($article['id'] ?? '') === $id) {
                    $index = $articleIndex;
                    break;
                }
            }
            if ($index === null) {
                throw new RuntimeException('This article no longer exists. Reload the page and try again.');
            }
        }

        if ($action === 'delete_article') {
            if ($index === null) {
                throw new RuntimeException('Choose an article to delete.');
            }
            array_splice($content['articles'], $index, 1);
        } elseif ($action === 'save_article') {
            $existing = $index === null ? [] : $content['articles'][$index];
            $title = admin_post('title');
            if ($title === '' || strlen($title) > 160) {
                throw new RuntimeException('Post title is required and must be 160 characters or fewer.');
            }
            $slug = admin_blog_slug(admin_post('slug') !== '' ? admin_post('slug') : $title);
            if ($slug === '' || preg_match('/\A[a-z0-9]+(?:-[a-z0-9]+)*\z/D', $slug) !== 1) {
                throw new RuntimeException('Enter a URL slug using lowercase letters, numbers, and hyphens.');
            }
            foreach ($content['articles'] as $otherIndex => $other) {
                if ($otherIndex !== $index && (($other['slug'] ?? '') === $slug
                    || in_array($slug, is_array($other['previousSlugs'] ?? null) ? $other['previousSlugs'] : [], true))) {
                    throw new RuntimeException('That URL slug is already in use by another article.');
                }
            }
            $excerpt = admin_post('excerpt');
            $category = admin_post('category');
            $metaTitle = admin_post('meta_title');
            $metaDescription = admin_post('meta_description');
            $date = admin_post('date');
            if ($excerpt === '' || strlen($excerpt) > 900) {
                throw new RuntimeException('Add a short summary of 900 characters or fewer.');
            }
            if (strlen($category) > 80 || strlen($date) > 80 || strlen($metaTitle) > 120 || strlen($metaDescription) > 320) {
                throw new RuntimeException('Category, date, or SEO metadata is too long.');
            }
            $body = portfolio_rich_text_html(admin_post('body'));
            $status = admin_post('status');
            if (!in_array($status, ['draft', 'published', 'external'], true)) {
                throw new RuntimeException('Choose Draft, Published, or External link as the post status.');
            }
            if ($status === 'published' && trim(strip_tags($body)) === '') {
                throw new RuntimeException('Add article content before publishing this post.');
            }
            $externalUrl = admin_valid_url(admin_post('external_url'), 'External article link');
            if ($status === 'external' && ($body !== '' || $externalUrl === '')) {
                throw new RuntimeException('External link status requires an external URL and no on-site article body.');
            }
            $currentImage = admin_post('image');
            $uploadError = (int) ($_FILES['image_upload']['error'] ?? UPLOAD_ERR_NO_FILE);
            $image = ($currentImage === '' && $uploadError === UPLOAD_ERR_NO_FILE)
                ? '' : admin_upload_image($currentImage);
            $publishedAt = (string) ($existing['publishedAt'] ?? '');
            if ($status === 'published' && $publishedAt === '') {
                $publishedAt = gmdate(DATE_ATOM);
            }
            $previousSlugs = is_array($existing['previousSlugs'] ?? null) ? $existing['previousSlugs'] : [];
            $oldSlug = (string) ($existing['slug'] ?? '');
            if ($oldSlug !== '' && $oldSlug !== $slug && !in_array($oldSlug, $previousSlugs, true)) {
                $previousSlugs[] = $oldSlug;
            }
            $entry = array_merge($existing, [
                'id' => $id !== '' ? $id : bin2hex(random_bytes(8)),
                'title' => $title,
                'slug' => $slug,
                'previousSlugs' => $previousSlugs,
                'excerpt' => $excerpt,
                'category' => $category,
                'date' => $date,
                'body' => $body,
                'metaTitle' => $metaTitle,
                'metaDescription' => $metaDescription,
                'externalUrl' => $externalUrl,
                'image' => $image,
                'imageAlt' => admin_post('image_alt'),
                'status' => $status,
                'publishedAt' => $publishedAt,
                'updatedAt' => gmdate(DATE_ATOM),
                'link' => $body !== '' ? portfolio_site_path('blog/' . $slug . '/') : $externalUrl,
                'secondaryLink' => '',
            ]);
            if ($index === null) {
                $content['articles'][] = $entry;
            } else {
                $content['articles'][$index] = $entry;
            }
        } else {
            throw new RuntimeException('Unknown blog action.');
        }

        portfolio_save_content($content);
        $_SESSION['flash'] = $action === 'delete_article' ? 'Article deleted.' : 'Post saved.';
        header('Location: ' . admin_url('blog.php'));
        exit;
    } catch (RuntimeException $exception) {
        $error = $exception->getMessage();
    }
}
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Manage Blog | Portfolio Admin</title>
    <link rel="stylesheet" href="admin.css">
    <script src="editor.js" defer></script>
</head>
<body>
    <?php echo admin_page_start('blog', 'Blog articles', 'Write original posts with a rich-text editor, SEO metadata, and shareable URLs. Drafts stay private.', 'New post', '#new-post'); ?>
        <?php if ($notice !== ''): ?><p class="notice notice-success" role="status"><?php echo portfolio_escape($notice); ?></p><?php endif; ?>
        <?php if ($error !== ''): ?><p class="notice notice-error" role="alert"><?php echo portfolio_escape($error); ?></p><?php endif; ?>
        <section class="content-section">
            <div class="section-heading"><div><h2>Posts</h2><p><?php echo count($content['articles']); ?> articles, including your existing external links</p></div></div>
            <div class="editor-list">
                <?php foreach ($content['articles'] as $article): ?>
                    <?php echo admin_blog_form($article); ?>
                <?php endforeach; ?>
                <?php echo admin_blog_form([], true); ?>
            </div>
        </section>
    <?php echo admin_page_end(); ?>
</body>
</html>
