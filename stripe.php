<?php
// Clé Auto 60 : ouvre une page de paiement Stripe. La clé secrète est hors du site, dans ../stripe-cle.php (ne jamais la mettre dans ce dépôt public).
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
header('X-Robots-Tag: noindex');
mb_internal_encoding('UTF-8');
function fin(int $c, array $r) { http_response_code($c); echo json_encode($r, JSON_UNESCAPED_UNICODE); exit; }
$f = dirname(__DIR__) . '/stripe-cle.php';
$cle = is_file($f) ? include $f : '';
$cle = is_string($cle) ? trim($cle) : '';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') fin(200, ['on' => $cle !== '']);
if ($cle === '') fin(503, ['ok' => false]);
$o = parse_url($_SERVER['HTTP_ORIGIN'] ?? '', PHP_URL_HOST);
if (!$o || $o !== parse_url('http://' . ($_SERVER['HTTP_HOST'] ?? ''), PHP_URL_HOST)) fin(403, ['ok' => false]);
$d = json_decode(file_get_contents('php://input', false, null, 0, 20000), true);
$n = is_array($d) && is_string($d['n'] ?? null) ? $d['n'] : '';
if (!preg_match('/^[A-Z0-9-]{3,20}$/', $n)) fin(422, ['ok' => false]);
$c = sys_get_temp_dir() . '/ca60s-' . hash('sha256', date('YmdH') . ($_SERVER['REMOTE_ADDR'] ?? ''));
$k = (int) @file_get_contents($c);
if ($k >= 20) fin(429, ['ok' => false]);
@file_put_contents($c, (string) ($k + 1), LOCK_EX);

$L = [];
$ajout = function (string $nom, int $cent, int $q) use (&$L) { $L[] = ['quantity' => $q, 'price_data' => ['currency' => 'eur', 'unit_amount' => $cent, 'product_data' => ['name' => $nom]]]; };
if (isset($d['libre'])) { // lien envoyé par la boutique, montant convenu avec le client
  $m = (int) round((float) $d['libre'] * 100);
  if ($m < 100 || $m > 999900) fin(422, ['ok' => false]);
  $ajout("Commande $n, Clé Auto 60", $m, 1);
} else { // panier : les prix sont relus dans tarifs.js, jamais pris du navigateur
  $s = (string) @file_get_contents(__DIR__ . '/tarifs.js');
  $p = strpos($s, 'const TARIFS=');
  $T = $p === false ? null : json_decode(rtrim(substr($s, $p + 13), "; \n\r"), true);
  $A = $d['articles'] ?? null;
  if (!is_array($T) || !is_array($A) || !$A || count($A) > 30) fin(422, ['ok' => false]);
  foreach ($A as $a) {
    [$nom, $q, $ma, $cl] = [$a['nom'] ?? '', $a['q'] ?? 0, $a['m'] ?? '', $a['k'] ?? ''];
    if (!is_string($nom) || !is_string($ma) || !is_string($cl) || !is_int($q) || $q < 1 || $q > 50 || empty($T[$ma][$cl])) fin(422, ['ok' => false]);
    $ajout(mb_substr(trim(preg_replace('/\s+/u', ' ', $nom)) ?: 'Article', 0, 150), (int) round(abs($T[$ma][$cl]) * 100), $q);
  }
  $ajout('Livraison en France', 590, 1);
}
$total = array_sum(array_map(fn($x) => $x['quantity'] * $x['price_data']['unit_amount'], $L));
$liv = []; // coordonnées de livraison, relues par paye.php pour le mail à la boutique
foreach (['nom', 'tel', 'adresse', 'voiture'] as $q) {
  $v = $d['liv'][$q] ?? '';
  $v = is_string($v) ? mb_substr(trim(preg_replace('/[\x00-\x1F\x7F]+/u', ' ', $v) ?? ''), 0, 200) : '';
  if ($v !== '') $liv[$q] = $v;
}
$b = ['mode' => 'payment', 'allowed_payment_method_types' => ['card'], 'locale' => 'fr', 'client_reference_id' => $n, 'line_items' => $L,
  'metadata' => ['commande' => $n] + $liv, 'payment_intent_data' => ['description' => "Commande $n, cleauto60.fr", 'metadata' => ['commande' => $n]],
  'success_url' => "https://cleauto60.fr/payer.html?ok=1&c=$n&s={CHECKOUT_SESSION_ID}",
  'cancel_url' => "https://cleauto60.fr/payer.html?c=$n&p=" . number_format($total / 100, 2, '.', '')];
$mail = $d['mail'] ?? '';
if (is_string($mail) && filter_var($mail, FILTER_VALIDATE_EMAIL)) $b['customer_email'] = $mail;
$envoi = function (array $b) use ($cle) {
  $h = curl_init(getenv('STRIPE_TEST_URL') ?: 'https://api.stripe.com/v1/checkout/sessions');
  curl_setopt_array($h, [CURLOPT_POST => true, CURLOPT_POSTFIELDS => http_build_query($b), CURLOPT_USERPWD => $cle . ':', CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 15]);
  return json_decode((string) curl_exec($h), true);
};
$r = $envoi($b);
if (($r['error']['type'] ?? '') === 'invalid_request_error') { unset($b['allowed_payment_method_types']); $r = $envoi($b); } // réglage « carte seule » refusé : on garde les moyens du compte
$u = is_array($r) ? ($r['url'] ?? '') : '';
if (!is_string($u) || !str_starts_with($u, 'https://')) { error_log('Stripe : ' . mb_substr((string) ($r['error']['code'] ?? $r['error']['type'] ?? 'pas de réponse'), 0, 80)); fin(502, ['ok' => false]); }
fin(200, ['ok' => true, 'url' => $u, 'total' => $total / 100]);
