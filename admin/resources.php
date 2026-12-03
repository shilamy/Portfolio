<?php
declare(strict_types=1);

require_once __DIR__ . '/shared.php';
require_once dirname(__DIR__) . '/includes/site.php';

function admin_resource_slug(string $value): string
{
    $ascii = @iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $value);
    if ($ascii !== false) {
        $value = $ascii;
    }
    return rtrim(substr(strtolower(trim((string) preg_replace('/[^a-zA-Z0-9]+/', '-', $value), '-')), 0, 120), '-');
}

function admin_resource_upload(array $current): array
{
    if (!isset($_FILES['resource_file']) || !is_array($_FILES['resource_file'])) {
        return ['file' => (string) ($current['file'] ?? ''), 'fileName' => (string) ($current['fileName'] ?? ''), 'path' => ''];
    }
    $upload = $_FILES['resource_file'];
    $error = (int) ($upload['error'] ?? UPLOAD_ERR_NO_FILE);
    if ($error === UPLOAD_ERR_NO_FILE) {
        return ['file' => (string) ($current['file'] ?? ''), 'fileName' => (string) ($current['fileName'] ?? ''), 'path' => ''];
    }
    if ($error !== UPLOAD_ERR_OK || !isset($upload['tmp_name'], $upload['size'])
        || !is_uploaded_file((string) $upload['tmp_name'])) {
        throw new RuntimeException('The resource upload failed. Please choose the file again.');
    }
    if ((int) $upload['size'] < 1 || (int) $upload['size'] > 25 * 1024 * 1024) {
        throw new RuntimeException('Resource files must be larger than 0 bytes and no larger than 25 MB.');
    }

    $originalName = basename(str_replace('\\', '/', (string) ($upload['name'] ?? '')));
    $extension = strtolower((string) pathinfo($originalName, PATHINFO_EXTENSION));
    if (!in_array($extension, ['zip', 'pdf'], true)) {
        throw new RuntimeException('Upload a ZIP package or PDF document. Put site templates and scripts inside a ZIP.');
    }
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file((string) $upload['tmp_name']);
    $expectedMime = $extension === 'pdf' ? 'application/pdf' : ['application/zip', 'application/x-zip-compressed'];
    $mimeMatches = $extension === 'pdf' ? $mime === $expectedMime : in_array($mime, $expectedMime, true);
    if (!$mimeMatches) {
        throw new RuntimeException('The uploaded file content does not match its .zip or .pdf extension.');
    }
    $handle = fopen((string) $upload['tmp_name'], 'rb');
    $signature = $handle === false ? false : fread($handle, 8);
    if (is_resource($handle)) {
        fclose($handle);
    }
    $validSignature = $extension === 'pdf'
        ? is_string($signature) && strpos($signature, '%PDF-') === 0
        : is_string($signature) && in_array(substr($signature, 0, 4), ["PK\x03\x04", "PK\x05\x06", "PK\x07\x08"], true);
    if (!$validSignature) {
        throw new RuntimeException('The uploaded file is not a valid PDF or ZIP package.');
    }

    $directory = portfolio_storage_path('resources');
    if (!is_dir($directory) && !@mkdir($directory, 0700, true) && !is_dir($directory)) {
        throw new RuntimeException('The private resource storage folder could not be created.');
    }
    if (!is_writable($directory)) {
        throw new RuntimeException('The private resource storage folder is not writable by PHP.');
    }
    $storedName = bin2hex(random_bytes(16)) . '.' . $extension;
    $storedPath = $directory . '/' . $storedName;
    if (!move_uploaded_file((string) $upload['tmp_name'], $storedPath)) {
        throw new RuntimeException('The resource file could not be saved.');
    }
    @chmod($storedPath, 0600);

    $safeStem = (string) preg_replace('/[^A-Za-z0-9._-]+/', '-', pathinfo($originalName, PATHINFO_FILENAME));
    $safeStem = substr(trim($safeStem, '.-_'), 0, 100);
    $downloadName = ($safeStem !== '' ? $safeStem : 'download') . '.' . $extension;
    return ['file' => $storedName, 'fileName' => $downloadName, 'path' => $storedPath];
}

