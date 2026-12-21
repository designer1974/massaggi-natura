<?php
// Funzioni comuni: database, impostazioni, orari, messaggi.
declare(strict_types=1);
date_default_timezone_set('Europe/Rome');
mb_internal_encoding('UTF-8');
ini_set('display_errors', '0');

// Impronta della chiave monouso per creare la prima password dell'admin (la chiave non è nel codice).
const CHIAVE_PRIMO_ACCESSO = '649ee4e43df187efceeccdb98e4ea463725cf09f4e4aec7fd985f539d4cf834d';
const TITOLO = 'New Life Massaggi a domicilio Ravenna | Per donne';
const DESCRIZIONE = 'New Life, massaggiatrice a domicilio per donne a Ravenna, Faenza, Lugo, Cervia e provincia: massaggio rilassante, decontratturante e cervicale. Prenota online.';
const GIORNI = ['domenica', 'lunedì', 'martedì', 'mercoledì', 'giovedì', 'venerdì', 'sabato'];
const MESI = ['', 'gennaio', 'febbraio', 'marzo', 'aprile', 'maggio', 'giugno', 'luglio', 'agosto', 'settembre', 'ottobre', 'novembre', 'dicembre'];
const COMUNI = ['Ravenna', 'Alfonsine', 'Bagnacavallo', 'Bagnara di Romagna', 'Brisighella', 'Casola Valsenio', 'Castel Bolognese', 'Cervia', 'Conselice', 'Cotignola', 'Faenza', 'Fusignano', 'Lugo', 'Massa Lombarda', 'Riolo Terme', 'Russi', 'Sant’Agata sul Santerno', 'Solarolo'];

