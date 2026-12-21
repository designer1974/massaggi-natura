<?php require __DIR__ . '/lib.php';
if (isset($_GET['robots'])) { header('Content-Type: text/plain; charset=utf-8'); echo "User-agent: *\nDisallow: /api.php\n\nSitemap: " . base() . "/sitemap.xml\n"; exit; }
header('Content-Type: application/xml; charset=utf-8');
$u = ['', 'massaggi-provincia-di-ravenna', 'massaggio-terapeutico-ravenna', ...array_map('slugServizio', imp()['servizi']), ...array_map('slugComune', COMUNI)];
echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n" . '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:image="http://www.google.com/schemas/sitemap-image/1.1">' . "\n";
$fs = []; foreach (imp()['servizi'] as $s) $fs[slugServizio($s)] = [FOTO_SERVIZIO[$s['id']] ?? 'spalle'];
foreach ($u as $x) { $im = $x === '' ? array_keys(FOTO) : ($fs[$x] ?? (str_starts_with($x, 'massaggi-') ? ['spalle'] : []));
    echo '<url><loc>' . h(base() . '/' . $x) . '</loc><lastmod>' . date('Y-m-d', filemtime(__FILE__)) . '</lastmod>' . implode('', array_map(fn($k) => '<image:image><image:loc>' . h(fotoUrl($k)) . '</image:loc></image:image>', $im)) . "</url>\n"; }
echo '</urlset>';
