<?php
// Tutte le richieste del sito e dell'admin. Risponde sempre in JSON.
declare(strict_types=1);
require __DIR__ . '/lib.php';
intestazioni(true);
header('Content-Type: application/json; charset=utf-8');
function esci(array $d, int $c = 200): never { http_response_code($c); echo json_encode($d, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); exit; }
function errore(string $m, int $c = 400): never { esci(['errore' => $m], $c); }
set_exception_handler(function ($e) { error_log((string)$e); errore('Qualcosa non ha funzionato. Riprova tra poco.', 500); });

$a = $_GET['a'] ?? '';
$post = $_SERVER['REQUEST_METHOD'] === 'POST';
$in = $post ? (json_decode(file_get_contents('php://input'), true) ?: []) : [];
$s = fn(string $k, int $max = 200): string => is_scalar($in[$k] ?? null) ? mb_substr(trim((string)$in[$k]), 0, $max) : '';
if ($post && !str_starts_with($_SERVER['CONTENT_TYPE'] ?? '', 'application/json')) errore('Richiesta non valida.');

function crea(array $c, array $sv, string $inizio, string $comune, string $nota, string $stato): int {
    q('INSERT INTO app(cliente,servizio,minuti,prezzo,inizio,fine,comune,nota,stato,creato) VALUES(?,?,?,?,?,?,?,?,?,?)',
        [$c['id'], $sv['nome'], $sv['minuti'], $sv['prezzo'], $inizio, date('Y-m-d H:i', strtotime($inizio) + $sv['minuti'] * 60), $comune, $nota, $stato, adesso()]);
    return (int)db()->lastInsertId();
}
function clienteDa(string $nome, string $tel, string $comune): array {
    $c = q('SELECT * FROM clienti WHERE tel=?', [$tel])->fetch();
    if ($c) return $c;
    q('INSERT INTO clienti(nome,tel,comune,creato) VALUES(?,?,?,?)', [$nome, $tel, $comune, adesso()]);
    return q('SELECT * FROM clienti WHERE id=?', [(int)db()->lastInsertId()])->fetch();
}
$data = fn(string $g): bool => (bool)preg_match('/^\d{4}-\d\d-\d\d$/', $g) && checkdate((int)substr($g, 5, 2), (int)substr($g, 8, 2), (int)substr($g, 0, 4));

