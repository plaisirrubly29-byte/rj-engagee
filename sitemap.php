<?php
/** /sitemap.xml et /robots.txt (voir .htaccess). */

declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

if (isset($_GET['robots'])) {
    header('Content-Type: text/plain; charset=utf-8');
    echo on_admin_host() ? "User-agent: *\nDisallow: /\n"
        : "User-agent: *\nDisallow: " . base_url('admin/') . "\nDisallow: " . base_url('handlers/') . "\n\nSitemap: " . share_url(base_url('sitemap.xml')) . "\n";
    exit;
}

$pages = [];
foreach (['home', 'about', 'charter', 'formations', 'events', 'projects', 'news', 'press', 'join', 'partnerships', 'donate', 'contact', 'privacy'] as $slug) {
    if (cms_page_visible($slug) && ($slug !== 'events' || events_exist()) && ($slug !== 'donate' || donations_open())) {
        $pages[] = [['page' => $slug], null];
    }
}
try {
    foreach (db()->query('SELECT slug, updated_at FROM cms_pages WHERE is_system = 0 AND status = \'published\'') as $r) {
        $pages[] = [['page' => $r['slug']], $r['updated_at']];
    }
} catch (Throwable $e) {}
try {
    foreach (['article' => 'news', 'formation' => 'formations', 'event' => 'events'] as $page => $table) {
        foreach (db()->query("SELECT id, updated_at, created_at FROM $table WHERE status = 'published' ORDER BY id DESC LIMIT 2000") as $r) {
            $pages[] = [['page' => $page, 'id' => $r['id']], $r['updated_at'] ?: $r['created_at']];
        }
    }
} catch (Throwable $e) {}

header('Content-Type: application/xml; charset=utf-8');
echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n" . '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:xhtml="http://www.w3.org/1999/xhtml">' . "\n";
foreach ($pages as [$query, $date]) {
    $url = static fn (string $lang): string => e(share_url(base_url('index.php?' . http_build_query($query + ['lang' => $lang]))));
    foreach (CMS_LANGS as $lang) {
        echo '<url><loc>' . $url($lang) . '</loc>';
        foreach (CMS_LANGS as $other) {
            echo '<xhtml:link rel="alternate" hreflang="' . $other . '" href="' . $url($other) . '"/>';
        }
        echo ($date ? '<lastmod>' . date('Y-m-d', (int) strtotime($date)) . '</lastmod>' : '') . "</url>\n";
    }
}
echo "</urlset>\n";
