<?php
declare(strict_types=1);

require_once __DIR__ . '/shared.php';

function admin_login_rate_limit(string $result = 'check'): bool
{
    $path = portfolio_storage_path('login-attempts.json');
    $handle = @fopen($path, 'c+');
    if ($handle === false || !flock($handle, LOCK_EX)) {
        if (is_resource($handle)) {
            fclose($handle);
        }
        throw new RuntimeException('Sign-in protection storage is unavailable.');
    }

    rewind($handle);
    $raw = stream_get_contents($handle);
    $attempts = $raw === '' ? [] : json_decode((string) $raw, true);
    if (!is_array($attempts)) {
        flock($handle, LOCK_UN);
        fclose($handle);
        throw new RuntimeException('Sign-in protection storage is invalid.');
    }

    $now = time();
    $key = hash('sha256', (string) ($_SERVER['REMOTE_ADDR'] ?? 'unknown'));
    $record = $attempts[$key] ?? ['count' => 0, 'window' => $now, 'locked_until' => 0];
    $locked = (int) ($record['locked_until'] ?? 0) > $now;

    if ($result === 'failure' && !$locked) {
        if ($now - (int) ($record['window'] ?? 0) > 900) {
            $record = ['count' => 0, 'window' => $now, 'locked_until' => 0];
        }
        $record['count'] = (int) ($record['count'] ?? 0) + 1;
        if ($record['count'] >= 5) {
            $record['count'] = 0;
            $record['locked_until'] = $now + 900;
        }
        $attempts[$key] = $record;
    } elseif ($result === 'success') {
        unset($attempts[$key]);
    }

    foreach ($attempts as $attemptKey => $attempt) {
        if ($now - (int) ($attempt['window'] ?? 0) > 86400) {
            unset($attempts[$attemptKey]);
        }
    }

    if ($result !== 'check') {
        $json = json_encode($attempts);
        rewind($handle);
        $written = $json !== false && ftruncate($handle, 0) && fwrite($handle, $json) === strlen($json);
        if (!$written) {
            flock($handle, LOCK_UN);
            fclose($handle);
            throw new RuntimeException('Sign-in protection could not save its state.');
        }
        @chmod($path, 0600);
    }

    flock($handle, LOCK_UN);
    fclose($handle);
    return !$locked;
}

function admin_clean_text(string $key, string $label, int $maxLength, bool $required = true): string
{
    $value = admin_post($key);
    if ($required && $value === '') {
        throw new RuntimeException($label . ' is required.');
    }
    if (strlen($value) > $maxLength) {
        throw new RuntimeException($label . ' is too long.');
    }
    return $value;
}

function admin_save_entry(array &$content, string $type): void
{
    $isProject = $type === 'project';
    $collection = $isProject ? 'projects' : 'articles';
    $id = admin_post('id');
    $existingIndex = null;
    if ($id !== '') {
        foreach ($content[$collection] as $index => $entry) {
            if (($entry['id'] ?? '') === $id) {
                $existingIndex = $index;
                break;
            }
        }
        if ($existingIndex === null) {
            throw new RuntimeException('This item no longer exists. Reload the page and try again.');
        }
    } else {
        $id = bin2hex(random_bytes(8));
    }

    $currentImage = admin_clean_text('image', 'Image path', 500, false);
    $uploadError = (int) ($_FILES['image_upload']['error'] ?? UPLOAD_ERR_NO_FILE);
    if ($currentImage === '' && $uploadError === UPLOAD_ERR_NO_FILE) {
        throw new RuntimeException('Choose an image path or upload an image.');
    }
    if ($isProject) {
        $category = admin_post('category');
        if (!in_array($category, ['web', 'design', 'fullstack'], true)) {
            throw new RuntimeException('Choose a valid project category.');
        }
        $entry = [
            'id' => $id,
            'title' => admin_clean_text('title', 'Title', 120),
            'description' => admin_clean_text('description', 'Description', 700),
            'category' => $category,
            'image' => '',
            'imageAlt' => admin_clean_text('image_alt', 'Image description', 200, false),
            'link' => admin_valid_url(admin_clean_text('link', 'Project link', 1000, false), 'Project link'),
            'technologies' => array_values(array_filter(array_map('trim', explode(',', admin_clean_text('technologies', 'Technologies', 300, false))))),
        ];
    } else {
        $entry = [
            'id' => $id,
            'title' => admin_clean_text('title', 'Title', 160),
            'excerpt' => admin_clean_text('excerpt', 'Summary', 900),
            'category' => admin_clean_text('category', 'Category', 80),
            'date' => admin_clean_text('date', 'Date or label', 80, false),
            'image' => '',
            'imageAlt' => admin_clean_text('image_alt', 'Image description', 200, false),
            'link' => admin_valid_url(admin_clean_text('link', 'Article link', 1000, false), 'Article link'),
            'secondaryLink' => admin_valid_url(admin_clean_text('secondary_link', 'Second article link', 1000, false), 'Second article link'),
        ];
    }

    $entry['image'] = admin_upload_image($currentImage);
    if ($existingIndex === null) {
        $content[$collection][] = $entry;
    } else {
        $content[$collection][$existingIndex] = $entry;
    }
}