// ───────── Sito pubblico ─────────
if ($a === 'ping' && $post) {
    $ua = $_SERVER['HTTP_USER_AGENT'] ?? '';
    if (!preg_match('/bot|crawl|spider|slurp|headlesschrome|lighthouse/i', $ua) || getenv('MASSAGGI_DATI'))
        q('INSERT INTO visite(giorno,vid,ultimo,scheda) VALUES(?,?,?,?) ON CONFLICT(giorno,vid) DO UPDATE SET ultimo=excluded.ultimo, scheda=MAX(scheda,excluded.scheda)', [date('Y-m-d'), impronta(true), time(), empty($in['scheda']) ? 0 : 1]);
    esci(insegna());
}
if ($a === 'liberi') {
    $min = (int)($_GET['min'] ?? 0); if ($min < 15 || $min > 240) errore('Durata non valida.');
    $n = (int)imp()['giorni']; $occ = [];
    foreach (occupati(date('Y-m-d'), date('Y-m-d', strtotime("+$n day"))) as $o) $occ[substr($o['inizio'], 0, 10)][] = $o;
    $out = []; for ($k = 0; $k <= $n; $k++) { $g = date('Y-m-d', strtotime("+$k day")); $out[$g] = liberi($g, $min, $occ[$g] ?? []); }
    esci(['giorni' => $out]);
}
if ($a === 'prenota' && $post) {
    if ($s('sito')) esci(['ok' => true]); // campo trappola per i robot
    $sv = servizio($s('servizio', 40), (int)$s('minuti')); if (!$sv) errore('Scegli un massaggio.');
    $g = $s('giorno', 10); $o = $s('ora', 5);
    if (!$data($g) || !preg_match('/^\d\d:\d\d$/', $o)) errore('Scegli giorno e ora.');
    if ($g > date('Y-m-d', strtotime('+' . (int)imp()['giorni'] . ' day'))) errore('Questa data è troppo lontana.');
    $mia = clienteOra();
    $nome = $s('nome', 60); $tel = telefono($s('tel', 30)); $com = $s('comune', 40);
    if (!$mia) { if (mb_strlen($nome) < 2) errore('Scrivi il tuo nome.'); if (!$tel) errore('Controlla il numero WhatsApp.'); }
    if (!in_array($com, COMUNI, true)) errore('Scegli il comune.');
    if (($in['privacy'] ?? false) !== true) errore('Serve il consenso per usare i tuoi dati.');
    if (troppe('pren' . impronta(), 6, 3600)) errore('Hai inviato molte richieste. Riprova tra un’ora.', 429);
    db()->exec('BEGIN IMMEDIATE');
    if (!in_array($o, liberi($g, $sv['minuti']), true)) { db()->exec('ROLLBACK'); errore('Questo orario è appena stato preso. Scegline un altro.', 409); }
    $c = $mia ?: clienteDa($nome, $tel, $com);
    if ((int)q("SELECT COUNT(*) FROM app WHERE cliente=? AND stato='attesa'", [$c['id']])->fetchColumn() >= 3) { db()->exec('ROLLBACK'); errore('Hai già tre richieste in attesa. Aspetta la conferma.', 429); }
    crea($c, $sv, "$g $o", $com, $s('nota', 300), 'attesa');
    db()->exec('COMMIT');
    $n = $mia ? $c['nome'] : $nome;
    $t = "Buongiorno, sono $n. Ho chiesto un appuntamento dal sito.\n\nServizio: {$sv['nome']}, {$sv['minuti']} minuti\nQuando: " . quando("$g $o") . "\nComune: $com\n\nMi conferma?";
    esci(['ok' => true, 'quando' => quando("$g $o"), 'servizio' => "{$sv['nome']}, {$sv['minuti']} minuti", 'wa' => wa(imp()['telefono'], $t), 'dentro' => (bool)$mia]);
}
if ($a === 'annulla' && $post) {
    $c = clienteOra(); if (!$c) errore('Accedi di nuovo.', 401);
    $n = q("UPDATE app SET stato='annullato' WHERE id=? AND cliente=? AND stato IN('attesa','confermato') AND inizio>?", [(int)$s('id'), $c['id'], adesso()])->rowCount();
    $n ? esci(['ok' => true]) : errore('Questo appuntamento non si può più annullare da qui.');
}

if ($a === 'registra' && $post) {
    $nome = $s('nome', 60); $tel = telefono($s('tel', 30));
    if (mb_strlen($nome) < 2) errore('Scrivi il tuo nome.'); if (!$tel) errore('Controlla il numero WhatsApp.');
    if (($in['privacy'] ?? false) !== true) errore('Serve il consenso per usare i tuoi dati.');
    if (troppe('reg' . impronta(), 5, 3600)) errore('Hai fatto molte richieste. Riprova tra un’ora.', 429);
    q('UPDATE clienti SET chiede=1 WHERE id=?', [clienteDa($nome, $tel, '')['id']]);
    esci(['ok' => true, 'wa' => wa(imp()['telefono'], "Buongiorno, sono $nome. Mi sono registrata sul sito e aspetto la password.")]); // stessa risposta se il numero c'è già
}
if ($a === 'accedi' && $post) {
    $tel = telefono($s('tel', 30)); $pw = is_string($in['password'] ?? null) ? trim($in['password']) : ''; $k = 'cli' . ($tel ?? '?'); $ki = 'clip' . impronta();
    if (troppe($k, 8, 1800, false) || troppe($ki, 20, 1800, false)) errore('Troppi tentativi. Riprova tra mezz’ora.', 429);
    $c = $tel ? q('SELECT * FROM clienti WHERE tel=?', [$tel])->fetch() : false;
    $ok = password_verify($pw, $c['pw'] ?? '$2y$10$7Y4zQNjCGBfNTTv79zaO/O0Iyt9qYLjLimlmSqXygVxHdQELs8QPy');
    if (!$c || !$ok) { troppe($k, 8, 1800); troppe($ki, 20, 1800); errore('Numero o password non corretti.', 403); }
    if ($c['pw_scade'] && $c['pw_scade'] < time()) errore('La password temporanea è scaduta. Chiedine una nuova.', 403);
    apriAccesso((int)$c['id']); esci(['ok' => true]);
}
if ($a === 'nuovapw' && $post) {
    $c = clienteOra(); if (!$c) errore('Accedi di nuovo.', 401);
    $n = is_string($in['nuova'] ?? null) ? trim($in['nuova']) : ''; if (mb_strlen($n) < 8) errore('Usa almeno 8 caratteri.');
    if (!$c['pw_scade'] && !password_verify((string)($in['vecchia'] ?? ''), (string)$c['pw'])) errore('La password attuale non è corretta.', 403);
    if ($c['pw_scade'] && password_verify($n, (string)$c['pw'])) errore('Scegli una password diversa da quella temporanea.');
    q('UPDATE clienti SET pw=?, pw_scade=0 WHERE id=?', [password_hash($n, PASSWORD_DEFAULT), $c['id']]);
    q('DELETE FROM accessi WHERE cliente=?', [$c['id']]); apriAccesso((int)$c['id']); esci(['ok' => true]);
}
if ($a === 'fuori' && $post) { if (is_string($_COOKIE['cliente'] ?? null)) q('DELETE FROM accessi WHERE chiave=?', [hash('sha256', $_COOKIE['cliente'])]); setcookie('cliente', '', 1, '/'); esci(['ok' => true]); }

