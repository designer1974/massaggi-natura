<?php
require __DIR__ . '/lib.php';
intestazioni(true);
$i = imp(); $vedi = false; $c = clienteOra();
if (isset($_GET['vedi'])) { // anteprima dall'admin, in sola lettura
    sessione(); $hp = leggiImp('password');
    $vedi = $hp && ($_SESSION['ok'] ?? '') === substr(hash('sha256', $hp), 0, 16);
    if (!$vedi) { header('Location: admin.php'); exit; }
    $c = q('SELECT * FROM clienti WHERE id=?', [(int)$_GET['vedi']])->fetch() ?: null;
    if (!$c) { header('Location: admin.php'); exit; }
}
$cambia = $c && !$vedi && $c['pw_scade'];
if ($c && !$cambia) {
    $app = q('SELECT * FROM app WHERE cliente=? ORDER BY inizio DESC LIMIT 60', [$c['id']])->fetchAll();
    $pros = array_reverse(array_filter($app, fn($a) => $a['inizio'] > adesso() && in_array($a['stato'], ['attesa', 'confermato', 'rifiutato'])));
    $prima = array_filter($app, fn($a) => !($a['inizio'] > adesso() && in_array($a['stato'], ['attesa', 'confermato', 'rifiutato'])));
    $n = fatti((int)$c['id']); $b = bollini($n); $premi = intdiv($n, 10) - $c['premi_usati'];
}
$st = ['attesa' => 'In attesa di conferma', 'confermato' => 'Confermato', 'rifiutato' => 'Orario non disponibile', 'fatto' => 'Fatto', 'annullato' => 'Annullato'];
?><!DOCTYPE html>
<html lang="it"><head><meta charset="utf-8"><title>La mia pagina</title><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="theme-color" content="#cfeaa9"><link rel="icon" href="icons/icon-192.png"><link rel="stylesheet" href="<?= ver('assets/site.css') ?>"></head><body>
<main class="area"><div class="testa"><a href="./"><?= h($i['nome']) ?></a><?php if ($c && !$vedi): ?><button class="btn vuoto" id="fuori" style="min-height:44px">Esci</button><?php endif ?></div>
<?php if ($vedi): ?><p class="avviso">Anteprima dall’admin: così la cliente vede la sua pagina.</p><?php endif ?>
<?php if (!$c): ?>
<section class="carta"><h1>La mia pagina</h1><p style="margin-top:8px">I tuoi appuntamenti e la tessera fedeltà.</p>
<div class="due-tab" role="tablist"><button role="tab" aria-selected="true" data-t="fe">Entra</button><button role="tab" aria-selected="false" data-t="fr">Registrati</button></div>
<form id="fe" novalidate><div class="campo"><label class="lb" for="e-t">Numero WhatsApp</label><input class="in" id="e-t" type="tel" inputmode="tel" autocomplete="username" maxlength="20"></div><div class="campo"><label class="lb" for="e-p">Password</label><input class="in" id="e-p" type="password" autocomplete="current-password"></div><p class="er" hidden></p><button class="btn lucido" style="width:100%;margin-top:6px">Entra</button><p class="nota">Password dimenticata? Vai su “Registrati” con lo stesso numero: te ne mando una nuova.</p></form>
<form id="fr" hidden novalidate><div class="campo"><label class="lb" for="r-n">Nome</label><input class="in" id="r-n" autocomplete="name" maxlength="60"></div><div class="campo"><label class="lb" for="r-t">Numero WhatsApp</label><input class="in" id="r-t" type="tel" inputmode="tel" autocomplete="tel" maxlength="20" placeholder="333 000 0000"></div><label class="spunta"><input type="checkbox" id="r-p"><span>Accetto che nome e numero siano usati per la mia pagina. <a href="privacy.php">Privacy</a></span></label><p class="er" hidden></p><button class="btn lucido" style="width:100%;margin-top:14px">Chiedi la password</button></form>
<div id="fine" hidden><h2>Ci siamo quasi</h2><p style="margin:8px 0 16px">Ricevi la password temporanea su WhatsApp, al numero che hai scritto. Poi torna qui e tocca “Entra”.</p><a class="btn wa" style="width:100%" target="_blank" rel="noopener"><?= icona('wa') ?>Scrivi su WhatsApp</a></div></section>
<?php elseif ($cambia): ?>
<section class="carta"><h1>Ciao <?= h($c['nome']) ?></h1><p style="margin:8px 0 16px">Scegli la tua password. Sostituisce quella temporanea.</p><form id="fn" novalidate><div class="campo"><label class="lb" for="n-p">Nuova password, almeno 8 caratteri</label><input class="in" id="n-p" type="password" autocomplete="new-password"></div><p class="er" hidden></p><button class="btn lucido" style="width:100%;margin-top:6px">Salva ed entra</button></form></section>
<?php else: ?>
<h1 style="margin-top:20px">Ciao <?= h($c['nome']) ?></h1>
<?php if ($premi > 0): ?><p class="avviso">Hai un premio da usare: <?= h($i['premio']) ?>. Scrivilo nel messaggio quando prenoti.</p><?php elseif ($b >= 5 && $b < 10): ?><p class="avviso"><?= $b === 9 ? 'Ne manca solo uno!' : 'Ancora ' . (10 - $b) . ' massaggi' ?> Poi ricevi <?= h($i['premio']) ?>.</p><?php endif ?>
<section class="carta"><h2>La tua tessera</h2><ul class="bolli" aria-label="<?= $b ?> foglie su 10"><?php for ($k = 1; $k <= 10; $k++) echo '<li class="' . ($k <= $b ? 'si' : '') . ($k === 10 ? ' dono' : '') . '">' . ($k === 10 ? icona('dono') : ($k <= $b ? icona('foglia') : $k)) . '</li>' ?></ul><p style="margin-top:16px"><b><?= $b ?> su 10.</b> <?= $b === 10 ? 'Tessera completa. Dal prossimo massaggio ne comincia una nuova.' : 'Ogni massaggio fatto aggiunge una foglia. Alla decima ricevi ' . h($i['premio']) . '.' ?></p></section>
<section class="carta"><h2>I prossimi appuntamenti</h2><?php if (!$pros): ?><p style="margin-top:8px">Nessun appuntamento. Scegli quando ti fa comodo.</p><?php endif; foreach ($pros as $a): ?>
<div class="riga"><span class="st <?= $a['stato'] ?>"><?= $st[$a['stato']] ?></span><p style="margin-top:7px"><b><?= ucfirst(quando($a['inizio'])) ?></b><br><?= h($a['servizio']) ?>, <?= $a['minuti'] ?> minuti, <?= $a['prezzo'] ?> €<br>A domicilio, <?= h($a['comune']) ?></p><?php if ($a['stato'] !== 'rifiutato' && !$vedi): ?><p style="margin-top:10px"><button class="btn vuoto" data-annulla="<?= $a['id'] ?>">Annulla</button></p><?php endif ?></div><?php endforeach ?>
<p style="margin-top:16px"><a class="btn lucido" style="width:100%" href="./#prenota"><?= icona('cal') ?>Prenota un massaggio</a></p><p class="er" id="ea" hidden></p></section>
<?php if ($prima): ?><section class="carta"><h2>I massaggi passati</h2><?php foreach ($prima as $a): ?><div class="riga"><b><?= h($a['servizio']) ?></b>, <?= $a['minuti'] ?> minuti<br><?= ucfirst(quando($a['inizio'])) ?> <span class="st <?= $a['stato'] ?>"><?= $st[$a['stato']] ?></span></div><?php endforeach ?></section><?php endif ?>
<?php if (!$vedi): ?><section class="carta"><details style="border:0"><summary>Cambia password</summary><form id="fn" novalidate><div class="campo"><label class="lb" for="n-v">Password attuale</label><input class="in" id="n-v" type="password" autocomplete="current-password"></div><div class="campo"><label class="lb" for="n-p">Nuova password, almeno 8 caratteri</label><input class="in" id="n-p" type="password" autocomplete="new-password"></div><p class="er" hidden></p><button class="btn">Salva</button></form></details></section><?php endif ?>
<?php endif ?></main><div class="prato"></div><script src="<?= ver('assets/cliente.js') ?>" defer></script></body></html>