function admin_parse_skill_lines(string $key, string $label): array
{
    $value = admin_clean_text($key, $label, 1500);
    $skills = [];
    foreach (preg_split('/\r\n|\r|\n/', $value) as $line) {
        $line = trim($line);
        if ($line === '') {
            continue;
        }
        $parts = array_map('trim', explode('|', $line));
        if (count($parts) !== 2 || $parts[0] === '' || strlen($parts[0]) > 80
            || filter_var($parts[1], FILTER_VALIDATE_INT) === false
            || (int) $parts[1] < 0 || (int) $parts[1] > 100) {
            throw new RuntimeException($label . ' entries must use "Skill name | 0-100", one per line.');
        }
        $skills[] = ['name' => $parts[0], 'level' => (int) $parts[1]];
    }
    if (!$skills) {
        throw new RuntimeException($label . ' needs at least one skill.');
    }
    return $skills;
}

function admin_save_profile(array &$content): void
{
    $content['profile'] = [
        'heroDescription' => admin_clean_text('hero_description', 'Hero introduction', 700),
        'aboutHeading' => admin_clean_text('about_heading', 'About heading', 160),
        'aboutText' => admin_clean_text('about_text', 'About text', 1200),
    ];
}

function admin_save_skills(array &$content): void
{
    $content['skills'] = [
        'Frontend' => admin_parse_skill_lines('frontend_skills', 'Frontend skills'),
        'Backend' => admin_parse_skill_lines('backend_skills', 'Backend skills'),
    ];
    $tags = array_values(array_filter(array_map('trim', explode(',', admin_clean_text('tech_tags', 'Technology tags', 500)))));
    if (!$tags) {
        throw new RuntimeException('Add at least one technology tag.');
    }
    $content['techTags'] = $tags;
}

function admin_delete_entry(array &$content, string $type): void
{
    $collection = $type === 'project' ? 'projects' : 'articles';
    $id = admin_post('id');
    $remaining = array_values(array_filter(
        $content[$collection],
        static function ($entry) use ($id): bool {
            return ($entry['id'] ?? '') !== $id;
        }
    ));
    if (count($remaining) === count($content[$collection])) {
        throw new RuntimeException('This item no longer exists.');
    }
    $content[$collection] = $remaining;
}

function admin_skill_lines(array $skills): string
{
    return implode("\n", array_map(
        static function ($skill): string {
            return (string) ($skill['name'] ?? '') . ' | ' . (string) ($skill['level'] ?? '');
        },
        $skills
    ));
}

