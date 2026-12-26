<?php
// Clé Auto 60 : plaque -> marque, modèle, année. La plaque n'est ni gardée ni écrite dans un journal par ce fichier.
// Activation : créer, un dossier au-dessus du site, plaque-cle.php contenant <?php return 'identifiant immatriculationapi.com';
// Ne jamais mettre l'identifiant dans ce dépôt : il est public.
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
header('X-Robots-Tag: noindex');
function fin(int $c, array $r) { http_response_code($c); echo json_encode($r, JSON_UNESCAPED_UNICODE); exit; }
$f = dirname(__DIR__) . '/plaque-cle.php';
$id = is_file($f) ? include $f : '';
$id = is_string($id) ? trim($id) : '';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') fin(200, ['on' => $id !== '']);
if ($id === '') fin(503, ['ok' => false]);
$o = parse_url($_SERVER['HTTP_ORIGIN'] ?? '', PHP_URL_HOST);
if (!$o || $o !== parse_url('http://' . ($_SERVER['HTTP_HOST'] ?? ''), PHP_URL_HOST)) fin(403, ['ok' => false]);
$d = json_decode(file_get_contents('php://input', false, null, 0, 500), true);
$p = is_array($d) && is_string($d['plaque'] ?? null) ? preg_replace('/[^A-Z0-9]/', '', strtoupper($d['plaque'])) : '';
if (!preg_match('/^([A-Z]{2}\d{3}[A-Z]{2}|\d{1,4}[A-Z]{1,3}(\d{2}|2[AB]|97\d))$/', $p)) fin(422, ['ok' => false, 'format' => true]);
// Chaque recherche est payante : au plus 5 par heure et par visiteur, 60 par jour en tout
foreach ([[hash('sha256', date('YmdH') . ($_SERVER['REMOTE_ADDR'] ?? '')), 5], ['tout' . date('Ymd'), 60]] as [$k, $max]) {
  $c = sys_get_temp_dir() . '/ca60p-' . $k;
  $n = (int) @file_get_contents($c);
  if ($n >= $max) fin(429, ['ok' => false]);
  @file_put_contents($c, (string) ($n + 1), LOCK_EX);
}
$x = @file_get_contents('https://www.regcheck.org.uk/api/reg.asmx/CheckFrance?' . http_build_query(['RegistrationNumber' => $p, 'username' => $id]), false, stream_context_create(['http' => ['timeout' => 12]]));
$v = $x && preg_match('~<vehicleJson>(.*?)</vehicleJson>~s', $x, $m) ? json_decode(html_entity_decode($m[1], ENT_QUOTES | ENT_XML1, 'UTF-8'), true) : null;
$t = fn($k) => is_string($v[$k]['CurrentTextValue'] ?? null) ? mb_substr(trim($v[$k]['CurrentTextValue']), 0, 60) : '';
if (!is_array($v) || $t('CarMake') === '') fin(404, ['ok' => false]);
preg_match('/(19|20)\d\d/', ($v['RegistrationDate'] ?? '') ?: ($v['RegistrationYear'] ?? ''), $a);
fin(200, ['ok' => true, 'marque' => $t('CarMake'), 'modele' => $t('CarModel'), 'annee' => (int) ($a[0] ?? 0)]);
