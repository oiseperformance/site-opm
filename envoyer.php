<?php
// Formulaire du site : envoie la demande par mail. Rien n'est enregistre sur le site.
mb_internal_encoding('UTF-8');
$dest = array_map('base64_decode', ['b2lzZXBlcmZvcm1hbmNlQGdtYWlsLmNvbQ==', 'Z2FtaWxjaGFya2lAZ21haWwuY29t']);
$from = 'site@oiseperformancemotorsport.fr';

function page($titre, $texte) {
    http_response_code(400);
    header('Content-Type: text/html; charset=utf-8');
    echo '<!DOCTYPE html><html lang="fr"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex"><title>Message</title><style>body{margin:0;background:#0b0c0f;color:#f5f6f8;font:18px/1.6 Arial,sans-serif;display:grid;place-items:center;min-height:100vh;padding:20px;box-sizing:border-box;text-align:center}a{display:inline-block;margin:8px;padding:14px 22px;border-radius:8px;background:#d9101c;color:#fff;font-weight:700;text-decoration:none}</style><div><h1>' . $titre . '</h1><p>' . $texte . '</p><a href="javascript:history.back()">Revenir au message</a><a href="tel:+33622132561">Appeler le 06 22 13 25 61</a></div></html>';
    exit;
}
function ligne($k, $max) {
    $v = isset($_POST[$k]) && is_string($_POST[$k]) ? $_POST[$k] : '';
    if (!mb_check_encoding($v, 'UTF-8')) $v = '';
    return mb_substr(trim(preg_replace('/[\x00-\x1F\x7F]+/u', ' ', $v)), 0, $max);
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header('Location: contact.html#ecrire', true, 303); exit; }
if (!$_POST) page('Vos photos sont trop lourdes', 'Enlevez une photo ou deux, puis renvoyez le message.');
// piege a robots : champ invisible
if (ligne('site_web', 200) !== '') { header('Location: merci.html', true, 303); exit; }

$nom = ligne('nom', 80); $tel = ligne('tel', 30); $mail = ligne('email', 120);
$voiture = ligne('voiture', 120); $besoin = ligne('besoin', 60);
$piece = ligne('piece', 60); $ref = ligne('reference', 80); $adresse = ligne('adresse', 240);
$fiche = preg_match('/^OPM-\d{6}-[A-Z0-9]{1,3}$/', ligne('fiche', 20)) ? ligne('fiche', 20) : '';
$msg = isset($_POST['message']) && is_string($_POST['message']) && mb_check_encoding($_POST['message'], 'UTF-8') ? $_POST['message'] : '';
$msg = mb_substr(trim(preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]+/u', '', str_replace("\r\n", "\n", $msg))), 0, 4000);
if ($nom === '' || $msg === '') page('Il manque quelque chose', 'Indiquez votre nom et votre message.');
if ($mail !== '' && !filter_var($mail, FILTER_VALIDATE_EMAIL)) page('Adresse mail à vérifier', 'L’adresse mail semble mal écrite.');
if ($mail === '' && strlen(preg_replace('/\D/', '', $tel)) < 9) page('Comment vous répondre ?', 'Laissez un numéro de téléphone ou une adresse mail.');

$corps = "Nouvelle demande depuis le site internet\n\nNom : $nom\nTéléphone : " . ($tel ?: '-') . "\nMail : " . ($mail ?: '-') . "\nVéhicule : " . ($voiture ?: '-') . "\nDemande : " . ($besoin ?: '-') . "\n\nMessage :\n$msg\n";
if ($piece !== '') $corps = "PIÈCE PAR COLIS" . ($fiche ? " - fiche $fiche" : '') . "\nPièce : $piece\nRéférence : " . ($ref ?: '-') . "\nAdresse de retour : " . ($adresse ?: '-') . "\n\n" . $corps;
$pieces = []; $total = 0;
if (isset($_FILES['photos']['name']) && is_array($_FILES['photos']['name'])) {
    $types = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'image/heic' => 'heic', 'image/heif' => 'heif'];
    foreach ($_FILES['photos']['tmp_name'] as $i => $tmp) {
        $err = $_FILES['photos']['error'][$i];
        if ($err === UPLOAD_ERR_NO_FILE) continue;
        if ($err !== UPLOAD_ERR_OK || !is_uploaded_file($tmp)) page('Photo trop lourde', 'Une photo n’est pas passée. Enlevez-la ou choisissez-en une plus petite.');
        if (count($pieces) >= 4) break;
        $t = (new finfo(FILEINFO_MIME_TYPE))->file($tmp);
        if (!isset($types[$t])) page('Fichier non accepté', 'Seules les photos sont acceptées.');
        $total += filesize($tmp);
        if ($total > 7 * 1024 * 1024) page('Vos photos sont trop lourdes', 'Enlevez une photo ou deux, puis renvoyez le message.');
        $pieces[] = [$t, 'photo-' . (count($pieces) + 1) . '.' . $types[$t], file_get_contents($tmp)];
    }
}
$b = 'opm' . bin2hex(random_bytes(12));
$corps_mime = "--$b\r\nContent-Type: text/plain; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n" . chunk_split(base64_encode($corps));
foreach ($pieces as [$t, $n, $d]) $corps_mime .= "--$b\r\nContent-Type: $t; name=\"$n\"\r\nContent-Disposition: attachment; filename=\"$n\"\r\nContent-Transfer-Encoding: base64\r\n\r\n" . chunk_split(base64_encode($d));
$corps_mime .= "--$b--\r\n";
$sujet = '=?UTF-8?B?' . base64_encode(mb_substr('Site OPM : ' . ($besoin ?: 'demande') . ' - ' . $nom, 0, 40)) . '?=';
$tetes = ['From' => "OPM site internet <$from>", 'Reply-To' => $mail ?: $from, 'MIME-Version' => '1.0', 'Content-Type' => "multipart/mixed; boundary=\"$b\""];
$ok = false;
foreach ($dest as $d) $ok = mail($d, $sujet, $corps_mime, $tetes, '-f' . $from) || $ok;
if (!$ok) page('Le message n’est pas parti', 'Un problème technique est survenu. Le plus simple est de nous appeler.');
header('Location: ' . ($piece !== '' ? 'fiche-colis.html?ok=1' : 'merci.html'), true, 303);