function admin_profile_form(array $profile): string
{
    return '<form method="post" class="record-editor editor-form profile-form"><input type="hidden" name="action" value="save_profile">'
        . admin_csrf_input()
        . admin_textarea('Hero introduction', 'hero_description', (string) ($profile['heroDescription'] ?? ''), true)
        . admin_field('About heading', 'about_heading', (string) ($profile['aboutHeading'] ?? ''), 'text', true)
        . admin_textarea('About text', 'about_text', (string) ($profile['aboutText'] ?? ''), true)
        . '<div class="form-actions"><button class="button button-primary" type="submit">Save profile</button></div></form>';
}

function admin_skills_form(array $skills, array $techTags): string
{
    return '<form method="post" class="record-editor editor-form profile-form"><input type="hidden" name="action" value="save_skills">'
        . admin_csrf_input()
        . admin_textarea('Frontend skills (one per line: Name | 0-100)', 'frontend_skills', admin_skill_lines($skills['Frontend'] ?? []), true)
        . admin_textarea('Backend skills (one per line: Name | 0-100)', 'backend_skills', admin_skill_lines($skills['Backend'] ?? []), true)
        . admin_field('Technology tags (comma separated)', 'tech_tags', implode(', ', $techTags), 'text', true)
        . '<div class="form-actions"><button class="button button-primary" type="submit">Save skills</button></div></form>';
}

function admin_project_form(array $project, bool $isNew = false): string
{
    $id = $isNew ? '' : (string) ($project['id'] ?? '');
    $html = '<details' . ($isNew ? ' id="new-project" open' : '') . ' class="record-editor"><summary>'
        . portfolio_escape($isNew ? 'Add a project' : (string) ($project['title'] ?? 'Untitled project')) . '</summary>';
    $html .= '<form method="post" enctype="multipart/form-data" class="editor-form"><input type="hidden" name="action" value="save_project">'
        . admin_csrf_input() . '<input type="hidden" name="id" value="' . portfolio_escape($id) . '">';
    $html .= admin_field('Project title', 'title', (string) ($project['title'] ?? ''), 'text', true);
    $html .= '<label class="field"><span>Category</span><select name="category" required>';
    $categories = ['web' => 'Web Apps', 'design' => 'UI/UX', 'fullstack' => 'Fullstack'];
    foreach ($categories as $value => $label) {
        $selected = ($project['category'] ?? 'web') === $value ? ' selected' : '';
        $html .= '<option value="' . portfolio_escape($value) . '"' . $selected . '>' . portfolio_escape($label) . '</option>';
    }
    $html .= '</select></label>';
    $html .= admin_textarea('Description', 'description', (string) ($project['description'] ?? ''), true);
    $html .= admin_field('Technologies (comma separated)', 'technologies', implode(', ', $project['technologies'] ?? []));
    $html .= admin_field('Current image path or image URL', 'image', (string) ($project['image'] ?? ''), 'text', false, 'Or upload a new JPEG, PNG, WebP, or GIF (maximum 5 MB).');
    $html .= admin_image_preview((string) ($project['image'] ?? ''));
    $html .= '<label class="field"><span>Upload a replacement image</span><input type="file" name="image_upload" accept="image/jpeg,image/png,image/webp,image/gif"></label>';
    $html .= admin_field('Image description (alt text)', 'image_alt', (string) ($project['imageAlt'] ?? ''));
    $html .= admin_field('Project URL', 'link', (string) ($project['link'] ?? ''), 'url');
    $html .= '<div class="form-actions"><button class="button button-primary" type="submit">Save project</button></div></form>';
    if (!$isNew) {
        $html .= '<form method="post" class="delete-form" onsubmit="return confirm(\'Delete this project?\')"><input type="hidden" name="action" value="delete_project">'
            . admin_csrf_input() . '<input type="hidden" name="id" value="' . portfolio_escape($id) . '">'
            . '<button class="button button-danger" type="submit">Delete project</button></form>';
    }
    return $html . '</details>';
}

