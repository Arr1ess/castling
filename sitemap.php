<?php
/**
 * Каркас sitemap.xml с актуальной датой последнего изменения.
 *
 * Открывается по адресу /sitemap.xml — внутреннее правило в .htaccess.
 * Файл sitemap.xml на диске не хранится, поэтому lastmod не устаревает.
 */
declare(strict_types=1);

require __DIR__ . '/config.php';

header('Content-Type: application/xml; charset=utf-8');
header('Cache-Control: public, max-age=3600');

$pages = [
    [
        'path'       => '/',
        'lastmod'    => max(
            (int)filemtime(SITE_ROOT . '/index.php'),
            (int)filemtime(SITE_ROOT . '/config.php'),
            (int)filemtime(SITE_ROOT . '/partials/head.php'),
            (int)filemtime(SITE_ROOT . '/partials/body.php')
        ),
        'changefreq' => 'monthly',
        'priority'   => '1.0',
    ],
    [
        'path'       => '/privacy.php',
        'lastmod'    => (int)filemtime(SITE_ROOT . '/privacy.php'),
        'changefreq' => 'yearly',
        'priority'   => '0.3',
    ],
];

echo '<?xml version="1.0" encoding="UTF-8" ?>' . "\n";
echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
foreach ($pages as $page) {
    echo "  <url>\n";
    echo '    <loc>' . e(url($page['path'])) . '</loc>' . "\n";
    echo '    <lastmod>' . date('Y-m-d', $page['lastmod']) . '</lastmod>' . "\n";
    echo '    <changefreq>' . $page['changefreq'] . '</changefreq>' . "\n";
    echo '    <priority>' . $page['priority'] . '</priority>' . "\n";
    echo "  </url>\n";
}
echo '</urlset>' . "\n";