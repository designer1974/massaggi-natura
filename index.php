<?php
require __DIR__ . '/lib.php';
intestazioni();
$i = imp(); $in = insegna(); $io = clienteOra();
$dati = ['comuni' => array_map(fn($c) => [$c, slugComune($c)], COMUNI), 'servizi' => $i['servizi'], 'telefono' => $i['telefono'], 'io' => $io ? ['nome' => $io['nome'], 'comune' => $io['comune']] : null];
$ld = ['@context' => 'https://schema.org', '@type' => 'HealthAndBeautyBusiness', '@id' => base() . '/#attivita', 'image' => array_map('fotoUrl', array_keys(FOTO)), 'name' => $i['nome'], 'alternateName' => ['NewLife', 'New Life Massaggi Ravenna', 'New Life massaggi a domicilio'], 'logo' => base() . '/icons/icon-512.png', 'url' => base() . '/', 'description' => 'Massaggi a domicilio riservati alle donne', 'areaServed' => array_map(fn($c) => ['@type' => 'City', 'name' => $c], COMUNI), 'sameAs' => array_values(array_filter([$i['instagram'], $i['facebook']]))] + ($i['telefono'] ? ['telephone' => '+' . $i['telefono']] : []);
$j = fn($x) => json_encode($x, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP);
$msg = wa($i['telefono'], 'Buongiorno, vorrei informazioni sui massaggi a domicilio.');
?><!DOCTYPE html>
<html lang="it"><head><meta charset="utf-8">
<title><?= h($i['titolo'] ?: TITOLO) ?></title>
<meta name="description" content="<?= h($i['descrizione'] ?: DESCRIZIONE) ?>">
<meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover"><meta name="theme-color" content="#123524">
<?php if ($i['google']): ?><meta name="google-site-verification" content="<?= h($i['google']) ?>"><?php endif ?>
<?php if ($i['nascosto']): ?><meta name="robots" content="noindex">
<?php endif ?><meta property="og:type" content="website"><meta property="og:locale" content="it_IT"><meta property="og:site_name" content="<?= h($i['nome']) ?>"><meta property="og:url" content="<?= base() ?>/"><meta property="og:title" content="<?= h($i['titolo'] ?: TITOLO) ?>"><meta property="og:description" content="<?= h($i['descrizione'] ?: DESCRIZIONE) ?>"><meta name="twitter:card" content="summary_large_image"><meta property="og:image" content="<?= fotoUrl('spalle') ?>"><meta property="og:image:width" content="1200"><meta property="og:image:height" content="670"><meta property="og:image:alt" content="<?= h(FOTO['spalle'][1]) ?>">
<link rel="canonical" href="<?= base() ?>/"><link rel="manifest" href="manifest.json"><link rel="icon" href="icons/icon-192.png"><link rel="apple-touch-icon" href="icons/icon-180.png"><meta name="apple-mobile-web-app-title" content="Massaggi">
<link rel="stylesheet" href="<?= ver('assets/site.css') ?>">
<script type="application/ld+json"><?= $j($ld) ?></script></head><body>
<main><section id="cercasez">
<div class="ban"><div class="vid"><video id="bv" src="img/banner.mp4" poster="img/banner.jpg" autoplay muted loop playsinline aria-hidden="true" tabindex="-1"></video></div>
<header><a class="stato <?= $in['aperto'] ? 'aperto' : 'chiuso' ?>" id="stato" href="#orari" aria-label="<?= h(($in['aperto'] ? 'Aperta' : 'Chiusa') . ', ' . lcfirst($in['testo']) . '. Vai agli orari') ?>"><i></i><b><?= $in['aperto'] ? 'Aperta' : 'Chiusa' ?></b><span><?= h(lcfirst($in['testo'])) ?></span></a><div class="top"><?= logo() ?><div><button id="inst" aria-label="Installa l’app"><?= icona('giu') ?></button><a href="c.php" aria-label="La mia pagina"><?= icona('io') ?><?= $io ? h(explode(' ', $io['nome'])[0]) : 'Entra' ?></a></div></div>
</header>
<div class="ask"><p class="grande-t" aria-hidden="true">Dove senti tensione?</p><h1 class="per">Massaggi a domicilio per donne a Ravenna e provincia</h1>
<div class="cta"><button class="btn lucido" data-apri><?= icona('cal') ?>Prenota ora</button><button id="pausa" aria-label="Ferma il video"><?= icona('pau') ?></button></div>
<div class="cerca"><form class="box" id="fcerca" role="search"><?= icona('cerca') ?><input id="q" type="search" autocomplete="off" enterkeyhint="search" aria-label="Cerca un massaggio" placeholder="Cervicale, gambe, relax"><button type="button" id="qx" aria-label="Cancella la ricerca" hidden><?= icona('x') ?></button></form><div id="sugg" hidden></div></div></div></div>
<div class="prato"></div>
<div class="mos" id="mos"><?php readfile(__DIR__ . '/figura.svg') ?><svg id="lin" aria-hidden="true"></svg><div id="zone"></div><div class="prato"></div></div>
<div class="esito"><span id="conta" aria-live="polite"></span><a class="btn lucido" href="#massaggi">Vedi</a></div></section>