function admin_article_form(array $article, bool $isNew = false): string
{
    $id = $isNew ? '' : (string) ($article['id'] ?? '');
    $html = '<details class="record-editor"' . ($isNew ? ' open' : '') . '><summary>'
        . portfolio_escape($isNew ? 'Add an article' : (string) ($article['title'] ?? 'Untitled article')) . '</summary>';
    $html .= '<form method="post" enctype="multipart/form-data" class="editor-form"><input type="hidden" name="action" value="save_article">'
        . admin_csrf_input() . '<input type="hidden" name="id" value="' . portfolio_escape($id) . '">';
    $html .= admin_field('Article title', 'title', (string) ($article['title'] ?? ''), 'text', true);
    $html .= admin_field('Category', 'category', (string) ($article['category'] ?? ''), 'text', true);
    $html .= admin_field('Date or short label', 'date', (string) ($article['date'] ?? ''));
    $html .= admin_textarea('Summary', 'excerpt', (string) ($article['excerpt'] ?? ''), true);
    $html .= admin_field('Current image path or image URL', 'image', (string) ($article['image'] ?? ''), 'text', false, 'Or upload a new JPEG, PNG, WebP, or GIF (maximum 5 MB).');
    $html .= admin_image_preview((string) ($article['image'] ?? ''));
    $html .= '<label class="field"><span>Upload a replacement image</span><input type="file" name="image_upload" accept="image/jpeg,image/png,image/webp,image/gif"></label>';
    $html .= admin_field('Image description (alt text)', 'image_alt', (string) ($article['imageAlt'] ?? ''));
    $html .= admin_field('Article URL', 'link', (string) ($article['link'] ?? ''), 'url');
    $html .= admin_field('Second article URL (optional)', 'secondary_link', (string) ($article['secondaryLink'] ?? ''), 'url');
    $html .= '<div class="form-actions"><button class="button button-primary" type="submit">Save article</button></div></form>';
    if (!$isNew) {
        $html .= '<form method="post" class="delete-form" onsubmit="return confirm(\'Delete this article?\')"><input type="hidden" name="action" value="delete_article">'
            . admin_csrf_input() . '<input type="hidden" name="id" value="' . portfolio_escape($id) . '">'
            . '<button class="button button-danger" type="submit">Delete article</button></form>';
    }
    return $html . '</details>';
}

