<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/bootstrap.php';

ini_set('session.use_strict_mode', '1');
session_name('portfolio_admin');
$scriptName = str_replace('\\', '/', (string) ($_SERVER['SCRIPT_NAME'] ?? '/admin/index.php'));
$adminBasePath = rtrim(str_replace('\\', '/', dirname($scriptName)), '/');
if ($adminBasePath === '') {
    $adminBasePath = '/';
}
session_set_cookie_params([
    'lifetime' => 0,
    'path' => $adminBasePath,
    'secure' => isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
    'httponly' => true,
    'samesite' => 'Strict',
]);
session_start();

function admin_url(string $path = ''): string
{
    global $adminBasePath;
    $base = $adminBasePath === '/' ? '' : $adminBasePath;
    return $base . '/' . ltrim($path, '/');
}

function admin_icon(string $name): string
{
    $icons = [
        'dashboard' => '<rect x="3" y="3" width="8" height="8" rx="1.5"/><rect x="13" y="3" width="8" height="5" rx="1.5"/><rect x="13" y="10" width="8" height="11" rx="1.5"/><rect x="3" y="13" width="8" height="8" rx="1.5"/>',
        'projects' => '<rect x="3" y="4" width="18" height="16" rx="2"/><path d="M7 8h10M7 12h6M7 16h4"/>',
        'blog' => '<path d="M6 3h9l4 4v14H6a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2Z"/><path d="M14 3v5h5M8 12h8M8 16h8"/>',
        'resources' => '<path d="M3 7a2 2 0 0 1 2-2h5l2 2h7a2 2 0 0 1 2 2v9a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2Z"/><path d="M12 11v6m-3-3 3 3 3-3"/>',
        'profile' => '<circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/>',
        'external' => '<path d="M14 3h7v7M10 14 21 3"/><path d="M19 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V7a2 2 0 0 1 2-2h6"/>',
        'logout' => '<path d="M10 17l5-5-5-5M15 12H3"/><path d="M12 3h6a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-6"/>',
    ];
    return '<svg class="admin-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">'
        . ($icons[$name] ?? '') . '</svg>';
}

