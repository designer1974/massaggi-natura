<?php
// Pagine per chi cerca su Google: comuni, singoli massaggi, differenza tra terapia e benessere.
require __DIR__ . '/lib.php';
$i = imp(); $p = (string)($_GET['p'] ?? ''); $L = require __DIR__ . '/luoghi.php';
$com = null; $sv = null; $tipo = ''; $fk = 'spalle';
foreach (COMUNI as $c) if ($p === slugComune($c)) { $com = $c; $tipo = 'comune'; }
foreach ($i['servizi'] as $s) if ($p === slugServizio($s)) { $sv = $s; $tipo = 'servizio'; $fk = FOTO_SERVIZIO[$s['id']] ?? 'spalle'; }
if ($p === 'massaggio-terapeutico-ravenna') $tipo = 'terapia';
if ($p === 'massaggi-provincia-di-ravenna') $tipo = 'zone';
if (!$tipo) { http_response_code(404); intestazioni(true); }
else intestazioni();
$prezzi = fn($s) => implode(', ', array_map(fn($x) => "$x[0] min $x[1] €", $s['prezzi']));
$faq = []; $link = './#prenota';
if ($com) {
    [$testo, $fraz, $vic] = $L[$com]; $a = preg_match('/^A/', $com) ? 'ad' : 'a'; $link = './?comune=' . rawurlencode($com) . '#prenota';
    $tit = mb_strlen("Massaggi a domicilio $a $com per donne | " . $i['nome']) <= 60 ? "Massaggi a domicilio $a $com per donne | " . $i['nome'] : marchio("Massaggi a domicilio $a $com"); $h1 = "Massaggi a domicilio $a $com";
    $fr = implode(', ', array_slice(array_map('trim', explode(',', $fraz)), 0, 2));
    $desc = taglia("{$i['nome']}: massaggiatrice donna a domicilio $a $com" . ($fr ? " e frazioni ($fr)" : '') . ": massaggio rilassante, decontratturante e cervicale, solo per donne.");
    $faq = [["Vieni anche nelle frazioni di $com?", $fraz ? "Sì. Tra le altre: $fraz." : 'Sì, vengo in tutto il territorio del comune.'], ["Come prenoto un massaggio $a $com?", 'Scegli il massaggio, poi giorno e ora dal calendario. Ricevi la conferma su WhatsApp.']];
} elseif ($sv) {
    $link = './?massaggio=' . rawurlencode($sv['id']) . '#prenota'; $n = mb_strtolower(mb_substr($sv['nome'], 0, 1)) . mb_substr($sv['nome'], 1);
    $nn = str_starts_with($n, 'massaggio') ? ucfirst($n) : 'Massaggio ' . $n; $tit = marchio(mb_strlen($nn) > 38 ? "$nn Ravenna" : "$nn a domicilio Ravenna"); $h1 = str_starts_with($n, 'massaggio') ? ucfirst($n) : 'Massaggio ' . $n;
    $desc = taglia('A domicilio a Ravenna e provincia, solo per donne. ' . $sv['testo']);
    $min = implode(' o ', array_column($sv['prezzi'], 0));
    $faq = [['Quanto dura?', "$min minuti. Scegli tu la durata quando prenoti."], ['Dove si fa?', 'A casa tua, a Ravenna e in tutti i comuni della provincia.']];
} elseif ($tipo === 'terapia') {
    $tit = 'Massaggio terapeutico a Ravenna: o benessere a domicilio?'; $h1 = 'Massaggio terapeutico o massaggio benessere?';
    $desc = 'Che differenza c’è tra massaggio terapeutico e massaggio benessere, a chi rivolgersi a Ravenna e quando sentire prima il medico.';
    $faq = [['Fai massaggi terapeutici?', 'No. I miei sono massaggi per il benessere e il rilassamento, a domicilio e solo per donne.'], ['Ho la cervicale: posso prenotare?', 'Se il dolore è forte, nuovo o scende nel braccio, senti prima il medico. Se vuoi solo sciogliere la tensione di una giornata al computer, il massaggio collo e spalle può farti piacere.'], ['Che differenza c’è con la fisioterapia?', 'La fisioterapia fa parte delle cure: parte da una valutazione e segue un percorso. Il massaggio benessere serve a rilassarsi e non sostituisce cure o visite.']];
} elseif ($tipo === 'zone') {
    $tit = marchio('Massaggi a domicilio in provincia di Ravenna'); $h1 = 'Massaggi a domicilio in tutta la provincia di Ravenna';
    $desc = 'Tutti i comuni della provincia di Ravenna in cui vengo a casa tua per un massaggio: da Cervia a Casola Valsenio, da Faenza ad Alfonsine. Solo per donne.';
} else { $tit = $h1 = 'Pagina non trovata'; $desc = ''; }
$url = base() . '/' . $p; $j = fn($x) => json_encode($x, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP);
$ld = [['@type' => 'BreadcrumbList', 'itemListElement' => [['@type' => 'ListItem', 'position' => 1, 'name' => $i['nome'], 'item' => base() . '/'], ['@type' => 'ListItem', 'position' => 2, 'name' => $h1, 'item' => $url]]]];
if ($com || $sv) $ld[] = ['@type' => 'Service', 'name' => $h1, 'description' => $desc, 'serviceType' => 'Massaggio benessere a domicilio', 'url' => $url, 'image' => fotoUrl($fk), 'provider' => ['@type' => 'HealthAndBeautyBusiness', '@id' => base() . '/#attivita', 'name' => $i['nome'], 'url' => base() . '/'], 'areaServed' => $com ? ['@type' => 'City', 'name' => $com] : ['@type' => 'AdministrativeArea', 'name' => 'Provincia di Ravenna']] + ($sv && !$i['esempio'] ? ['offers' => array_map(fn($x) => ['@type' => 'Offer', 'name' => "$x[0] minuti", 'price' => $x[1], 'priceCurrency' => 'EUR'], $sv['prezzi'])] : []);
if ($faq) $ld[] = ['@type' => 'FAQPage', 'mainEntity' => array_map(fn($f) => ['@type' => 'Question', 'name' => $f[0], 'acceptedAnswer' => ['@type' => 'Answer', 'text' => $f[1]]], $faq)];
?><!DOCTYPE html>
<html lang="it"><head><meta charset="utf-8"><title><?= h($tit) ?></title><?php if ($desc): ?><meta name="description" content="<?= h($desc) ?>"><?php endif ?>
<meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover"><meta name="theme-color" content="#123524">
<?php if ($i['google']): ?><meta name="google-site-verification" content="<?= h($i['google']) ?>"><?php endif ?><?php if ($i['nascosto'] || !$tipo): ?><meta name="robots" content="noindex"><?php endif ?>
<?php if ($tipo): ?><link rel="canonical" href="<?= h($url) ?>"><meta property="og:title" content="<?= h($tit) ?>"><meta property="og:description" content="<?= h($desc) ?>"><meta property="og:url" content="<?= h($url) ?>"><meta property="og:image" content="<?= fotoUrl($fk) ?>"><meta property="og:locale" content="it_IT"><script type="application/ld+json"><?= $j(['@context' => 'https://schema.org', '@graph' => $ld]) ?></script><?php endif ?>
<link rel="icon" href="icons/icon-192.png"><link rel="stylesheet" href="<?= ver('assets/site.css') ?>"></head><body class="guida-p">
<header class="capo"><div class="top"><a href="./" aria-label="<?= h($i['nome']) ?>, pagina iniziale"><?= logo() ?></a><a href="c.php"><?= icona('io') ?>Entra</a></div>
<div class="capo-t"><h1><?= h($h1) ?></h1><p class="per"><?= $tipo ? h($desc) : 'L’indirizzo non esiste più o è scritto male.' ?></p><p class="cta"><a class="btn lucido" href="<?= h($tipo ? $link : './') ?>"><?= $tipo ? icona('cal') . 'Vedi gli orari liberi' : 'Vai alla pagina iniziale' ?></a></p></div></header><div class="prato"></div><?php if ($com || $sv): ?><div class="sec foto-p"><?= foto($fk, true) ?></div><?php endif ?>
<main>
<?php if ($com): ?>
<section class="sec"><p class="grande"><?= h($testo) ?></p><?php if ($fraz): ?><h2 style="margin-top:34px">Le zone di <?= h($com) ?></h2><p class="com"><?= h($fraz) ?>.</p><?php endif ?></section>
<?php elseif ($sv): $tutto = count($sv['zone']) === 9; ?>
<section class="sec"><p class="grande"><?= h($sv['testo']) ?></p><?php if (isset(CHIAVI[$sv['id']])): ?><p style="margin-top:16px;max-width:62ch"><?= h(CHIAVI[$sv['id']]) ?></p><?php endif ?><?php if ($sv['zone']): ?><h2 style="margin-top:34px">Le zone del corpo</h2><p class="com"><?= $tutto ? 'Tutto il corpo, dalla testa ai piedi' : h(ucfirst(implode(', ', $sv['zone']))) ?>.</p><?php endif ?><h2 style="margin-top:34px">Durata e prezzo</h2><p class="com"><?= h($prezzi($sv)) ?></p></section>
<?php elseif ($tipo === 'terapia'): ?>
<section class="sec testo-l"><p class="grande">Molte persone cercano “massaggio terapeutico” quando sono tese o stanche. Sono due cose diverse, ed è giusto saperlo prima di prenotare.</p>
<h2>Massaggio terapeutico</h2><p>Serve a trattare un disturbo o a recuperare dopo un infortunio. Fa parte delle cure e lo esegue un professionista sanitario abilitato, come il fisioterapista, spesso su indicazione del medico.</p>
<h2>Massaggio benessere</h2><p>Serve a rilassarsi, staccare dalla giornata e sentirsi meglio nel proprio corpo. È quello che faccio io, a casa tua. Non cura malattie e non sostituisce visite o fisioterapia.</p>
<h2>Quando sentire prima il medico</h2><p>Con febbre, gravidanza, trombosi o problemi di circolazione, fratture o interventi recenti, ferite, terapie oncologiche, o un dolore forte e improvviso.</p></section>
<?php elseif ($tipo === 'zone'): ?>
<section class="sec"><?php foreach (COMUNI as $c): ?><div class="riga"><h3><a href="<?= slugComune($c) ?>"><?= h($c) ?></a></h3><?php if ($L[$c][1]): ?><p class="nota" style="margin-top:4px"><?= h($L[$c][1]) ?></p><?php endif ?></div><?php endforeach ?></section>
<?php endif ?>
<?php if ($tipo && $tipo !== 'zone'): ?>
<section class="sec"><h2><?= $sv ? 'Gli altri massaggi' : 'I massaggi' ?></h2><?php foreach ($i['servizi'] as $s) if ($s !== $sv): ?><div class="riga"><h3><a href="<?= h(slugServizio($s)) ?>"><?= h($s['nome']) ?><?= $com ? ' ' . $a . ' ' . h($com) : '' ?></a></h3><p style="margin-top:4px"><?= h($s['testo']) ?><br><b><?= h($prezzi($s)) ?></b></p></div><?php endif ?><?php if ($i['esempio']): ?><p class="nota">Massaggi e prezzi sono di esempio.</p><?php endif ?></section>
<section class="sec"><h2 style="margin-bottom:12px">Domande</h2><?php foreach ($faq as $f): ?><details open><summary><?= h($f[0]) ?></summary><p><?= h($f[1]) ?></p></details><?php endforeach ?></section>
<section class="sec"><h2><?= $com ? 'Vengo anche qui vicino' : 'Dove vengo' ?></h2><p class="luoghi"><?php foreach ($com ? $vic : COMUNI as $c) echo '<a href="' . slugComune($c) . '">' . h($c) . '</a>' ?><a href="massaggi-provincia-di-ravenna">Tutta la provincia</a></p></section>
<?php endif ?></main>
<footer><p><?= h($i['nome']) ?>. Massaggi per il benessere, a domicilio e solo per donne.</p><a href="./">Pagina iniziale</a><a href="massaggio-terapeutico-ravenna">Terapeutico o benessere?</a><a href="privacy.php">Privacy</a><?php if ($i['ga4']): ?><a href="#" data-ck="apri">Cookie</a><?php endif ?></footer>
<a class="wafab" style="bottom:22px" target="_blank" rel="noopener" href="<?= h(wa($i['telefono'], 'Buongiorno, vorrei informazioni sui massaggi a domicilio' . ($com ? " $a $com" : '') . '.')) ?>" aria-label="Scrivi su WhatsApp"><?= icona('wa') ?></a>
<script src="<?= ver('assets/conta.js') ?>" defer></script><?= analytics() ?></body></html>
