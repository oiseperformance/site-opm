<?php
// Clé Auto 60 : après un paiement par carte, vérifie auprès de Stripe puis prévient la boutique par mail, une seule fois par paiement.
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
header('X-Robots-Tag: noindex');
mb_internal_encoding('UTF-8');
date_default_timezone_set('Europe/Paris');
const DEST = 'oiseperformance@gmail.com';
function fin(int $c, array $r) { http_response_code($c); echo json_encode($r, JSON_UNESCAPED_UNICODE); exit; }
function net($v): string { return mb_substr(trim(preg_replace('/[\x00-\x1F\x7F]+/u', ' ', is_string($v) ? $v : '') ?? ''), 0, 200); }
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header('Location: /'); exit; }
$d = json_decode(file_get_contents('php://input', false, null, 0, 2000), true);
$s = is_array($d) && is_string($d['s'] ?? null) ? $d['s'] : '';
if (!preg_match('/^cs_[A-Za-z0-9_]{10,200}$/', $s)) fin(422, ['ok' => false]);
$racine = dirname(__DIR__);
$cle = is_file("$racine/stripe-cle.php") ? include "$racine/stripe-cle.php" : '';
if (!is_string($cle) || $cle === '') fin(503, ['ok' => false]);
$vu = "$racine/paye-vus";
if (!is_dir($vu)) @mkdir($vu, 0700);
$f = $vu . '/' . hash('sha256', $s);
if (is_file($f)) fin(200, ['ok' => true, 'deja' => true]);
$c = sys_get_temp_dir() . '/ca60p-' . hash('sha256', date('YmdH') . ($_SERVER['REMOTE_ADDR'] ?? ''));
$k = (int) @file_get_contents($c);
if ($k >= 20) fin(429, ['ok' => false]);
@file_put_contents($c, (string) ($k + 1), LOCK_EX);

$h = curl_init((getenv('STRIPE_TEST_URL') ?: 'https://api.stripe.com/v1/checkout/sessions/') . $s . '?expand[]=line_items');
curl_setopt_array($h, [CURLOPT_USERPWD => trim($cle) . ':', CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 15]);
$r = json_decode((string) curl_exec($h), true);
if (!is_array($r) || isset($r['error'])) fin(502, ['ok' => false]);
if (($r['payment_status'] ?? '') !== 'paid') fin(409, ['ok' => false]);
$x = @fopen($f, 'x'); // un seul mail, même si la page est rechargée
if (!$x) fin(is_file($f) ? 200 : 500, ['ok' => is_file($f)]);
fclose($x);

$eur = fn($n) => number_format(((int) $n) / 100, 2, ',', ' ') . ' €';
$num = net($r['client_reference_id'] ?? '');
$cl = $r['customer_details'] ?? [];
$nom = net($cl['name'] ?? ''); $mail = net($cl['email'] ?? '');
$art = '';
foreach ($r['line_items']['data'] ?? [] as $l) $art .= '- ' . (int) ($l['quantity'] ?? 1) . ' x ' . net($l['description'] ?? '') . ' : ' . $eur($l['amount_total'] ?? 0) . "\n";
$m = is_array($r['metadata'] ?? null) ? $r['metadata'] : [];
[$cnom, $tel, $adr, $voi] = array_map(fn($q) => net($m[$q] ?? ''), ['nom', 'tel', 'adresse', 'voiture']);
$envoyer = $adr !== '' ? "ENVOYER À :\n" . ($cnom ?: $nom) . "\n" . preg_replace('/, (?=\d{5} )/', "\n", $adr) . "\nTéléphone : $tel\n" . ($voi !== '' ? "Voiture : $voi\n" : '')
  : "L'adresse et le téléphone sont dans le mail « Commande $num ».\n";
$t = "Un client a payé par carte. Tu peux préparer son colis.\n\nIL A PAYÉ : " . $eur($r['amount_total'] ?? 0) . "\nCommande : $num\n\nIL A ACHETÉ :\n$art\n$envoyer" . ($mail !== '' ? "Mail : $mail\n" : '') . "\nAvant d'envoyer une clé, vérifie-la avec le client (photo de sa clé).\n\nL'argent est dans Stripe : https://dashboard.stripe.com/payments\n";
$premier = net($r['line_items']['data'][0]['description'] ?? 'Commande');
$sujet = 'PAYÉ ' . $eur($r['amount_total'] ?? 0) . " : $premier, $num";
$e = ['From' => mb_encode_mimeheader('Clé Auto 60', 'UTF-8', 'B') . ' <commande@cleauto60.fr>', 'Reply-To' => filter_var($mail, FILTER_VALIDATE_EMAIL) ? $mail : DEST,
  'MIME-Version' => '1.0', 'Content-Type' => 'text/plain; charset=UTF-8', 'Content-Transfer-Encoding' => 'base64'];
if (!@mail(DEST, mb_encode_mimeheader($sujet, 'UTF-8', 'B'), chunk_split(base64_encode($t)), $e)) { @unlink($f); fin(500, ['ok' => false]); }
// confirmation écrite au client ; si elle échoue, le paiement et le mail à la boutique restent bons
if (filter_var($mail, FILTER_VALIDATE_EMAIL)) {
  $tc = "Bonjour,\n\nNous avons bien reçu votre paiement de " . $eur($r['amount_total'] ?? 0) . " pour la commande $num.\n\nVotre commande :\n$art\n" . ($adr !== '' ? "Livraison : $adr\n\n" : '')
    . "Votre colis part sous 24 heures, dès que nous avons vérifié l'article avec vous. Pour aller plus vite, envoyez une photo de votre clé, recto verso, au 06 36 27 34 56 (WhatsApp), avec ce numéro. S'il ne va pas sur votre voiture, nous vous remboursons tout.\n\nRappel : par colis, une clé arrive avec une lame à tailler, et non programmée.\n\nConditions de vente : https://cleauto60.fr/cgv.html\nChanger d'avis sous 14 jours : https://cleauto60.fr/retractation.html\n\nClé Auto 60, service d'Oise Performance Motorsport\n7 rue de Roye, 60280 Clairoix\n06 36 27 34 56\n";
  $e['Reply-To'] = DEST;
  @mail($mail, mb_encode_mimeheader("Commande $num payée, merci", 'UTF-8', 'B'), chunk_split(base64_encode($tc)), $e);
}
fin(200, ['ok' => true]);