function admin_page_start(string $active, string $title, string $description, string $actionLabel = '', string $actionHref = ''): string
{
    $items = [
        ['dashboard', 'Overview', 'dashboard', admin_url()],
        ['projects', 'Projects', 'projects', admin_url('projects.php')],
        ['blog', 'Blog', 'blog', admin_url('blog.php')],
        ['resources', 'Resources', 'resources', admin_url('resources.php')],
        ['profile', 'Profile & skills', 'profile', admin_url('profile.php')],
    ];
    $html = '<div class="admin-app"><aside class="admin-sidebar" aria-label="Admin navigation"><div class="sidebar-header">'
        . '<a class="sidebar-brand" href="' . portfolio_escape(admin_url()) . '"><span class="sidebar-brand-mark">S</span><span>SHILAMY_DEV<small>PORTFOLIO ADMIN</small></span></a>'
        . '<button class="sidebar-toggle" type="button" aria-label="Show navigation" aria-expanded="false" aria-controls="admin-sidebar-nav" data-sidebar-toggle>'
        . '<svg class="sidebar-menu-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M4 6h16M4 12h16M4 18h16"/></svg>'
        . '<svg class="sidebar-x-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="m6 6 12 12M18 6 6 18"/></svg><span>Menu</span></button></div>'
        . '<p class="sidebar-label">WORKSPACE</p><nav class="sidebar-nav" id="admin-sidebar-nav">';
    foreach ($items as $item) {
        $isActive = $active === $item[0];
        $html .= '<a class="sidebar-link' . ($isActive ? ' active' : '') . '" href="' . portfolio_escape($item[3]) . '"'
            . ($isActive ? ' aria-current="page"' : '') . '>' . admin_icon($item[2]) . '<span>' . portfolio_escape($item[1]) . '</span></a>';
    }
    $html .= '<a class="sidebar-link sidebar-mobile-action" href="../" target="_blank" rel="noopener noreferrer">'
        . admin_icon('external') . '<span>View site</span></a>'
        . '<form class="sidebar-mobile-action" method="post" action="' . portfolio_escape(admin_url()) . '"><input type="hidden" name="action" value="logout">'
        . admin_csrf_input() . '<button class="sidebar-link sidebar-signout-button" type="submit">'
        . admin_icon('logout') . '<span>Sign out</span></button></form>';
    $html .= '</nav><div class="sidebar-footer"><a class="sidebar-link" href="../" target="_blank" rel="noopener noreferrer">'
        . admin_icon('external') . '<span>View portfolio</span></a></div></aside>'
        . '<div class="admin-main"><header class="admin-topbar"><div class="admin-breadcrumb">SHILAMY_DEV <span>/</span> Admin</div>'
        . '<div class="admin-top-actions"><div class="admin-account-menu" data-admin-account-menu>'
        . '<button class="admin-account-toggle" type="button" aria-label="Show account menu" aria-expanded="false" aria-controls="admin-account-dropdown" data-account-toggle>'
        . '<span class="admin-avatar">' . admin_icon('profile') . '</span><span class="admin-account-name">Admin</span>'
        . '<svg class="admin-account-chevron" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m5 7.5 5 5 5-5"/></svg></button>'
        . '<div class="admin-account-dropdown" id="admin-account-dropdown" hidden>'
        . '<a class="account-dropdown-link" href="' . portfolio_escape(admin_url('profile.php')) . '">' . admin_icon('profile') . '<span>Profile & skills</span></a>'
        . '<a class="account-dropdown-link" href="../" target="_blank" rel="noopener noreferrer">' . admin_icon('external') . '<span>View site</span></a>'
        . '<form method="post" action="' . portfolio_escape(admin_url()) . '"><input type="hidden" name="action" value="logout">'
        . admin_csrf_input() . '<button class="account-dropdown-link account-signout" type="submit">' . admin_icon('logout') . '<span>Sign out</span></button></form>'
        . '</div></div></div></header>'
        . '<main class="admin-content"><div class="admin-page-heading"><div><p class="eyebrow">CONTENT MANAGER</p><h1>'
        . portfolio_escape($title) . '</h1><p>' . portfolio_escape($description) . '</p></div>';
    if ($actionLabel !== '' && $actionHref !== '') {
        $html .= '<a class="button button-primary" href="' . portfolio_escape($actionHref) . '">' . portfolio_escape($actionLabel) . '</a>';
    }
    return $html . '</div>';
}

function admin_page_end(): string
{
    return '</main></div></div><script src="panel.js" defer></script>';
}

function admin_post(string $key): string
{
    $value = $_POST[$key] ?? '';
    return is_string($value) ? trim($value) : '';
}

function admin_require_csrf(): void
{
    $submitted = admin_post('csrf');
    $expected = $_SESSION['csrf_token'] ?? '';
    if (!is_string($expected) || $expected === '' || !hash_equals($expected, $submitted)) {
        throw new RuntimeException('Your session expired. Reload the page and try again.');
    }
}

function admin_require_login(): void
{
    if (($_SESSION['admin_authenticated'] ?? false) !== true || !is_file(portfolio_storage_path('admin.json'))) {
        throw new RuntimeException('Please sign in before making changes.');
    }
}

function admin_valid_url(string $value, string $label, bool $required = false): string
{
    $value = trim($value);
    if ($value === '') {
        if ($required) {
            throw new RuntimeException($label . ' is required.');
        }
        return '';
    }
    if (filter_var($value, FILTER_VALIDATE_URL) === false) {
        throw new RuntimeException($label . ' must be a complete http or https URL.');
    }
    $scheme = strtolower((string) parse_url($value, PHP_URL_SCHEME));
    if (!in_array($scheme, ['http', 'https'], true)) {
        throw new RuntimeException($label . ' must use http or https.');
    }
    return $value;
}