<section class="sec" id="massaggi"><h2 id="titm">Tutti i massaggi</h2><div class="filtri" id="durate" role="group" aria-label="Durata"></div><ul id="lista-m"></ul>
<?php if ($i['esempio']): ?><p class="nota">Massaggi, prezzi, orari e premio sono di esempio.</p><?php endif ?></section>

<section class="sec" id="foto"><h2>Il massaggio, a casa tua</h2><p style="margin-top:12px;max-width:60ch">Porto io il lettino portatile, gli asciugamani e l’olio. Se preferisci, il massaggio si fa anche sul divano o in poltrona.</p><div class="galleria"><?php foreach (array_keys(FOTO) as $k) echo foto($k) ?></div><p class="nota">Foto illustrative.</p></section>
<section class="sec tessera"><h2>Dieci massaggi, un regalo</h2><p style="margin-top:12px;max-width:56ch">Ogni massaggio fatto aggiunge una foglia alla tua tessera. Dalla quinta ti avviso su WhatsApp. Alla decima ricevi <?= h($i['premio']) ?>.</p>
<ul class="bolli" aria-label="Esempio di tessera con quattro foglie"><?php for ($k = 1; $k <= 10; $k++) echo '<li class="' . ($k < 5 ? 'si' : '') . ($k === 10 ? ' dono' : '') . '">' . ($k < 5 ? icona('foglia') : ($k === 10 ? icona('dono') : $k)) . '</li>' ?></ul>
<p style="margin-top:22px"><a class="btn" href="c.php"><?= $io ? 'Apri la mia tessera' : 'Registrati con nome e numero' ?></a></p></section>

<section class="sec verde" id="chi" style="margin-top:0"><h2>Prima infermiera, oggi massaggiatrice</h2><p>Ho lavorato come infermiera, accanto alle persone e ai loro tempi. Nei massaggi porto la stessa attenzione: ascolto prima di cominciare, mani pulite, e mi fermo quando me lo chiedi.</p>
<ul><li><b>Prima</b>Due parole su come stai e su cosa preferisci evitare.</li><li><b>Durante</b>Scegli tu la pressione. Resti sempre coperta, tranne la zona trattata.</li><li><b>Dopo</b>Qualche minuto di calma prima di rialzarti.</li></ul></section><div class="prato"></div>

