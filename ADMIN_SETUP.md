# Portfolio admin setup

The portfolio remains HTML, CSS, and JavaScript. The PHP admin at `/admin/` manages profile text, skills, technology tags, and projects. Dedicated admin pages manage native blog posts and downloadable resources; page layout and components remain in the source files.

## Requirements

- Apache hosting with PHP 7.4 or newer and the PHP Fileinfo and DOM extensions.
- Writable `storage/` and `assets/uploads/` directories.
- PHP upload limits of at least 32 MB for `post_max_size` and 25 MB for `upload_max_filesize`.
- HTTPS enabled for the live site.

The content store uses a JSON file, so a database is not required. The root `.htaccess` uses Apache `mod_rewrite` for readable `/blog/slug/` and `/resources/slug/` URLs; ensure the host allows `.htaccess` overrides.

## First deployment

1. Keep the current Netlify deployment available while preparing the move.
2. In Namecheap cPanel, confirm the hosting plan provides PHP and select PHP 7.4 or newer.
3. Upload the project files and folders to the site's document root (commonly `public_html`). Include the hidden `.htaccess` files.
4. Ensure PHP can write to `storage/` and `assets/uploads/`. Use the narrowest permissions accepted by the host; do not make either folder world-writable.
5. Enable HTTPS, visit `https://your-domain.example/admin/`, and create a unique admin password of at least 12 characters.
6. Test the public portfolio, profile/skills edits, project edits, a blog post, a resource upload/download, and an image upload before directing your domain to Namecheap.

The first visit to `/admin/` is the one-time admin setup. Complete it promptly after deployment. The password hash is written to `storage/admin.json`, which is excluded from Git and blocked from direct web access.

If you forget the password, remove `storage/admin.json` from the hosting account and repeat the one-time setup. Do not remove `storage/content.json`.

## Content and code

Changes saved in the admin are written to `storage/content.json` and appear on the website without rebuilding it. Existing profile text, skills, projects, and articles are preloaded. Uploaded images are stored under `assets/uploads/`.

The admin has separate pages for portfolio content, blog posts, and downloadable resources. Blog posts support rich text, drafts, editable slugs, search-result title/description, canonical URLs, and Article structured data. Published posts appear in `/sitemap.xml`; `/robots.txt` points crawlers to the sitemap. Search metadata helps search engines understand a page but does not guarantee rankings.

Resources accept ZIP packages and PDF guides up to 25 MB, with optional cover images and live-demo links. Files are stored under `storage/resources/`, blocked from direct access, and delivered as downloads; uploaded sites and scripts are not executed on the server. Keep `post_max_size` higher than `upload_max_filesize` so the package and form data fit in one request.

To change the page structure, styles, or interactive components, edit `index.html`, `stylesheet.css`, or `main.js` and upload/deploy those code changes separately.
