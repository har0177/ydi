<?php
/**
 * sitemap.xml (rewritten here by .htaccess): the public pages plus every page, program, gallery and video in the database.
 */
require_once 'config.php';
require_once 'inc/loader.php';

header('Content-Type: application/xml; charset=UTF-8');
header('Cache-Control: public, max-age=3600');

$urls = [
    ['loc' => SITE_URL . '/', 'priority' => '1.0'],
    ['loc' => SITE_URL . '/programs.php', 'priority' => '0.9'],
    ['loc' => SITE_URL . '/trainings.php', 'priority' => '0.8'],
    ['loc' => SITE_URL . '/consultancy.php', 'priority' => '0.8'],
    ['loc' => SITE_URL . '/enroll.php', 'priority' => '0.8'],
    ['loc' => SITE_URL . '/contact.php', 'priority' => '0.7'],
    ['loc' => SITE_URL . '/team.php', 'priority' => '0.6'],
    ['loc' => SITE_URL . '/alumni-all.php', 'priority' => '0.6'],
    ['loc' => SITE_URL . '/gallery.php', 'priority' => '0.5'],
    ['loc' => SITE_URL . '/videos.php', 'priority' => '0.5'],
    ['loc' => SITE_URL . '/quiz.php', 'priority' => '0.5'],
];

/** @var array<string, array{0: string, 1: string, 2: string}> script => [table, id column, priority] */
$records = [
    'page.php' => ['pages', 'page_id', '0.7'],
    'program.php' => ['programs', 'p_id', '0.8'],
    'gallery.php' => ['gallery', 'id', '0.4'],
    'videos.php' => ['videos', 'id', '0.4'],
];

foreach ($records as $script => [$table, $column, $priority]) {
    try {
        $db = new database();
        $where = $table === 'videos' ? ' WHERE status = 1' : '';
        $db->query("SELECT $column AS id FROM $table$where ORDER BY $column ASC");
        while ($row = $db->fetchObject()) {
            $urls[] = ['loc' => SITE_URL . '/' . $script . '?id=' . (int) $row->id, 'priority' => $priority];
        }
    } catch (PDOException $e) {
        error_log("sitemap: $table skipped: " . $e->getMessage());
    }
}

echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
foreach ($urls as $url) {
    echo '  <url><loc>' . htmlspecialchars($url['loc'], ENT_XML1, 'UTF-8') . '</loc><priority>' . $url['priority'] . "</priority></url>\n";
}
echo "</urlset>\n";
