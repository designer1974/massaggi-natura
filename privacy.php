<?php require __DIR__ . '/lib.php'; intestazioni(); $i = imp(); ?><!DOCTYPE html>
<html lang="it"><head><meta charset="utf-8"><title>Privacy</title><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex"><link rel="icon" href="icons/icon-192.png"><link rel="stylesheet" href="<?= ver('assets/site.css') ?>"></head><body><main class="testo"><p><a href="./"><?= h($i['nome']) ?></a></p><h1 style="margin-top:16px">Privacy</h1>
<?php if ($i['esempio']): ?><p class="avviso">Testo di base per il sito di prova. Prima dell’apertura vanno aggiunti nome e contatti della titolare.</p><?php endif ?>
<h2>Quali dati</h2><p>Nome, numero di telefono, comune, appuntamenti, messaggio facoltativo e massaggi fatti. Non scrivere dati sulla salute nel messaggio: se servono, ne parliamo a voce.</p>
<h2>Perché</h2><p>Per gestire la prenotazione, confermarla su WhatsApp, darti accesso alla tua pagina e tenere la tessera fedeltà.</p>
<h2>Visite al sito</h2><p>Contiamo le visite con un codice anonimo che cambia ogni giorno. Non usiamo cookie pubblicitari e non conserviamo l’indirizzo internet.</p>
<h2>Cookie</h2><p>Solo uno, tecnico: ti tiene collegata alla tua pagina dopo l’accesso, per 60 giorni.</p>
<h2>Dove e per quanto</h2><p>I dati stanno sul server del sito, presso Hostinger. Restano finché sei cliente o finché chiedi di cancellarli. I messaggi passano da WhatsApp, con le sue regole.</p>
<h2>I tuoi diritti</h2><p>Puoi chiedere di vedere, correggere o cancellare i tuoi dati<?= $i['telefono'] ? ' scrivendo su WhatsApp al +' . h($i['telefono']) : ' scrivendo su WhatsApp' ?>. Puoi anche rivolgerti al Garante per la protezione dei dati personali.</p></main></body></html>