<section class="sec" id="orari"><h2>Orari</h2><div class="orari"><table><caption>Orari per gli appuntamenti a domicilio</caption><tbody><?php foreach (settimana() as [$g, $o, $oggi]) echo '<tr' . ($oggi ? ' class="oggi" aria-current="date"' : '') . '><th scope="row">' . $g . ($oggi ? ' <small>oggi</small>' : '') . '</th><td' . ($o === 'Chiuso' ? ' class="no"' : '') . '>' . implode('<br>', array_map(fn($x) => '<span>' . h($x) . '</span>', explode(' e ', $o))) . '</td></tr>' ?></tbody></table><?php if ($ch = chiusure()): ?><p class="nota">Chiuso anche: <?= h(implode(', ', $ch)) ?>.</p><?php endif ?></div></section>
<section class="sec"><h2>Massaggiatrice a domicilio a Ravenna e in provincia</h2><p style="margin-top:12px;max-width:62ch"><b>New Life</b> è il mio servizio di massaggi a domicilio a Ravenna. Vengo a casa tua per un massaggio rilassante, decontratturante, cervicale o drenante: a Ravenna, ai lidi e in tutti i comuni della provincia, da Faenza a Lugo, da Cervia a Brisighella. Un servizio pensato solo per donne, con un’ex infermiera.</p><p style="margin-top:12px;max-width:62ch">Se cerchi una massaggiatrice donna vicino a te, un massaggio a casa dopo il lavoro o un massaggio per la mamma che esce poco, prenoti qui in un minuto e ricevi la conferma su WhatsApp.</p><p class="luoghi"><?php foreach (COMUNI as $c) echo '<a href="' . slugComune($c) . '">' . h($c) . '</a>' ?></p><p style="margin-top:16px"><a href="massaggi-provincia-di-ravenna">Tutte le zone e le frazioni</a></p></section>
<section class="sec"><h2 style="margin-bottom:12px">Prima di prenotare</h2>
<details><summary>A chi è riservato il servizio?</summary><p>Solo alle donne, e solo a domicilio.</p></details>
<details><summary>Come si conferma l’appuntamento?</summary><p>Scegli massaggio, giorno e ora. La richiesta mi arriva subito e l’orario resta bloccato per te. Ti confermo io su WhatsApp.</p></details>
<details><summary>Come entro nella mia pagina?</summary><p>Ti registri con nome e numero. Ricevi su WhatsApp una password temporanea e al primo accesso scegli la tua.</p></details>
<details><summary>Quanto costa un massaggio a domicilio?</summary><p>Da <?= min(array_map(fn($s) => min(array_column($s['prezzi'], 1)), $i['servizi'])) ?> € per 30 minuti. Trovi durata e prezzo di ogni massaggio <a href="#massaggi">nella lista</a>.</p></details>
<details><summary>Sei una massaggiatrice donna?</summary><p>Sì. Sono una donna, ex infermiera, e lavoro solo con donne, a casa loro.</p></details>
<details><summary>Fai massaggi terapeutici?</summary><p>No, faccio massaggi per il benessere. <a href="massaggio-terapeutico-ravenna">Ecco la differenza e a chi rivolgersi</a>.</p></details>
<details><summary>Cosa devo preparare a casa?</summary><p>Una stanza calda, un asciugamano grande e un po’ di spazio libero. Al resto ci accordiamo su WhatsApp.</p></details>
<details><summary>Quando è meglio sentire prima il medico?</summary><p>Con febbre, gravidanza, trombosi o problemi di circolazione, fratture o interventi recenti, ferite, terapie oncologiche, o un dolore forte e improvviso. Questi sono massaggi per il benessere: non sostituiscono visite, cure o fisioterapia.</p></details></section>
<section class="sec"><h2>Seguimi e scrivimi</h2><div class="soc"><a class="btn wa" target="_blank" rel="noopener" href="<?= h($msg) ?>"><?= icona('wa') ?>WhatsApp</a><?php foreach (['instagram' => 'ig', 'facebook' => 'fb'] as $k => $ic) if ($i[$k] || $i['esempio']) echo '<a class="btn" target="_blank" rel="noopener" href="' . h($i[$k] ?: "https://www.$k.com/") . '">' . icona($ic) . ucfirst($k) . '</a>' ?></div></section></main>
<footer><p><?= h($i['nome']) ?>. Massaggi per il benessere, a domicilio e solo per donne.</p><a href="privacy.php">Privacy</a><?php if ($i['ga4']): ?><a href="#" data-ck="apri">Cookie</a><?php endif ?><a href="c.php">La mia pagina</a><a href="#" id="inst2">Installa l’app</a></footer>
<a class="wafab" target="_blank" rel="noopener" href="<?= h($msg) ?>" aria-label="Scrivi su WhatsApp"><?= icona('wa') ?></a>
<nav class="tab" aria-label="Menu"><a href="#cercasez"><?= icona('cerca') ?>Cerca</a><a href="#massaggi"><?= icona('lista') ?>Massaggi</a><button class="lucido" data-apri><?= icona('cal') ?>Prenota</button><a href="c.php"><?= icona('foglia') ?>Tessera</a></nav>