// Il database sta nella cartella personale dell'hosting, fuori dal sito pubblico.
function cartella(): string {
    static $c = null;
    if ($c) return $c;
    $c = getenv('MASSAGGI_DATI') ?: (preg_match('~^(/home/u\d+)/~', __DIR__, $m) ? $m[1] . '/massaggi-dati' : __DIR__ . '/dati');
    if (!is_dir($c)) mkdir($c, 0700, true);
    return $c;
}
function db(): PDO {
    static $d = null;
    if ($d) return $d;
    $d = new PDO('sqlite:' . cartella() . '/massaggi.sqlite', null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]);
    $d->exec('PRAGMA busy_timeout=5000; PRAGMA journal_mode=WAL; PRAGMA foreign_keys=ON');
    if ((int)$d->query('PRAGMA user_version')->fetchColumn() < 1) {
        $d->exec("CREATE TABLE IF NOT EXISTS imp(k TEXT PRIMARY KEY, v TEXT NOT NULL);
        CREATE TABLE IF NOT EXISTS clienti(id INTEGER PRIMARY KEY, nome TEXT NOT NULL, tel TEXT UNIQUE NOT NULL, comune TEXT, pw TEXT, pw_scade INTEGER NOT NULL DEFAULT 0, chiede INTEGER NOT NULL DEFAULT 0, premi_usati INTEGER NOT NULL DEFAULT 0, demo INTEGER NOT NULL DEFAULT 0, creato TEXT NOT NULL);
        CREATE TABLE IF NOT EXISTS app(id INTEGER PRIMARY KEY, cliente INTEGER NOT NULL REFERENCES clienti(id) ON DELETE CASCADE, servizio TEXT NOT NULL, minuti INTEGER NOT NULL, prezzo INTEGER NOT NULL, inizio TEXT NOT NULL, fine TEXT NOT NULL, comune TEXT, nota TEXT, stato TEXT NOT NULL DEFAULT 'attesa', creato TEXT NOT NULL);
        CREATE INDEX IF NOT EXISTS app_i ON app(inizio);
        CREATE TABLE IF NOT EXISTS avvisi(id INTEGER PRIMARY KEY, cliente INTEGER NOT NULL REFERENCES clienti(id) ON DELETE CASCADE, numero INTEGER NOT NULL, inviato INTEGER NOT NULL DEFAULT 0, UNIQUE(cliente, numero));
        CREATE TABLE IF NOT EXISTS visite(giorno TEXT, vid TEXT, ultimo INTEGER, scheda INTEGER NOT NULL DEFAULT 0, demo INTEGER NOT NULL DEFAULT 0, PRIMARY KEY(giorno, vid));
        CREATE TABLE IF NOT EXISTS accessi(chiave TEXT PRIMARY KEY, cliente INTEGER NOT NULL REFERENCES clienti(id) ON DELETE CASCADE, scade INTEGER NOT NULL);
        CREATE TABLE IF NOT EXISTS limiti(chiave TEXT, quando INTEGER);
        PRAGMA user_version=1;");
    }
    return $d;
}
function q(string $sql, array $p = []): PDOStatement { $s = db()->prepare($sql); $s->execute($p); return $s; }
function h(?string $s): string { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function adesso(): string { return date('Y-m-d H:i'); }

function predefinite(): array {
    $g = [['09:00', '13:00'], ['15:00', '19:00']];
    return [
        'nome' => 'New Life', 'telefono' => '393713185979', 'instagram' => '', 'facebook' => '', 'nascosto' => false, 'google' => '', 'ga4' => '', 'titolo' => '', 'descrizione' => '', 'esempio' => true,
        'orari' => [[], $g, $g, $g, $g, $g, [['09:00', '13:00']]], 'chiuso' => ['2026-12-25', '2026-12-26', '2027-01-01', '2027-01-06'],
        'insegna' => 'auto', 'pausa' => 30, 'giorni' => 30, 'premio' => 'un massaggio da 30 minuti in omaggio',
        'servizi' => [
            ['id' => 'schiena', 'url' => 'massaggio-decontratturante-ravenna', 'nome' => 'Decontratturante schiena e spalle', 'testo' => 'Massaggio decontratturante con manovre lente e profonde su dorso, spalle e zona lombare, per sciogliere tensioni e muscoli contratti.', 'zone' => ['schiena', 'spalle', 'lombari'], 'prezzi' => [[45, 45], [60, 55]], 'parole' => 'dorso tensione rigidità contratto decontratturante muscoli duri postura ufficio scrivania computer peso'],
            ['id' => 'collo', 'url' => 'massaggio-cervicale-ravenna', 'nome' => 'Cervicale, collo e spalle', 'testo' => 'Massaggio breve e mirato a collo, nuca e trapezio, anche da sedute. Per chi passa ore al computer o al telefono.', 'zone' => ['testa', 'collo', 'spalle'], 'prezzi' => [[30, 30]], 'parole' => 'cervicale nuca testa trapezio ufficio computer telefono pausa veloce seduta sedia'],
            ['id' => 'rilassante', 'url' => 'massaggio-rilassante-ravenna', 'nome' => 'Rilassante antistress', 'testo' => 'Massaggio rilassante su tutto il corpo, con olio tiepido, pressione leggera e nessuna fretta. Contro stress e stanchezza.', 'zone' => ['testa', 'collo', 'spalle', 'schiena', 'lombari', 'braccia', 'mani', 'gambe', 'piedi'], 'prezzi' => [[60, 55], [90, 75]], 'parole' => 'relax stress sonno dormire riposo antistress olio intero completo regalo stanchezza ansia corpo'],
            ['id' => 'gambe', 'url' => 'massaggio-drenante-gambe-ravenna', 'nome' => 'Drenante, gambe leggere', 'testo' => 'Massaggio drenante con movimenti dolci dal piede verso l’alto, per gambe pesanti e gonfie e per chi sta molto in piedi.', 'zone' => ['gambe', 'piedi'], 'prezzi' => [[45, 45]], 'parole' => 'pesanti gonfie drenante polpacci cosce caviglie ginocchia stanche lavoro estate'],
            ['id' => 'piedi', 'url' => 'massaggio-piedi-ravenna', 'nome' => 'Massaggio ai piedi', 'testo' => 'Pressioni su pianta, tallone e caviglia, ispirate alla riflessologia. Si resta vestite.', 'zone' => ['piedi'], 'prezzi' => [[30, 30]], 'parole' => 'plantare riflessologia tallone pianta caviglia camminare vestite'],
            ['id' => 'sport', 'url' => 'massaggio-sportivo-ravenna', 'nome' => 'Sportivo, dopo l’allenamento', 'testo' => 'Massaggio sportivo con ritmo più energico su gambe, braccia e schiena, dopo corsa, palestra o partita.', 'zone' => ['gambe', 'braccia', 'schiena', 'lombari'], 'prezzi' => [[60, 60]], 'parole' => 'sportivo corsa bici calcio palestra tennis padel maratona muscoli allenamento atleta polpacci'],
            ['id' => 'terza-eta', 'url' => 'massaggio-anziani-domicilio-ravenna', 'nome' => 'Dolce, per la terza età', 'testo' => 'Tocco delicato e tempi calmi, in poltrona o a letto, anche con un familiare presente.', 'zone' => ['mani', 'braccia', 'gambe', 'piedi', 'spalle'], 'prezzi' => [[30, 30], [45, 40]], 'parole' => 'anziana anziane nonna mamma suocera zia delicato leggero mani casa domicilio regalo'],
        ],
    ];
}
function imp(): array {
    static $i = null;
    if ($i === null) { $v = q("SELECT v FROM imp WHERE k='sito'")->fetchColumn(); $i = array_merge(predefinite(), $v ? json_decode($v, true) : []); if (!$i['telefono']) $i['telefono'] = predefinite()['telefono']; if (in_array($i['nome'], ['', 'Massaggi a Ravenna'], true)) $i['nome'] = 'New Life'; }
    return $i;
}
function scriviImp(string $k, string $v): void { q('INSERT INTO imp(k,v) VALUES(?,?) ON CONFLICT(k) DO UPDATE SET v=excluded.v', [$k, $v]); }
function leggiImp(string $k): ?string { $v = q('SELECT v FROM imp WHERE k=?', [$k])->fetchColumn(); return $v === false ? null : $v; }

// ── Orari ──
function fasce(string $giorno): array {
    $i = imp();
    return in_array($giorno, $i['chiuso'], true) ? [] : ($i['orari'][(int)date('w', strtotime($giorno))] ?? []);
}
function insegna(): array {
    $o = date('Y-m-d'); $n = date('H:i'); $m = imp()['insegna'];
    $oggi = fasce($o); $righe = array_map(fn($f) => $f[0] . ' – ' . $f[1], $oggi);
    $ap = false; $t = '';
    foreach ($oggi as $f) if ($n >= $f[0] && $n < $f[1]) { $ap = true; $t = 'Chiude alle ' . $f[1]; }
    if (!$ap) {
        foreach ($oggi as $f) if ($n < $f[0]) { $t = 'Apre alle ' . $f[0]; break; }
        for ($k = 1; !$t && $k < 15; $k++) { $g = date('Y-m-d', strtotime("+$k day")); $f = fasce($g); if ($f) $t = 'Apre ' . ($k === 1 ? 'domani' : GIORNI[(int)date('w', strtotime($g))]) . ' alle ' . $f[0][0]; }
    }
    if ($m === 'aperto' && !$ap) { $ap = true; $t = 'Aperta adesso'; }
    if ($m === 'chiuso' && $ap) { $ap = false; $t = 'Chiusa per ora'; }
    return ['aperto' => $ap, 'testo' => $t, 'oggi' => $righe ? implode('  ', $righe) : 'Oggi riposo'];
}
function occupati(string $da, string $a, int $tranne = 0): array {
    return q("SELECT inizio,fine FROM app WHERE stato IN('attesa','confermato','fatto') AND inizio>=? AND inizio<? AND id<>?", [$da, $a . ' 99', $tranne])->fetchAll();
}
function liberi(string $g, int $min, ?array $occ = null): array {
    $p = (int)imp()['pausa'] * 60; $occ ??= occupati($g, $g); $out = []; $lim = time() + 7200;
    foreach (fasce($g) as $f) {
        for ($t = strtotime("$g $f[0]"), $fine = strtotime("$g $f[1]"); $t + $min * 60 <= $fine; $t += 1800) {
            if ($t < $lim) continue;
            foreach ($occ as $o) if ($t < strtotime($o['fine']) + $p && $t + $min * 60 + $p > strtotime($o['inizio'])) continue 2;
            $out[] = date('H:i', $t);
        }
    }
    return $out;
}
function servizio(string $id, int $min): ?array {
    foreach (imp()['servizi'] as $s) if ($s['id'] === $id) foreach ($s['prezzi'] as $p) if ((int)$p[0] === $min) return ['nome' => $s['nome'], 'minuti' => $min, 'prezzo' => (int)$p[1]];
    return null;
}
function quando(string $d): string { $t = strtotime($d); return GIORNI[(int)date('w', $t)] . ' ' . date('j', $t) . ' ' . MESI[(int)date('n', $t)] . ' alle ' . date('H:i', $t); }

// ── WhatsApp, clienti, fedeltà ──
function telefono(string $t): ?string {
    $t = preg_replace('/[^\d+]/', '', $t);
    if (str_starts_with($t, '+')) $t = substr($t, 1); elseif (str_starts_with($t, '00')) $t = substr($t, 2);
    elseif (strlen($t) <= 11) $t = '39' . $t;
    $t = preg_replace('/\D/', '', $t);
    return preg_match('/^\d{10,15}$/', $t) ? $t : null;
}
function wa(string $tel, string $testo): string { return 'https://wa.me/' . preg_replace('/\D/', '', $tel) . '?text=' . rawurlencode($testo); }
function base(): string {
    $host = $_SERVER['HTTP_HOST'] ?? 'm.devoo.it';
    if (preg_match('/^(localhost|127\.0\.0\.1)(:\d+)?$/', $host)) return 'http://' . $host;
    return preg_match('/(^|\.)massaggiravenna\.it$/i', $host) ? 'https://massaggiravenna.it' : 'https://m.devoo.it';
}
function pagina(): string { return base() . '/c.php'; }
// Accesso delle clienti: nel database restano solo le impronte di password e cookie.
function clienteOra(): ?array {
    $k = $_COOKIE['cliente'] ?? ''; if (!is_string($k) || strlen($k) !== 64) return null;
    return q('SELECT c.* FROM accessi a JOIN clienti c ON c.id=a.cliente WHERE a.chiave=? AND a.scade>?', [hash('sha256', $k), time()])->fetch() ?: null;
}
function apriAccesso(int $c): void {
    $k = bin2hex(random_bytes(32)); $f = time() + 60 * 86400;
    q('DELETE FROM accessi WHERE scade<?', [time()]); q('INSERT INTO accessi VALUES(?,?,?)', [hash('sha256', $k), $c, $f]);
    setcookie('cliente', $k, ['expires' => $f, 'path' => '/', 'secure' => str_starts_with(base(), 'https'), 'httponly' => true, 'samesite' => 'Lax']);
}
function passwordTemporanea(int $c): string {
    $l = 'abcdefghjkmnpqrstuvwxyz23456789'; $p = ''; for ($i = 0; $i < 8; $i++) $p .= $l[random_int(0, strlen($l) - 1)];
    q('UPDATE clienti SET pw=?, pw_scade=?, chiede=0 WHERE id=?', [password_hash($p, PASSWORD_DEFAULT), time() + 7 * 86400, $c]);
    q('DELETE FROM accessi WHERE cliente=?', [$c]);
    return $p;
}
function fatti(int $c): int { return (int)q("SELECT COUNT(*) FROM app WHERE cliente=? AND stato='fatto'", [$c])->fetchColumn(); }
function bollini(int $n): int { return $n ? ($n - 1) % 10 + 1 : 0; }
function testoFedelta(array $c, int $n): string {
    $b = bollini($n); $pr = imp()['premio'];
    $x = $b === 10 ? "hai completato la tessera: 10 massaggi su 10! Il tuo premio è $pr." : ($b === 9 ? "sei a 9 massaggi su 10: ne manca solo uno per ricevere $pr." : "sei a $b massaggi su 10. Ancora " . (10 - $b) . " e ricevi $pr.");
    return "Ciao {$c['nome']}, $x\n\nLa tua tessera: " . pagina();
}
function aggiornaAvvisi(int $c): void {
    $n = fatti($c); $b = bollini($n);
    q('DELETE FROM avvisi WHERE cliente=? AND inviato=0', [$c]);
    if ($b >= 5) q('INSERT OR IGNORE INTO avvisi(cliente,numero) VALUES(?,?)', [$c, $n]);
}

// ── Sicurezza ──
function intestazioni(bool $privata = false): void {
    header("Content-Security-Policy: default-src 'self'; img-src 'self' data: https://*.google-analytics.com https://*.googletagmanager.com; style-src 'self' 'unsafe-inline'; script-src 'self' https://www.googletagmanager.com; connect-src 'self' https://*.google-analytics.com https://*.analytics.google.com https://*.googletagmanager.com; frame-ancestors 'self'; base-uri 'none'; form-action 'self'");
    header('X-Content-Type-Options: nosniff'); header('Referrer-Policy: no-referrer'); header('X-Frame-Options: SAMEORIGIN');
    if ($privata) { header('Cache-Control: no-store, private'); header('X-Robots-Tag: noindex, nofollow'); } else header('Cache-Control: no-cache');
}
function impronta(bool $visita = false): string {
    $g = date('Y-m-d'); $s = json_decode(leggiImp('sale') ?? '[]', true);
    if (($s['g'] ?? '') !== $g) { $s = ['g' => $g, 's' => bin2hex(random_bytes(16))]; scriviImp('sale', json_encode($s)); }
    return substr(hash('sha256', $s['s'] . ($_SERVER['REMOTE_ADDR'] ?? '') . ($_SERVER['HTTP_USER_AGENT'] ?? '') . ($visita ? ($_SERVER['HTTP_X_FORWARDED_FOR'] ?? '') : '')), 0, 24);
}
// Vero se la chiave ha superato $max richieste negli ultimi $sec secondi.
function troppe(string $chiave, int $max, int $sec, bool $conta = true): bool {
    q('DELETE FROM limiti WHERE quando<?', [time() - 86400]);
    $n = (int)q('SELECT COUNT(*) FROM limiti WHERE chiave=? AND quando>?', [$chiave, time() - $sec])->fetchColumn();
    if ($n >= $max) return true;
    if ($conta) q('INSERT INTO limiti VALUES(?,?)', [$chiave, time()]);
    return false;
}
function sessione(): void {
    session_name('massaggi_admin');
    session_set_cookie_params(['lifetime' => 0, 'path' => '/', 'secure' => str_starts_with(base(), 'https'), 'httponly' => true, 'samesite' => 'Strict']);
    $d = cartella() . '/sessioni'; if (!is_dir($d)) mkdir($d, 0700); session_save_path($d); ini_set('session.gc_maxlifetime', '28800');
    session_start();
}
// Settimana da lunedì a domenica, per la tabella degli orari.
function settimana(): array {
    $o = imp()['orari']; $n = ['Lunedì', 'Martedì', 'Mercoledì', 'Giovedì', 'Venerdì', 'Sabato', 'Domenica']; $out = [];
    foreach ([1, 2, 3, 4, 5, 6, 0] as $k => $d) $out[] = [$n[$k], $o[$d] ? implode(' e ', array_map(fn($f) => "$f[0] – $f[1]", $o[$d])) : 'Chiuso', $d === (int)date('w')];
    return $out;
}
// Chiusure dei prossimi 60 giorni che cadono in un giorno di apertura.
function chiusure(): array {
    $o = date('Y-m-d'); $f = date('Y-m-d', strtotime('+60 day')); $or = imp()['orari'];
    return array_map(fn($g) => date('j', strtotime($g)) . ' ' . MESI[(int)date('n', strtotime($g))], array_values(array_filter(imp()['chiuso'], fn($g) => $g >= $o && $g <= $f && !empty($or[(int)date('w', strtotime($g))]))));
}
// Accorcia a fine parola, per le descrizioni di Google.
function taglia(string $t, int $max = 158): string { if (mb_strlen($t) <= $max) return $t; $t = mb_substr($t, 0, $max - 1); return rtrim(mb_substr($t, 0, (int)mb_strrpos($t, ' ')), ' ,.;:') . '…'; }
function slugify(string $s): string { return trim(preg_replace('/[^a-z0-9]+/', '-', strtolower(strtr($s, ['’' => '-', 'à' => 'a', 'è' => 'e', 'é' => 'e', 'ì' => 'i', 'ò' => 'o', 'ù' => 'u', 'À' => 'a', 'È' => 'e']))), '-'); }
function slugComune(string $c): string { return 'massaggi-' . slugify($c); }
function slugServizio(array $s): string { return $s['url'] ?? ('massaggio-' . $s['id']); }
// Banner cookie e Google Analytics: il codice parte solo dopo il consenso.
function analytics(): string {
    $g = imp()['ga4']; if (!$g) return '';
    return '<div class="cookie" id="cookie" hidden role="dialog" aria-labelledby="ck-t"><p id="ck-t"><b>Cookie</b> Usiamo Google Analytics per capire come viene usato il sito, solo se accetti. <a href="privacy.php#cookie">Dettagli</a></p><div><button class="btn vuoto" data-ck="no">Rifiuta</button><button class="btn" data-ck="si">Accetta</button></div></div><script src="' . ver('assets/consenso.js') . '" data-ga="' . h($g) . '" defer></script>';
}
const CHIAVI = [
    'schiena' => 'Per chi cerca un massaggio alla schiena a domicilio: schiena rigida dopo il lavoro, spalle contratte, zona lombare tesa. È il massaggio decontratturante più richiesto da chi passa la giornata in piedi o alla scrivania.',
    'collo' => 'Lo cerchi come massaggio cervicale, massaggio al collo o alle spalle? È questo. Bastano 30 minuti, anche in pausa pranzo o la sera, seduta su una sedia di casa tua.',
    'rilassante' => 'Il classico massaggio rilassante total body con olio: antistress, per dormire meglio e staccare la testa. È anche un bel regalo per una mamma, un’amica o una sorella.',
    'gambe' => 'Per chi cerca un massaggio drenante o un massaggio per gambe pesanti, gonfie o stanche: movimenti lenti e leggeri, soprattutto d’estate o dopo tante ore in piedi.',
    'piedi' => 'Per chi cerca un massaggio ai piedi o un trattamento ispirato alla riflessologia plantare, senza spogliarsi. Rilassa dopo una giornata in piedi o con le scarpe strette.',
    'sport' => 'Massaggio sportivo a domicilio per chi corre, va in bici, in palestra o gioca a padel: ritmo più deciso per i muscoli stanchi dopo l’allenamento o una gara.',
    'terza-eta' => 'Massaggio a domicilio per anziane: per una mamma o una nonna che esce poco di casa. Tocco leggero, sulla sua poltrona o sul suo letto, senza fretta.',
];
const FOTO = [
    'spalle' => ['massaggio-spalle-a-domicilio-ravenna', 'Massaggiatrice a domicilio a Ravenna fa un massaggio alle spalle a una donna seduta sul divano di casa', 'Massaggio a spalle e collo, sul divano di casa'],
    'cervicale' => ['massaggio-cervicale-a-domicilio-ravenna', 'Massaggio cervicale a domicilio: la massaggiatrice tratta collo e nuca di una donna sdraiata sotto una coperta', 'Massaggio cervicale, sdraiata e coperta'],
    'lettino' => ['massaggio-rilassante-lettino-a-domicilio', 'Massaggio rilassante a domicilio su lettino portatile, donna coperta da asciugamani bianchi', 'Massaggio rilassante sul lettino portatile'],
    'schiena' => ['massaggio-decontratturante-schiena-ravenna', 'Massaggio decontratturante alla schiena e alle spalle per donne, a domicilio in provincia di Ravenna', 'Massaggio decontratturante alla schiena'],
    'anziani-letto' => ['massaggio-anziani-a-letto-domicilio-ravenna', 'Massaggio dolce alla schiena per una signora anziana sdraiata sul suo letto, a domicilio a Ravenna', 'Massaggio dolce a letto, per la terza età'],
    'anziani-seduta' => ['massaggio-spalle-anziana-a-domicilio', 'Massaggiatrice a domicilio massaggia le spalle di una signora anziana seduta sul bordo del letto', 'Massaggio alle spalle, seduta sul letto'],
    'anziani-divano' => ['massaggio-dolce-terza-eta-a-domicilio-ravenna', 'Massaggio dolce a domicilio per la terza età: signora anziana seduta sul divano con la massaggiatrice alle spalle', 'Massaggio per la terza età, seduta sul divano'],
];
const FOTO_SERVIZIO = ['schiena' => 'schiena', 'collo' => 'cervicale', 'rilassante' => 'lettino', 'gambe' => 'lettino', 'piedi' => 'spalle', 'sport' => 'schiena', 'terza-eta' => 'anziani-letto'];
function fotoUrl(string $k): string { return base() . '/img/foto/' . FOTO[$k][0] . '.jpg'; }
function foto(string $k, bool $prima = false, bool $didascalia = true): string {
    [$f, $alt, $cap] = FOTO[$k]; $p = 'img/foto/' . $f;
    return '<figure class="foto"><picture><source type="image/webp" srcset="' . $p . '-640.webp 640w, ' . $p . '-1200.webp 1200w" sizes="(min-width:900px) 440px, 92vw"><img src="' . $p . '.jpg" alt="' . h($alt) . '" width="1200" height="670"' . ($prima ? ' fetchpriority="high"' : ' loading="lazy"') . ' decoding="async"></picture>' . ($didascalia ? '<figcaption>' . h($cap) . '</figcaption>' : '') . '</figure>';
}
function logo(): string {
    return '<span class="logo"><svg viewBox="0 0 40 40" aria-hidden="true"><defs><linearGradient id="lg" x1="0" y1="1" x2="1" y2="0"><stop offset="0" stop-color="#7fbf3f"/><stop offset="1" stop-color="#d4f07a"/></linearGradient></defs><path d="M20 37V21" stroke="#b9e06a" stroke-width="2.4" stroke-linecap="round" fill="none"/><path d="M20 22C19 12 12 7 4 7c0 9 6 15 16 15z" fill="url(#lg)"/><path d="M20 19c1-9 7-14 16-14 0 9-6 14-16 14z" fill="url(#lg)" opacity=".85"/></svg><span><b>' . h(imp()['nome']) . '</b><small>massaggi a Ravenna</small></span></span>';
}
function marchio(string $t, int $max = 60): string { return mb_strlen($t . ' | ' . imp()['nome']) <= $max ? $t . ' | ' . imp()['nome'] : $t; }
function icona(string $n): string { return '<svg class="i' . (in_array($n, ['wa', 'ig', 'fb']) ? ' pieno' : '') . '" aria-hidden="true"><use href="assets/icone.svg#' . $n . '"/></svg>'; }
function ver(string $f): string { return $f . '?v=' . substr(md5_file(__DIR__ . '/' . $f), 0, 8); }
