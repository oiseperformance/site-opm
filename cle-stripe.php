<?php
// Page privée, à usage unique : le gérant y colle lui-même sa clé Stripe. Le jeton n'est pas dans ce dépôt, seulement son empreinte.
const EMPREINTE = 'eb32cba675e1508f01a6f8ba237821c490e77a9a985d9de7ea13a60a1a27ed30';
header('Cache-Control: no-store');
header('X-Robots-Tag: noindex');
header('Referrer-Policy: no-referrer');
header("Content-Security-Policy: default-src 'none'; style-src 'unsafe-inline'; form-action 'self'; frame-ancestors 'none'");
$j = is_string($_REQUEST['j'] ?? null) ? $_REQUEST['j'] : '';
if (!hash_equals(EMPREINTE, hash('sha256', $j))) { http_response_code(404); exit('Page introuvable'); }
$f = dirname(__DIR__) . '/stripe-cle.php';
$m = ''; $fait = is_file($f);
if (!$fait && $_SERVER['REQUEST_METHOD'] === 'POST') {
  $c = trim(is_string($_POST['cle'] ?? null) ? $_POST['cle'] : '');
  if (str_starts_with($c, 'pk_')) $m = 'C’est la clé publique. Il faut la clé secrète, qui commence par sk_live_.';
  elseif (preg_match('/^(sk|rk)_test_/', $c)) $m = 'C’est la clé de test. Passez Stripe en mode production, puis copiez la clé qui commence par sk_live_.';
  elseif (!preg_match('/^(sk|rk)_live_[A-Za-z0-9]{20,250}$/', $c)) $m = 'Ce n’est pas la bonne clé. Elle commence par sk_live_ et elle est très longue.';
  else {
    $h = curl_init('https://api.stripe.com/v1/checkout/sessions?limit=1');
    curl_setopt_array($h, [CURLOPT_USERPWD => $c . ':', CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 15]);
    curl_exec($h);
    if (curl_getinfo($h, CURLINFO_RESPONSE_CODE) !== 200) $m = 'Stripe refuse cette clé. Copiez-la de nouveau en entier.';
    elseif (@file_put_contents($f, "<?php return '" . $c . "';\n", LOCK_EX)) { @chmod($f, 0600); $fait = true; }
    else $m = 'La clé n’a pas pu être enregistrée. Dites-le à Claude.';
  }
}
?><!DOCTYPE html><html lang="fr"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Brancher Stripe | Clé Auto 60</title><style>body{font:18px/1.5 Arial,sans-serif;color:#0f203f;margin:0;background:#eef2f7}main{max-width:560px;margin:40px auto;background:#fff;padding:28px;border-radius:8px}h1{font-size:28px;margin:0 0 12px}input{display:block;width:100%;box-sizing:border-box;padding:13px;font-size:18px;border:1px solid #98a5b9;border-radius:6px;margin:6px 0 16px}button{background:#ffb51c;color:#0f203f;border:0;border-radius:6px;padding:14px 24px;font:700 18px Arial}.e{color:#b00020;font-weight:700}</style></head><body><main>
<?php if ($fait) { ?><h1>C’est bon, Stripe est branché</h1><p>La clé est enregistrée. Fermez cette page et écrivez « c’est collé » à Claude.</p>
<?php } else { ?><h1>Brancher Stripe</h1><p>Collez ici votre clé secrète Stripe. Elle commence par <b>sk_live_</b>. Elle reste sur votre hébergement.</p><?php if ($m) echo '<p class="e" role="alert">', $m, '</p>'; ?>
<form method="post"><input type="hidden" name="j" value="<?= htmlspecialchars($j) ?>"><label>Clé secrète<input type="password" name="cle" autocomplete="off" required></label><button>Enregistrer</button></form><?php } ?></main></body></html>
