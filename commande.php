<?php
// Clé Auto 60 : reçoit une commande ou une rétractation et l'envoie par mail. Rien n'est gardé sur le serveur.
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
header('X-Robots-Tag: noindex');
mb_internal_encoding('UTF-8');
const DEST = 'oiseperformance@gmail.com';
const EXP = 'commande@cleauto60.fr';

function fin(int $c, array $r) { http_response_code($c); echo json_encode($r, JSON_UNESCAPED_UNICODE); exit; }
function ligne($v, int $n): string { return mb_substr(trim(preg_replace('/[\x00-\x1F\x7F]+/u', ' ', is_string($v) ? $v : '') ?? ''), 0, $n); }
function bloc($v, int $n): string { return mb_substr(trim(preg_replace('/[\x00-\x09\x0B-\x1F\x7F]+/u', '', is_string($v) ? $v : '') ?? ''), 0, $n); }
function poste(string $a, string $sujet, string $texte, string $rep): bool {
  $h = ['From' => mb_encode_mimeheader('Clé Auto 60', 'UTF-8', 'B') . ' <' . EXP . '>', 'Reply-To' => $rep,
    'MIME-Version' => '1.0', 'Content-Type' => 'text/plain; charset=UTF-8', 'Content-Transfer-Encoding' => 'base64'];
  return @mail($a, mb_encode_mimeheader($sujet, 'UTF-8', 'B'), chunk_split(base64_encode($texte)), $h);
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header('Location: /'); exit; }
$o = parse_url($_SERVER['HTTP_ORIGIN'] ?? '', PHP_URL_HOST);
if ($o && $o !== parse_url('http://' . ($_SERVER['HTTP_HOST'] ?? ''), PHP_URL_HOST)) fin(403, ['ok' => false]);
$brut = file_get_contents('php://input', false, null, 0, 20001);
$d = strlen($brut) > 20000 ? null : json_decode($brut, true);
if (!is_array($d)) fin(400, ['ok' => false]);
if (ligne($d['site'] ?? '', 50) !== '') fin(200, ['ok' => true, 'n' => 'CA-0']); // piège à robots

// au plus 6 envois par heure et par visiteur, 80 par heure en tout
$heure = date('YmdH');
foreach ([[hash('sha256', $heure . ($_SERVER['REMOTE_ADDR'] ?? '')), 6], ['tout' . $heure, 80]] as [$k, $max]) {
  $f = sys_get_temp_dir() . '/ca60-' . $k;
  $n = (int) @file_get_contents($f);
  if ($n >= $max) fin(429, ['ok' => false]);
  @file_put_contents($f, (string) ($n + 1), LOCK_EX);
}

$nom = ligne($d['nom'] ?? '', 80);
$mail = ligne($d['mail'] ?? '', 120);
if ($mail !== '' && !filter_var($mail, FILTER_VALIDATE_EMAIL)) fin(422, ['ok' => false, 'champ' => 'mel']);
date_default_timezone_set('Europe/Paris');
$quand = date('d/m/Y \à H:i');
$num = 'CA-' . date('ymd') . '-' . random_int(100, 999);
$pied = "\n\nClé Auto 60\n7 rue de Roye, 60280 Clairoix\n06 36 27 34 56\nhttps://cleauto60.fr\n";

if (($d['type'] ?? '') === 'retractation') {
  $art = ligne($d['article'] ?? '', 200);
  if ($nom === '' || $art === '' || $mail === '') fin(422, ['ok' => false]);
  $t = "Rétractation n° $num, reçue le $quand\n\nNom : $nom\nCommande : $art\nMail : $mail\n";
  if (!poste(DEST, "Rétractation $num, $nom", $t . "\nÀ faire : répondre au client et le rembourser sous 14 jours.", $mail)) fin(500, ['ok' => false]);
  $net = preg_replace('~(https?:|www\.)\S*~i', '', $t);
  poste($mail, "Accusé de réception de votre rétractation $num", "Bonjour,\n\nNous avons bien reçu votre rétractation :\n\n$net\nRenvoyez l'article dans les 14 jours au 7 rue de Roye, 60280 Clairoix. Gardez ce mail." . $pied, DEST);
  fin(200, ['ok' => true, 'n' => $num, 'quand' => $quand]);
}

$tel = ligne($d['tel'] ?? '', 30);
$total = min(9999, max(0, (float) (is_numeric($d['total'] ?? null) ? $d['total'] : 0)));
$txt = bloc($d['texte'] ?? '', 6000);
if ($mail === '') fin(422, ['ok' => false, 'champ' => 'mel']);
if ($nom === '' || $txt === '' || strlen(preg_replace('/\D/', '', $tel)) < 10) fin(422, ['ok' => false]);
$prix = number_format($total, 2, '.', '');
$payer = $total >= 1 ? "https://cleauto60.fr/payer.html?" . http_build_query(['c' => $num, 'p' => $prix]) : '';
$afaire = $payer
  ? "1. Le client peut payer tout seul sur le site. Regarder dans Stripe et dans PayPal s'il a payé " . number_format($total, 2, ',', ' ') . " €, numéro $num.\n2. Vérifier la clé avec le client, au $tel, avant d'envoyer le colis.\n"
  : "1. Vérifier la clé avec le client, au $tel, et lui donner le prix.\n2. Il paie sur place. Seulement s'il doit payer à distance : https://cleauto60.fr/payer.html?" . http_build_query(['lien' => 1, 'c' => $num, 't' => preg_replace('/\D/', '', $tel)]) . "\n";
$corps = "Commande n° $num, reçue le $quand sur cleauto60.fr\n\n$txt\n" . ($mail ? "Mail : $mail\n" : '') . "\nÀ faire :\n$afaire";
if (!poste(DEST, "Commande $num, $nom", $corps, $mail ?: DEST)) fin(500, ['ok' => false]);
$recap = trim(preg_replace(['~(https?:|www\.)\S*~i', '/^Bonjour, je souhaite :\s*/u'], '', $txt));
if ($mail) poste($mail, "Nous avons reçu votre demande $num", "Bonjour,\n\nVotre demande n° $num est bien arrivée le $quand.\n\nVotre demande :\n$recap\n\n" . ($payer ? "Si vous n'avez pas encore payé, vous pouvez le faire ici, par carte bancaire ou PayPal :\n$payer\n\nNous vérifions la clé avec vous, puis le colis part sous 24 heures." : "Nous vérifions la clé avec vous, puis nous vous confirmons le prix et le délai.") . "\n\nPour aller plus vite, envoyez une photo de votre clé, recto verso, au 06 36 27 34 56 (WhatsApp), avec ce numéro.\n\nConditions de vente : https://cleauto60.fr/cgv.html\nChanger d'avis sous 14 jours : https://cleauto60.fr/retractation.html" . $pied, DEST);
fin(200, ['ok' => true, 'n' => $num]);