function admin_image_value(string $value): string
{
    $value = trim($value);
    if (preg_match('#^assets/[A-Za-z0-9 _().,-]+(?:/[A-Za-z0-9 _().,-]+)*$#D', $value) === 1
        && strpos($value, '..') === false) {
        return $value;
    }
    return admin_valid_url($value, 'Image path', true);
}

function admin_upload_image(string $currentImage): string
{
    if (!isset($_FILES['image_upload']) || !is_array($_FILES['image_upload'])) {
        return admin_image_value($currentImage);
    }

    $file = $_FILES['image_upload'];
    $error = (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE);
    if ($error === UPLOAD_ERR_NO_FILE) {
        return admin_image_value($currentImage);
    }
    if ($error !== UPLOAD_ERR_OK || !isset($file['tmp_name'], $file['size'])
        || !is_uploaded_file((string) $file['tmp_name'])) {
        throw new RuntimeException('The image upload failed. Please choose the image again.');
    }
    if ((int) $file['size'] > 5 * 1024 * 1024) {
        throw new RuntimeException('Images must be 5 MB or smaller.');
    }

    $imageInfo = @getimagesize((string) $file['tmp_name']);
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file((string) $file['tmp_name']);
    $extensions = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
        'image/gif' => 'gif',
    ];
    if ($imageInfo === false || !isset($extensions[$mime])) {
        throw new RuntimeException('Only valid JPEG, PNG, WebP, or GIF images can be uploaded.');
    }

    $directory = dirname(__DIR__) . '/assets/uploads';
    if (!is_dir($directory) || !is_writable($directory)) {
        throw new RuntimeException('The assets/uploads folder must exist and be writable by PHP.');
    }
    $filename = bin2hex(random_bytes(12)) . '.' . $extensions[$mime];
    if (!move_uploaded_file((string) $file['tmp_name'], $directory . '/' . $filename)) {
        throw new RuntimeException('The uploaded image could not be saved.');
    }
    return 'assets/uploads/' . $filename;
}

function admin_field(string $label, string $name, string $value, string $type = 'text', bool $required = false, string $help = ''): string
{
    $requiredAttribute = $required ? ' required' : '';
    $html = '<label class="field"><span>' . portfolio_escape($label) . '</span><input type="' . portfolio_escape($type)
        . '" name="' . portfolio_escape($name) . '" value="' . portfolio_escape($value) . '"' . $requiredAttribute . '>';
    if ($help !== '') {
        $html .= '<small>' . portfolio_escape($help) . '</small>';
    }
    return $html . '</label>';
}

function admin_textarea(string $label, string $name, string $value, bool $required = false): string
{
    return '<label class="field field-full"><span>' . portfolio_escape($label) . '</span><textarea name="' . portfolio_escape($name)
        . '"' . ($required ? ' required' : '') . '>' . portfolio_escape($value) . '</textarea></label>';
}

function admin_csrf_input(): string
{
    return '<input type="hidden" name="csrf" value="' . portfolio_escape($_SESSION['csrf_token'] ?? '') . '">';
}

function admin_image_preview(string $value): string
{
    $value = trim($value);
    $isLocalImage = preg_match('#^assets/[A-Za-z0-9 _().,-]+(?:/[A-Za-z0-9 _().,-]+)*$#D', $value) === 1
        && strpos($value, '..') === false;
    $scheme = strtolower((string) parse_url($value, PHP_URL_SCHEME));
    $isRemoteImage = filter_var($value, FILTER_VALIDATE_URL) !== false && in_array($scheme, ['http', 'https'], true);
    if (!$isLocalImage && !$isRemoteImage) {
        return '';
    }
    return '<img class="image-preview" src="' . portfolio_escape($value) . '" alt="Current image preview" loading="lazy">';
}