$authPath = portfolio_storage_path('admin.json');
$error = '';
$notice = (string) ($_SESSION['flash'] ?? '');
unset($_SESSION['flash']);

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    try {
        admin_require_csrf();
        $action = admin_post('action');

        if ($action === 'setup') {
            if (is_file($authPath)) {
                throw new RuntimeException('Admin setup has already been completed. Sign in instead.');
            }
            $password = admin_post('password');
            if (strlen($password) < 12) {
                throw new RuntimeException('Choose a password with at least 12 characters.');
            }
            if (!hash_equals($password, admin_post('password_confirm'))) {
                throw new RuntimeException('The password confirmation does not match.');
            }
            $handle = @fopen($authPath, 'x');
            if ($handle === false) {
                throw new RuntimeException('Admin setup could not create its protected credentials file.');
            }
            $credentials = json_encode(['password_hash' => password_hash($password, PASSWORD_DEFAULT)]) . PHP_EOL;
            $written = fwrite($handle, $credentials);
            fclose($handle);
            if ($written !== strlen($credentials)) {
                @unlink($authPath);
                throw new RuntimeException('Admin credentials could not be saved.');
            }
            @chmod($authPath, 0600);
            session_regenerate_id(true);
            $_SESSION['admin_authenticated'] = true;
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
            $_SESSION['flash'] = 'Admin account created. You are signed in.';
            header('Location: ' . $adminBasePath . '/');
            exit;
        }

        if ($action === 'login') {
            if (!admin_login_rate_limit()) {
                throw new RuntimeException('Too many sign-in attempts. Wait 15 minutes and try again.');
            }
            $credentials = is_file($authPath) ? json_decode((string) file_get_contents($authPath), true) : null;
            $password = admin_post('password');
            if (!is_array($credentials) || !isset($credentials['password_hash'])
                || !password_verify($password, (string) $credentials['password_hash'])) {
                admin_login_rate_limit('failure');
                throw new RuntimeException('The password was not correct.');
            }
            admin_login_rate_limit('success');
            session_regenerate_id(true);
            $_SESSION['admin_authenticated'] = true;
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
            $_SESSION['flash'] = 'Welcome back.';
            header('Location: ' . $adminBasePath . '/');
            exit;
        }

        if ($action === 'logout') {
            admin_require_login();
            $_SESSION = [];
            session_destroy();
            header('Location: ' . $adminBasePath . '/');
            exit;
        }

        admin_require_login();
        $content = portfolio_read_content();
        if ($action === 'save_project') {
            admin_save_entry($content, 'project');
        } elseif ($action === 'save_article') {
            admin_save_entry($content, 'article');
        } elseif ($action === 'save_profile') {
            admin_save_profile($content);
        } elseif ($action === 'save_skills') {
            admin_save_skills($content);
        } elseif ($action === 'delete_project') {
            admin_delete_entry($content, 'project');
        } elseif ($action === 'delete_article') {
            admin_delete_entry($content, 'article');
        } else {
            throw new RuntimeException('Unknown admin action.');
        }
        portfolio_save_content($content);
        $_SESSION['flash'] = 'Your changes have been saved.';
        if (in_array($action, ['save_project', 'delete_project'], true)) {
            $redirect = 'projects.php';
        } elseif (in_array($action, ['save_profile', 'save_skills'], true)) {
            $redirect = 'profile.php';
        } elseif (in_array($action, ['save_article', 'delete_article'], true)) {
            $redirect = 'blog.php';
        } else {
            $redirect = '';
        }
        header('Location: ' . admin_url($redirect));
        exit;
    } catch (RuntimeException $exception) {
        $error = $exception->getMessage();
    }
}

$authenticated = ($_SESSION['admin_authenticated'] ?? false) === true && is_file($authPath);
$isSetup = !is_file($authPath);
$content = ['projects' => [], 'articles' => []];
if ($authenticated) {
    try {
        $content = portfolio_read_content();
    } catch (RuntimeException $exception) {
        $error = $exception->getMessage();
    }
}
$requestedSection = isset($adminSection) && is_string($adminSection) ? $adminSection : 'dashboard';
$activeSection = is_string($requestedSection) && in_array($requestedSection, ['dashboard', 'projects', 'profile'], true)
    ? $requestedSection : 'dashboard';
$resources = is_array($content['resources'] ?? null) ? $content['resources'] : [];
$publishedPostCount = count(array_filter($content['articles'] ?? [], static function ($article): bool {
    return is_array($article) && ($article['status'] ?? '') === 'published' && !empty($article['body']);
}));
$draftPostCount = count(array_filter($content['articles'] ?? [], static function ($article): bool {
    return is_array($article) && ($article['status'] ?? '') === 'draft' && !empty($article['body']);
}));
$publishedResourceCount = count(array_filter($resources, static function ($resource): bool {
    return is_array($resource) && ($resource['status'] ?? '') === 'published';
}));
$pageTitles = [
    'dashboard' => ['Portfolio overview', 'At a glance: your projects, articles, and downloadable resources.'],
    'projects' => ['Projects', 'Manage the work featured on your portfolio.'],
    'profile' => ['Profile & skills', 'Update your introduction, About section, and technology skills.'],
];
$pageTitle = $pageTitles[$activeSection][0];
$pageDescription = $pageTitles[$activeSection][1];
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?php echo $authenticated ? 'Portfolio Admin' : ($isSetup ? 'Set Up Admin' : 'Admin Sign In'); ?> | Shilamy_dev</title>
    <link rel="stylesheet" href="admin.css">