function admin_resource_form(array $resource, bool $isNew = false): string
{
    $id = $isNew ? '' : (string) ($resource['id'] ?? '');
    $status = (string) ($resource['status'] ?? 'draft');
    $fileName = (string) ($resource['fileName'] ?? '');
    $html = '<details' . ($isNew ? ' id="new-resource" open' : '') . ' class="record-editor"><summary>'
        . portfolio_escape($isNew ? 'Add a downloadable resource' : (string) ($resource['title'] ?? 'Untitled resource')) . '</summary>';
    $html .= '<form method="post" enctype="multipart/form-data" class="editor-form"><input type="hidden" name="action" value="save_resource">'
        . admin_csrf_input() . '<input type="hidden" name="id" value="' . portfolio_escape($id) . '">';
    $html .= admin_field('Resource title', 'title', (string) ($resource['title'] ?? ''), 'text', true);
    $html .= admin_field('URL slug', 'slug', (string) ($resource['slug'] ?? ''), 'text', false, 'Leave blank to generate it from the title.');
    $html .= admin_field('Category', 'category', (string) ($resource['category'] ?? ''), 'text', true);
    $html .= admin_textarea('Description and getting-started notes', 'description', (string) ($resource['description'] ?? ''), true);
    $html .= admin_field('Search result title', 'meta_title', (string) ($resource['metaTitle'] ?? ''), 'text', false, 'Optional; leave blank to use the resource title.');
    $html .= admin_textarea('Search result description', 'meta_description', (string) ($resource['metaDescription'] ?? ''), false);
    $html .= admin_field('Tags (comma separated)', 'tags', implode(', ', $resource['tags'] ?? []));
    $html .= admin_field('Live demo URL (optional)', 'demo_url', (string) ($resource['demoUrl'] ?? ''), 'url');
    $html .= '<label class="field"><span>Download file ' . ($fileName !== '' ? '(current: ' . portfolio_escape($fileName) . ')' : '') . '</span>'
        . '<input type="file" name="resource_file" accept=".zip,.pdf,application/zip,application/pdf"'
        . '><small>ZIP packages for templates/tools/scripts or PDF guides; maximum 25 MB. Files are delivered as downloads and never executed.</small></label>';
    $html .= admin_field('Current cover image path or URL', 'image', (string) ($resource['image'] ?? ''), 'text', false, 'Optional; or upload a JPEG, PNG, WebP, or GIF (up to 5 MB).');
    $html .= admin_image_preview((string) ($resource['image'] ?? ''));
    $html .= admin_field('Image description (alt text)', 'image_alt', (string) ($resource['imageAlt'] ?? ''), 'text', false);
    $html .= '<label class="field"><span>Upload cover image</span><input type="file" name="image_upload" accept="image/jpeg,image/png,image/webp,image/gif"></label>';
    $html .= '<label class="field"><span>Publication status</span><select name="status"><option value="draft"'
        . ($status === 'draft' ? ' selected' : '') . '>Draft (private)</option><option value="published"'
        . ($status === 'published' ? ' selected' : '') . '>Published</option></select></label>';
    $html .= '<div class="form-actions"><button class="button button-primary" type="submit">Save resource</button></div></form>';
    if (!$isNew) {
        $html .= '<form method="post" class="delete-form" onsubmit="return confirm(\'Delete this resource?\')"><input type="hidden" name="action" value="delete_resource">'
            . admin_csrf_input() . '<input type="hidden" name="id" value="' . portfolio_escape($id) . '">'
            . '<button class="button button-danger" type="submit">Delete resource</button></form>';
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
$content['resources'] = is_array($content['resources'] ?? null) ? $content['resources'] : [];
$pendingUpload = '';
$oldFileToRemove = '';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    try {
        admin_require_csrf();
        $action = admin_post('action');
        $id = admin_post('id');
        $index = null;
        if ($id !== '') {
            foreach ($content['resources'] as $resourceIndex => $resource) {
                if (($resource['id'] ?? '') === $id) {
                    $index = $resourceIndex;
                    break;
                }
            }
            if ($index === null) {
                throw new RuntimeException('This resource no longer exists. Reload the page and try again.');
            }
        }

        if ($action === 'delete_resource') {
            if ($index === null) {
                throw new RuntimeException('Choose a resource to delete.');
            }
            $oldFileToRemove = (string) ($content['resources'][$index]['file'] ?? '');
            array_splice($content['resources'], $index, 1);
        } elseif ($action === 'save_resource') {
            $existing = $index === null ? [] : $content['resources'][$index];
            $title = admin_post('title');
            $category = admin_post('category');
            $description = admin_post('description');
            if ($title === '' || strlen($title) > 160 || $category === '' || strlen($category) > 80
                || $description === '' || strlen($description) > 3000) {
                throw new RuntimeException('Add a title, category, and description within the field limits.');
            }
            $slug = admin_resource_slug(admin_post('slug') !== '' ? admin_post('slug') : $title);
            if ($slug === '' || preg_match('/\A[a-z0-9]+(?:-[a-z0-9]+)*\z/D', $slug) !== 1) {
                throw new RuntimeException('Enter a URL slug using lowercase letters, numbers, and hyphens.');
            }
            foreach ($content['resources'] as $otherIndex => $other) {
                if ($otherIndex !== $index && (($other['slug'] ?? '') === $slug
                    || in_array($slug, is_array($other['previousSlugs'] ?? null) ? $other['previousSlugs'] : [], true))) {
                    throw new RuntimeException('That URL slug is already in use by another resource.');
                }
            }
            $metaTitle = admin_post('meta_title');
            $metaDescription = admin_post('meta_description');
            if (strlen($metaTitle) > 120 || strlen($metaDescription) > 320) {
                throw new RuntimeException('Search result title or description is too long.');
            }
            $status = admin_post('status');
            if (!in_array($status, ['draft', 'published'], true)) {
                throw new RuntimeException('Choose Draft or Published as the resource status.');
            }
            $file = admin_resource_upload($existing);
            $pendingUpload = $file['path'];
            if ($status === 'published' && $file['file'] === '') {
                throw new RuntimeException('Upload a ZIP or PDF before publishing this resource.');
            }
            if ($file['file'] !== (string) ($existing['file'] ?? '')) {
                $oldFileToRemove = (string) ($existing['file'] ?? '');
            }
            $previousSlugs = is_array($existing['previousSlugs'] ?? null) ? $existing['previousSlugs'] : [];
            $oldSlug = (string) ($existing['slug'] ?? '');
            if ($oldSlug !== '' && $oldSlug !== $slug && !in_array($oldSlug, $previousSlugs, true)) {
                $previousSlugs[] = $oldSlug;
            }
            $tags = array_values(array_filter(array_map('trim', explode(',', admin_post('tags')))));
            if (strlen(admin_post('tags')) > 500) {
                throw new RuntimeException('Resource tags are too long.');
            }
            $currentImage = admin_post('image');
            $imageUploadError = (int) ($_FILES['image_upload']['error'] ?? UPLOAD_ERR_NO_FILE);
            $image = ($currentImage === '' && $imageUploadError === UPLOAD_ERR_NO_FILE)
                ? '' : admin_upload_image($currentImage);
            $demoUrl = admin_valid_url(admin_post('demo_url'), 'Live demo URL');
            $entry = array_merge($existing, [
                'id' => $id !== '' ? $id : bin2hex(random_bytes(8)),
                'title' => $title,
                'slug' => $slug,
                'previousSlugs' => $previousSlugs,
                'category' => $category,
                'description' => $description,
                'metaTitle' => $metaTitle,
                'metaDescription' => $metaDescription,
                'tags' => $tags,
                'demoUrl' => $demoUrl,
                'file' => $file['file'],
                'fileName' => $file['fileName'],
                'image' => $image,
                'imageAlt' => admin_post('image_alt'),
                'status' => $status,
                'updatedAt' => gmdate(DATE_ATOM),
            ]);
            if ($index === null) {
                $content['resources'][] = $entry;
            } else {
                $content['resources'][$index] = $entry;
            }
        } else {
            throw new RuntimeException('Unknown resource action.');
        }

        portfolio_save_content($content);
        $pendingUpload = '';
        if ($oldFileToRemove !== '' && preg_match('/\A[a-f0-9]{32}\.(?:zip|pdf)\z/D', $oldFileToRemove) === 1) {
            $oldPath = portfolio_storage_path('resources/' . $oldFileToRemove);
            if (is_file($oldPath) && !@unlink($oldPath)) {
                error_log('Could not remove replaced or deleted resource file: ' . $oldPath);
            }
        }
        $_SESSION['flash'] = $action === 'delete_resource' ? 'Resource deleted.' : 'Resource saved.';
        header('Location: ' . admin_url('resources.php'));
        exit;
    } catch (RuntimeException $exception) {
        if ($pendingUpload !== '' && is_file($pendingUpload)) {
            @unlink($pendingUpload);
        }
        $error = $exception->getMessage();
    }
}
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Manage Resources | Portfolio Admin</title>
    <link rel="stylesheet" href="admin.css">
</head>
<body>
    <?php echo admin_page_start('resources', 'Templates, tools & downloads', 'Publish searchable resource pages with ZIP/PDF downloads and optional live demos. Uploads are served only as downloads.', 'Add resource', '#new-resource'); ?>
        <?php if ($notice !== ''): ?><p class="notice notice-success" role="status"><?php echo portfolio_escape($notice); ?></p><?php endif; ?>
        <?php if ($error !== ''): ?><p class="notice notice-error" role="alert"><?php echo portfolio_escape($error); ?></p><?php endif; ?>
        <section class="content-section">
            <div class="section-heading"><div><h2>Resources</h2><p><?php echo count($content['resources']); ?> resources</p></div></div>
            <div class="editor-list">
                <?php foreach ($content['resources'] as $resource): ?>
                    <?php echo admin_resource_form($resource); ?>
                <?php endforeach; ?>
                <?php echo admin_resource_form([], true); ?>
            </div>
        </section>
    <?php echo admin_page_end(); ?>
</body>
</html>