// ───────── Admin ─────────
sessione();
if ($a === 'entra' && $post) {
    $k = 'login' . impronta(); $hash = leggiImp('password'); $pw = is_string($in['password'] ?? null) ? $in['password'] : '';
    if (troppe($k, 8, 900, false) || troppe('login', 60, 900, false)) errore('Troppi tentativi. Riprova tra 15 minuti.', 429);
    if ($hash === null) {
        if (!hash_equals(CHIAVE_PRIMO_ACCESSO, hash('sha256', $s('chiave', 64)))) { troppe($k, 8, 900); troppe('login', 60, 900); errore('Apri il link di primo accesso.', 403); }
        if (mb_strlen($pw) < 10) errore('Usa almeno 10 caratteri.');
        q("INSERT OR IGNORE INTO imp(k,v) VALUES('password',?)", [password_hash($pw, PASSWORD_DEFAULT)]);
        $hash = leggiImp('password');
    }
    if (!password_verify($pw, $hash)) { troppe($k, 8, 900); troppe('login', 60, 900); errore('Password non corretta.', 403); }
    session_regenerate_id(true); $_SESSION['ok'] = substr(hash('sha256', $hash), 0, 16); $_SESSION['csrf'] = bin2hex(random_bytes(16));
    esci(['ok' => true]);
}
$hash = leggiImp('password');
if (!$hash || ($_SESSION['ok'] ?? '') !== substr(hash('sha256', $hash), 0, 16)) errore('Accedi di nuovo.', 401);
if ($post && !hash_equals($_SESSION['csrf'], $_SERVER['HTTP_X_CSRF'] ?? '')) errore('Sessione scaduta. Ricarica la pagina.', 403);

