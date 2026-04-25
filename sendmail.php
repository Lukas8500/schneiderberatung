<?php
/**
 * Schneider Beratung — Kontaktformular Mailer
 * Hostpoint Webhosting · PHP mail()
 *
 * WICHTIG: Vor Live-Schaltung anpassen:
 *   - $empfaenger : Ziel-E-Mail (aktuell HIN-Adresse)
 *   - $absender   : Muss eine Adresse @schneider-beratung.ch sein,
 *                   sonst markiert Hostpoint die Mail als Spam.
 */

// =========================================================
// KONFIGURATION
// =========================================================
$empfaenger = 'Rebekka.Schneider@fsp-hin.ch';
$absender   = 'noreply@schneider-beratung.ch';   // <-- bei Hostpoint einrichten!
$absender_name = 'Webformular Schneider Beratung';
$danke_url  = 'danke.html';
$fehler_url = 'kontakt.html?error=1';

// =========================================================
// ANFRAGE PRÜFEN
// =========================================================

// Nur POST erlaubt
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Method not allowed.');
}

// Honeypot: echtes Feld ist hidden, Bots füllen es trotzdem aus
if (!empty($_POST['website'])) {
    // Stillschweigend "erfolgreich" tun, kein Indiz für Bot geben
    header('Location: ' . $danke_url);
    exit;
}

// Mindest-Verweildauer (Bots schicken oft sofort)
$ts = isset($_POST['ts']) ? (int) $_POST['ts'] : 0;
if ($ts > 0 && (time() - $ts) < 3) {
    header('Location: ' . $fehler_url);
    exit;
}

// =========================================================
// EINGABEN HOLEN & VALIDIEREN
// =========================================================
$vorname   = trim($_POST['vorname']   ?? '');
$nachname  = trim($_POST['nachname']  ?? '');
$email     = trim($_POST['email']     ?? '');
$telefon   = trim($_POST['telefon']   ?? '');
$nachricht = trim($_POST['nachricht'] ?? '');
$dsg_ok    = isset($_POST['dsg']);

$fehler = [];

if ($vorname === '' || mb_strlen($vorname) > 80) {
    $fehler[] = 'vorname';
}
if ($nachname === '' || mb_strlen($nachname) > 80) {
    $fehler[] = 'nachname';
}
if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 120) {
    $fehler[] = 'email';
}
if ($telefon !== '' && !preg_match('/^[\d\s\+\-\(\)\/]{4,30}$/', $telefon)) {
    $fehler[] = 'telefon';
}
if (mb_strlen($nachricht) > 5000) {
    $fehler[] = 'nachricht';
}
if (!$dsg_ok) {
    $fehler[] = 'dsg';
}

// Header-Injection verhindern
foreach ([$vorname, $nachname, $email, $telefon] as $wert) {
    if (preg_match('/[\r\n]/', $wert)) {
        $fehler[] = 'security';
    }
}

if (!empty($fehler)) {
    header('Location: ' . $fehler_url);
    exit;
}

// =========================================================
// MAIL ZUSAMMENBAUEN & VERSENDEN
// =========================================================

$betreff = 'Anfrage über Website von ' . $vorname . ' ' . $nachname;

$body  = "Neue Anfrage über das Kontaktformular schneider-beratung.ch\n";
$body .= str_repeat('=', 60) . "\n\n";
$body .= "Name:       $vorname $nachname\n";
$body .= "E-Mail:     $email\n";
$body .= "Telefon:    " . ($telefon !== '' ? $telefon : '—') . "\n";
$body .= "DSG:        " . ($dsg_ok ? 'akzeptiert' : 'NICHT akzeptiert') . "\n";
$body .= "Zeit:       " . date('d.m.Y H:i') . " (Serverzeit)\n";
$body .= "IP:         " . ($_SERVER['REMOTE_ADDR'] ?? 'unbekannt') . "\n\n";
$body .= "Nachricht:\n";
$body .= str_repeat('-', 60) . "\n";
$body .= ($nachricht !== '' ? $nachricht : '— keine Nachricht —') . "\n";
$body .= str_repeat('-', 60) . "\n";

// Header
$headers   = [];
$headers[] = 'From: ' . $absender_name . ' <' . $absender . '>';
$headers[] = 'Reply-To: ' . $vorname . ' ' . $nachname . ' <' . $email . '>';
$headers[] = 'X-Mailer: PHP/' . phpversion();
$headers[] = 'Content-Type: text/plain; charset=UTF-8';
$headers[] = 'MIME-Version: 1.0';

// UTF-8 Betreff korrekt kodieren
$betreff_enc = '=?UTF-8?B?' . base64_encode($betreff) . '?=';

$ok = @mail(
    $empfaenger,
    $betreff_enc,
    $body,
    implode("\r\n", $headers),
    '-f' . $absender   // Envelope-Sender für SPF
);

if ($ok) {
    header('Location: ' . $danke_url);
    exit;
} else {
    error_log('Schneider-Beratung Kontaktformular: mail() failed');
    header('Location: ' . $fehler_url);
    exit;
}