</head>
<body>
<?php if (!$authenticated): ?>
    <main class="auth-panel">
        <a class="brand" href="../">SHILAMY_DEV <span>/ ADMIN</span></a>
        <h1><?php echo $isSetup ? 'Create your admin password' : 'Sign in to your portfolio'; ?></h1>
        <p><?php echo $isSetup ? 'This one-time setup protects the content editor. Use a unique password with at least 12 characters.' : 'Manage the projects and articles shown on your portfolio.'; ?></p>
        <?php if ($error !== ''): ?><p class="notice notice-error" role="alert"><?php echo portfolio_escape($error); ?></p><?php endif; ?>
        <form method="post" class="auth-form">
            <?php echo admin_csrf_input(); ?>
            <?php if ($isSetup): ?>
                <input type="hidden" name="action" value="setup">
                <label class="field"><span>New password</span><input type="password" name="password" minlength="12" autocomplete="new-password" required></label>
                <label class="field"><span>Confirm password</span><input type="password" name="password_confirm" minlength="12" autocomplete="new-password" required></label>
                <button class="button button-primary" type="submit">Create admin account</button>
            <?php else: ?>
                <input type="hidden" name="action" value="login">
                <label class="field"><span>Admin password</span><input type="password" name="password" autocomplete="current-password" required></label>
                <button class="button button-primary" type="submit">Sign in</button>
            <?php endif; ?>
        </form>
        <a class="back-link" href="../">← Back to portfolio</a>
    </main>
<?php else: ?>
    <?php echo admin_page_start(
        $activeSection,
        $pageTitle,
        $pageDescription,
        $activeSection === 'projects' ? 'Add a project' : '',
        $activeSection === 'projects' ? '#new-project' : ''
    ); ?>
        <?php if ($notice !== ''): ?><p class="notice notice-success" role="status"><?php echo portfolio_escape($notice); ?></p><?php endif; ?>
        <?php if ($error !== ''): ?><p class="notice notice-error" role="alert"><?php echo portfolio_escape($error); ?></p><?php endif; ?>
        <?php if ($activeSection === 'dashboard'): ?>
            <section class="stats-grid" aria-label="Portfolio content totals">
                <article class="stat-card"><span class="stat-icon blue"><?php echo admin_icon('projects'); ?></span><div><p>Projects</p><strong><?php echo count($content['projects']); ?></strong></div></article>
                <article class="stat-card"><span class="stat-icon green"><?php echo admin_icon('blog'); ?></span><div><p>Published posts</p><strong><?php echo $publishedPostCount; ?></strong></div></article>
                <article class="stat-card"><span class="stat-icon amber"><?php echo admin_icon('blog'); ?></span><div><p>Drafts</p><strong><?php echo $draftPostCount; ?></strong></div></article>
                <article class="stat-card"><span class="stat-icon"><?php echo admin_icon('resources'); ?></span><div><p>Published resources</p><strong><?php echo $publishedResourceCount; ?></strong></div></article>
            </section>
        <?php elseif ($activeSection === 'projects'): ?>
            <section class="content-section">
                <div class="section-heading"><div><h2>Featured projects</h2><p><?php echo count($content['projects']); ?> projects</p></div></div>
                <div class="editor-list">
                <?php foreach ($content['projects'] as $project): ?>
                    <?php echo admin_project_form($project); ?>
                <?php endforeach; ?>
                <?php echo admin_project_form([], true); ?>
                </div>
            </section>
        <?php else: ?>
            <section class="content-section">
                <div class="section-heading"><div><h2>Profile</h2><p>Update your hero and About text</p></div></div>
                <?php echo admin_profile_form($content['profile'] ?? []); ?>
            </section>
            <section class="content-section">
                <div class="section-heading"><div><h2>Skills</h2><p>Keep skill names, levels, and technology tags current</p></div></div>
                <?php echo admin_skills_form($content['skills'] ?? [], $content['techTags'] ?? []); ?>
            </section>
        <?php endif; ?>
    <?php echo admin_page_end(); ?>
<?php endif; ?>
</body>
</html>