<dialog id="pren" aria-labelledby="pt"><div class="dh"><h2 id="pt">Prenota</h2><button data-chiudi aria-label="Chiudi"><?= icona('x') ?></button></div>
<ol class="passi" id="passi"><li>Massaggio</li><li>Quando</li><li>I tuoi dati</li></ol>
<div class="corpo" id="p1"><div class="scelte" id="scelte"></div></div>
<div class="corpo" id="p2" hidden><p class="riep" id="r2"></p><div class="cal" id="cal"></div><div class="ore" id="ore" aria-live="polite"></div><p class="er" id="e2" hidden></p><div class="pie"><button class="btn vuoto" data-passo="1">Indietro</button><button class="btn lucido" id="avanti" disabled>Continua</button></div></div>
<form class="corpo" id="p3" hidden novalidate><p class="riep" id="r3"></p>
<?php if (!$io): ?><div class="campo"><label class="lb" for="f-n">Nome</label><input class="in" id="f-n" autocomplete="name" maxlength="60"></div><div class="campo"><label class="lb" for="f-t">Numero WhatsApp</label><input class="in" id="f-t" type="tel" inputmode="tel" autocomplete="tel" maxlength="20" placeholder="333 000 0000"></div><?php endif ?>
<div class="campo"><label class="lb" for="f-c">Comune</label><select class="in" id="f-c"><?php foreach (COMUNI as $c) echo '<option' . ($io && $io['comune'] === $c ? ' selected' : '') . '>' . h($c) . '</option>' ?></select></div>
<div class="campo"><label class="lb" for="f-m">Messaggio, se vuoi</label><textarea class="in" id="f-m" maxlength="300" placeholder="Preferenze o domande, senza dati sulla salute"></textarea></div><input class="trap" id="f-s" tabindex="-1" autocomplete="off" aria-hidden="true">
<label class="spunta"><input type="checkbox" id="f-p"><span>Accetto che nome, numero e appuntamenti siano usati per gestire la prenotazione. <a href="privacy.php" target="_blank">Privacy</a></span></label>
<p class="er" id="e3" hidden></p><div class="pie"><button type="button" class="btn vuoto" data-passo="2">Indietro</button><button class="btn lucido" id="manda">Invia la richiesta</button></div></form>
<div class="corpo" id="p4" hidden><p class="riep" id="r4"></p><p>La richiesta è arrivata e l’orario è bloccato per te. Ricevi la conferma su WhatsApp<?= $io ? '' : ', insieme alla password per la tua pagina' ?>.</p><p style="margin-top:16px"><a class="btn wa" style="width:100%" id="scrivi" target="_blank" rel="noopener"><?= icona('wa') ?>Avvisa anche su WhatsApp</a></p><?php if ($io): ?><p style="margin-top:10px"><a class="btn vuoto" style="width:100%" href="c.php">Vedi i miei appuntamenti</a></p><?php endif ?></div></dialog>
<div class="inst-pop" id="ipop" role="dialog" aria-labelledby="ip-t" hidden><img src="icons/icon-192.png" alt="" width="48" height="48"><div><b id="ip-t">Installa <?= h($i['nome']) ?></b><span>Aggiungila alla schermata Home: si apre come un’app.</span></div><button class="btn lucido" id="ip-si">Installa</button><button class="ip-x" id="ip-no" aria-label="Chiudi"><?= icona('x') ?></button></div>
<dialog id="dinst" aria-labelledby="it"><div class="dh"><h2 id="it">Installa l’app</h2><button data-chiudi aria-label="Chiudi"><?= icona('x') ?></button></div><div class="corpo"><h3>iPhone</h3><ol><li>Apri questa pagina in Safari.</li><li>Tocca Condividi.</li><li>Scegli “Aggiungi alla schermata Home”.</li></ol><h3>Android</h3><ol><li>Apri questa pagina in Chrome.</li><li>Tocca il menu con i tre puntini.</li><li>Scegli “Installa app”.</li></ol></div></dialog>
<script type="application/json" id="dati"><?= $j($dati) ?></script><script src="<?= ver('assets/site.js') ?>" defer></script><?= analytics() ?></body></html>