function statistiche(): array {
    $per = function (string $da, string $a): array {
        $v = q('SELECT COUNT(*) v, COALESCE(SUM(scheda),0) s FROM visite WHERE giorno>=? AND giorno<=?', [$da, $a])->fetch();
        $p = (int)q("SELECT COUNT(*) FROM app WHERE creato>=? AND creato<?", [$da, $a . ' 99'])->fetchColumn();
        return ['visite' => (int)$v['v'], 'schede' => (int)$v['s'], 'prenotazioni' => $p, 'punti' => (int)$v['v'] + 5 * (int)$v['s'] + 20 * $p];
    };
    $d = fn(string $x) => date('Y-m-d', strtotime($x)); $o = $d('today');
    $g = []; for ($k = 29; $k >= 0; $k--) { $x = $d("-$k day"); $g[$x] = 0; }
    foreach (q('SELECT giorno,COUNT(*) n FROM visite WHERE giorno>=? GROUP BY giorno', [$d('-29 day')]) as $r) if (isset($g[$r['giorno']])) $g[$r['giorno']] = (int)$r['n'];
    return ['online' => (int)q('SELECT COUNT(*) FROM visite WHERE ultimo>? AND demo=0', [time() - 100])->fetchColumn(),
        'oggi' => $per($o, $o) + ['prima' => $per($d('-1 day'), $d('-1 day'))['punti']],
        'settimana' => $per($d('-6 day'), $o) + ['prima' => $per($d('-13 day'), $d('-7 day'))['punti']],
        'mese' => $per($d('-29 day'), $o) + ['prima' => $per($d('-59 day'), $d('-30 day'))['punti']], 'giorni' => $g];
}
function tutto(): array {
    $app = q("SELECT a.*, c.nome, c.tel, c.demo FROM app a JOIN clienti c ON c.id=a.cliente WHERE a.inizio>=? ORDER BY a.inizio", [date('Y-m-d', strtotime('-60 day'))])->fetchAll();
    foreach ($app as &$x) {
        $q = quando($x['inizio']); $d = "{$x['servizio']}, {$x['minuti']} minuti";
        $m = ['rifiuta' => "Ciao {$x['nome']}, purtroppo $q non riesco a venire. Scegli un altro orario qui: " . base(),
            'sposta' => "Ciao {$x['nome']}, il tuo appuntamento è stato spostato.\n\n$d\nNuovo orario: $q\n\nPer te va bene?",
            'ricorda' => "Ciao {$x['nome']}, ti ricordo il tuo appuntamento: $q, $d. A presto!"];
        $x['wa'] = array_map(fn($t) => wa($x['tel'], $t), $m); $x['quando'] = $q;
    }
    unset($x);
    $cl = q("SELECT c.*, (SELECT COUNT(*) FROM app WHERE cliente=c.id AND stato='fatto') fatti, (SELECT MAX(inizio) FROM app WHERE cliente=c.id AND stato='fatto') ultimo, (SELECT COALESCE(SUM(prezzo),0) FROM app WHERE cliente=c.id AND stato='fatto') speso FROM clienti c ORDER BY c.nome COLLATE NOCASE")->fetchAll();
    $av = []; foreach (q('SELECT v.id, v.numero, c.nome, c.tel FROM avvisi v JOIN clienti c ON c.id=v.cliente WHERE v.inviato=0 ORDER BY v.id') as $v) $av[] = ['id' => $v['id'], 'nome' => $v['nome'], 'bollini' => bollini((int)$v['numero']), 'wa' => wa($v['tel'], testoFedelta($v, (int)$v['numero']))];
    foreach ($cl as &$c) { $c['bollini'] = bollini((int)$c['fatti']); $c['premi'] = intdiv((int)$c['fatti'], 10) - (int)$c['premi_usati']; $c['accesso'] = !$c['pw'] ? 'mai' : ($c['pw_scade'] ? 'temporanea' : 'attivo'); $c['wa'] = wa($c['tel'], "Ciao {$c['nome']}, "); unset($c['pw'], $c['pw_scade']); }
    return ['adesso' => adesso(), 'app' => $app, 'clienti' => $cl, 'avvisi' => $av, 'stat' => statistiche(), 'imp' => imp(), 'insegna' => insegna(), 'dominio' => preg_replace('~^https?://~', '', base()), 'seo' => ['titolo' => TITOLO, 'descrizione' => DESCRIZIONE, 'pagine' => 3 + count(COMUNI) + count(imp()['servizi'])], 'comuni' => COMUNI, 'demo' => (bool)q('SELECT COUNT(*) FROM clienti WHERE demo=1')->fetchColumn()];
}
if ($a === 'tutto') esci(tutto());
if ($a === 'orari') { $g = (string)($_GET['g'] ?? ''); if (!$data($g)) errore('Data non valida.'); esci(['ore' => liberi($g, max(15, (int)($_GET['min'] ?? 60)), occupati($g, $g, (int)($_GET['id'] ?? 0)))]); }
if (!$post) errore('Non trovato.', 404);
switch ($a) {
    case 'esci': $_SESSION = []; session_destroy(); esci(['ok' => true]);
    case 'stato':
        $st = $s('stato'); if (!in_array($st, ['attesa', 'confermato', 'rifiutato', 'fatto', 'annullato'], true)) errore('Stato non valido.');
        $x = q('SELECT cliente FROM app WHERE id=?', [(int)$s('id')])->fetch(); if (!$x) errore('Appuntamento non trovato.', 404);
        q('UPDATE app SET stato=? WHERE id=?', [$st, (int)$s('id')]); aggiornaAvvisi((int)$x['cliente']); break;
    case 'sposta':
        $g = $s('giorno', 10); $o = $s('ora', 5); $x = q('SELECT * FROM app WHERE id=?', [(int)$s('id')])->fetch();
        if (!$x || !$data($g) || !preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $o)) errore('Scegli giorno e ora.');
        $f = date('Y-m-d H:i', strtotime("$g $o") + $x['minuti'] * 60);
        foreach (occupati($g, $g, (int)$x['id']) as $y) if ("$g $o" < $y['fine'] && $f > $y['inizio']) errore('A quell’ora c’è già un altro appuntamento.', 409);
        q("UPDATE app SET inizio=?, fine=?, stato='confermato' WHERE id=?", ["$g $o", $f, $x['id']]); break;
    case 'nuovo':
        $sv = servizio($s('servizio', 40), (int)$s('minuti')); $tel = telefono($s('tel', 30)); $g = $s('giorno', 10); $o = $s('ora', 5);
        if (!$sv || !$tel || mb_strlen($s('nome', 60)) < 2 || !$data($g) || !preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $o) || !in_array($s('comune', 40), COMUNI, true)) errore('Compila tutti i campi.');
        $f = date('Y-m-d H:i', strtotime("$g $o") + $sv['minuti'] * 60);
        foreach (occupati($g, $g) as $y) if ("$g $o" < $y['fine'] && $f > $y['inizio']) errore('A quell’ora c’è già un altro appuntamento.', 409);
        crea(clienteDa($s('nome', 60), $tel, $s('comune', 40)), $sv, "$g $o", $s('comune', 40), $s('nota', 300), 'confermato'); break;
    case 'conferma': // conferma e prepara il messaggio; alla prima volta aggiunge la password temporanea
        $x = q('SELECT a.*, c.nome, c.tel, c.pw, c.chiede FROM app a JOIN clienti c ON c.id=a.cliente WHERE a.id=?', [(int)$s('id')])->fetch(); if (!$x) errore('Appuntamento non trovato.', 404);
        q("UPDATE app SET stato='confermato' WHERE id=?", [$x['id']]);
        $t = "Ciao {$x['nome']}, il tuo appuntamento è confermato.\n\n{$x['servizio']}, {$x['minuti']} minuti\n" . ucfirst(quando($x['inizio'])) . "\nA domicilio a {$x['comune']}\n\nMi scrivi l’indirizzo?\n\nLa tua pagina con appuntamenti e tessera fedeltà: " . pagina();
        if (!$x['pw'] || $x['chiede']) $t .= "\nNumero: +{$x['tel']}\nPassword temporanea: " . passwordTemporanea((int)$x['cliente']) . "\nVale 7 giorni, poi scegli la tua.";
        esci(tutto() + ['apri' => wa($x['tel'], $t)]);
    case 'accesso':
        $c = q('SELECT * FROM clienti WHERE id=?', [(int)$s('id')])->fetch(); if (!$c) errore('Cliente non trovata.', 404);
        $t = "Ciao {$c['nome']}, ecco l’accesso alla tua pagina con appuntamenti e tessera fedeltà.\n\n" . pagina() . "\nNumero: +{$c['tel']}\nPassword temporanea: " . passwordTemporanea((int)$c['id']) . "\n\nVale 7 giorni. Al primo accesso scegli la tua.";
        esci(tutto() + ['apri' => wa($c['tel'], $t)]);
    case 'avviso': q('UPDATE avvisi SET inviato=1 WHERE id=?', [(int)$s('id')]); break;
    case 'premio':
        $c = (int)$s('id'); $u = (int)q('SELECT premi_usati FROM clienti WHERE id=?', [$c])->fetchColumn();
        if (intdiv(fatti($c), 10) <= $u) errore('Nessun premio da usare.');
        q('UPDATE clienti SET premi_usati=premi_usati+1 WHERE id=?', [$c]); break;
    case 'elimina': q('DELETE FROM clienti WHERE id=?', [(int)$s('id')]); break;
    case 'salva':
        $n = $in['imp'] ?? []; $v = imp(); $ora = fn($x) => is_string($x) && preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $x);
        foreach (['nome' => 60, 'premio' => 120] as $k => $m) if (isset($n[$k])) { $t = mb_substr(trim((string)$n[$k]), 0, $m); if ($t === '') errore('Nome e premio non possono essere vuoti.'); $v[$k] = $t; }
        if (isset($n['telefono'])) { $t = trim((string)$n['telefono']); $v['telefono'] = $t === '' ? '' : (telefono($t) ?? errore('Controlla il numero WhatsApp.')); }
        foreach (['instagram' => 'instagram.com', 'facebook' => 'facebook.com'] as $k => $d) if (isset($n[$k])) { $t = trim((string)$n[$k]); if ($t !== '' && !preg_match('~^https://([a-z]+\.)?' . preg_quote($d) . '/\S+$~i', $t)) errore("Il link deve iniziare con https://www.$d/"); $v[$k] = $t; }
        if (isset($n['google'])) { $t = trim((string)$n['google']); if (preg_match('/content=["\']([^"\']+)/', $t, $m)) $t = $m[1]; if ($t !== '' && !preg_match('/^[\w-]{20,100}$/', $t)) errore('Il codice Google non sembra giusto. Copia tutto il tag.'); $v['google'] = $t; }
        if (isset($n['ga4'])) { $t = strtoupper(trim((string)$n['ga4'])); if ($t !== '' && !preg_match('/^G-[A-Z0-9]{4,15}$/', $t)) errore('L’ID di Analytics inizia con G-, per esempio G-AB12CD34EF.'); $v['ga4'] = $t; }
        foreach (['titolo' => 70, 'descrizione' => 170] as $k => $m) if (isset($n[$k])) $v[$k] = mb_substr(trim((string)$n[$k]), 0, $m);
        if (isset($n['insegna']) && in_array($n['insegna'], ['auto', 'aperto', 'chiuso'], true)) $v['insegna'] = $n['insegna'];
        if (isset($n['nascosto'])) $v['nascosto'] = (bool)$n['nascosto'];
        if (isset($n['esempio'])) $v['esempio'] = (bool)$n['esempio'];
        if (isset($n['pausa'])) $v['pausa'] = max(0, min(180, (int)$n['pausa']));
        if (isset($n['giorni'])) $v['giorni'] = max(7, min(90, (int)$n['giorni']));
        if (isset($n['orari'])) { $o = []; for ($k = 0; $k < 7; $k++) { $o[$k] = []; $fine = ''; foreach (array_slice((array)($n['orari'][$k] ?? []), 0, 3) as $f) { if (!$ora($f[0] ?? 0) || !$ora($f[1] ?? 0) || $f[0] >= $f[1] || $f[0] < $fine) errore('Controlla gli orari di ' . GIORNI[$k] . '.'); $o[$k][] = [$f[0], $f[1]]; $fine = $f[1]; } } $v['orari'] = $o; }
        if (isset($n['chiuso'])) { $v['chiuso'] = array_values(array_unique(array_filter((array)$n['chiuso'], fn($g) => is_string($g) && $data($g)))); sort($v['chiuso']); }
        if (isset($n['servizi'])) { $o = []; foreach (array_slice((array)$n['servizi'], 0, 30) as $x) {
            $nm = mb_substr(trim((string)($x['nome'] ?? '')), 0, 60); $pr = [];
            foreach (array_slice((array)($x['prezzi'] ?? []), 0, 5) as $p) { $m = (int)($p[0] ?? 0); $e = (int)($p[1] ?? -1); if ($m < 15 || $m > 240 || $e < 0 || $e > 999) errore("Controlla minuti e prezzo di “{$nm}”."); $pr[] = [$m, $e]; }
            if ($nm === '' || !$pr) errore('Ogni massaggio ha bisogno di un nome e di almeno un prezzo.');
            $id = preg_replace('/[^a-z0-9-]/', '', (string)($x['id'] ?? '')) ?: 's' . bin2hex(random_bytes(3));
            $u = preg_match('/^massaggio-[a-z0-9-]{3,60}$/', (string)($x['url'] ?? '')) ? $x['url'] : null;
            $o[] = ['id' => $id] + ($u ? ['url' => $u] : []) + ['nome' => $nm, 'testo' => mb_substr(trim((string)($x['testo'] ?? '')), 0, 200), 'zone' => array_values(array_intersect(['testa', 'collo', 'spalle', 'schiena', 'lombari', 'braccia', 'mani', 'gambe', 'piedi'], (array)($x['zone'] ?? []))), 'prezzi' => $pr, 'parole' => mb_substr((string)($x['parole'] ?? ''), 0, 300)];
        } if (!$o) errore('Serve almeno un massaggio.'); $v['servizi'] = $o; }
        scriviImp('sito', json_encode($v, JSON_UNESCAPED_UNICODE)); esci(['ok' => true]);
    case 'password':
        if (!password_verify((string)($in['vecchia'] ?? ''), $hash)) errore('La password attuale non è corretta.', 403);
        if (mb_strlen((string)($in['nuova'] ?? '')) < 10) errore('Usa almeno 10 caratteri.');
        $h = password_hash((string)$in['nuova'], PASSWORD_DEFAULT); scriviImp('password', $h); $_SESSION['ok'] = substr(hash('sha256', $h), 0, 16); esci(['ok' => true]);
    case 'demo':
        db()->beginTransaction(); q('DELETE FROM clienti WHERE demo=1'); q('DELETE FROM visite WHERE demo=1');
        if (!empty($in['si'])) {
            $sv = imp()['servizi'];
            foreach ([['Giulia (esempio)', 4, 'Ravenna'], ['Marta (esempio)', 8, 'Faenza'], ['Elena (esempio)', 10, 'Cervia'], ['Sara (esempio)', 1, 'Lugo'], ['Anna (esempio)', 0, 'Russi']] as $k => [$nm, $nf, $com]) {
                q('INSERT INTO clienti(nome,tel,comune,demo,creato) VALUES(?,?,?,1,?)', [$nm, '3900000000' . $k, $com, adesso()]); $id = (int)db()->lastInsertId();
                for ($j = 1; $j <= $nf; $j++) { $x = $sv[($j + $k) % count($sv)]; crea(['id' => $id], ['nome' => $x['nome'], 'minuti' => $x['prezzi'][0][0], 'prezzo' => $x['prezzi'][0][1]], date('Y-m-d', strtotime('-' . ($j * 8 + $k) . ' day')) . ' 10:00', $com, '', 'fatto'); }
                q("UPDATE app SET creato=inizio WHERE cliente=?", [$id]); aggiornaAvvisi($id);
                for ($t = 1, $fa = 0; $t < 20 && !$fa; $t++) { $g = date('Y-m-d', strtotime('+' . (intdiv($k, 2) + $t) . ' day')); $x = $sv[$k % count($sv)]; $l = liberi($g, $x['prezzi'][0][0]); if ($l) { crea(['id' => $id], ['nome' => $x['nome'], 'minuti' => $x['prezzi'][0][0], 'prezzo' => $x['prezzi'][0][1]], $g . ' ' . $l[$k % count($l)], $com, '', $k % 2 ? 'confermato' : 'attesa'); $fa = 1; } }
            }
            for ($k = 0; $k < 45; $k++) { $g = date('Y-m-d', strtotime("-$k day")); for ($j = 0, $n = 6 + ($k * 7 + 3) % 11; $j < $n; $j++) q('INSERT OR IGNORE INTO visite VALUES(?,?,0,?,1)', [$g, "demo$j", $j % 4 ? 0 : 1]); }
        }
        db()->commit(); break;
    default: errore('Non trovato.', 404);
}
esci(tutto());
