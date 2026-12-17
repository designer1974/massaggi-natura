<?php require __DIR__ . '/lib.php'; header('Content-Type: application/xml; charset=utf-8');
$u = ['', 'massaggi-provincia-di-ravenna', 'massaggio-terapeutico-ravenna', ...array_map('slugServizio', imp()['servizi']), ...array_map('slugComune', COMUNI)];
echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n" . '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
foreach ($u as $x) echo '<url><loc>' . h(base() . '/' . $x) . "</loc></url>\n";
echo '</urlset>';
