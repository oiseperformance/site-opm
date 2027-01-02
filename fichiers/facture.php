<?php // Connecteur « Plaque OPM » : donne le véhicule d'une plaque à l'outil de facturation de l'atelier. Un seul outil, en lecture seule.
ini_set('display_errors','0');require getenv('FS_PRIVE')?getenv('FS_PRIVE').'/lib.php':dirname(__DIR__).'/fichiers-prive/lib.php';
header('Cache-Control: no-store');header('X-Content-Type-Options: nosniff');header('Referrer-Policy: no-referrer');
function rep($x,$n=200){http_response_code($n);header('Content-Type: application/json');echo json_encode($x,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);exit;}
$ip='fac'.($_SERVER['REMOTE_ADDR']??'');$j=plq_jeton();$k=$_GET['k']??'';
if($j===''||!is_string($k)||!hash_equals($j,$k)){if(frein($ip,30,3600))rep(['erreur'=>'non'],429);essai($ip);rep(['erreur'=>'Lien inconnu'],404);}
if($_SERVER['REQUEST_METHOD']!=='POST'){header('Allow: POST');rep(['erreur'=>'POST seulement'],405);}
$r=json_decode((string)file_get_contents('php://input',false,null,0,20000),true);$id=$r['id']??null;$m=is_array($r)?($r['method']??''):'';
if(!is_array($r)||!is_string($m)||$m==='')rep(['jsonrpc'=>'2.0','id'=>null,'error'=>['code'=>-32600,'message'=>'Demande invalide']],400);
if($id===null){http_response_code(202);exit;}
$ok=fn($x)=>rep(['jsonrpc'=>'2.0','id'=>$id,'result'=>$x]);
if($m==='initialize'){$v=$r['params']['protocolVersion']??'';$ok(['protocolVersion'=>in_array($v,['2024-11-05','2025-03-26','2025-06-18','2025-11-25'],true)?$v:'2025-06-18','capabilities'=>['tools'=>new stdClass],'serverInfo'=>['name'=>'Plaque OPM','version'=>'1.0.0']]);}
if($m==='ping')$ok(new stdClass);
if($m==='tools/list')$ok(['tools'=>[['name'=>'chercher_plaque','title'=>'Chercher un véhicule par sa plaque','description'=>'Donne la marque, le modèle, le moteur et la puissance d’un véhicule à partir de sa plaque. Aucune donnée sur le propriétaire. Chaque nouvelle plaque compte dans le quota du mois.','inputSchema'=>['type'=>'object','properties'=>['plaque'=>['type'=>'string','description'=>'Plaque, par exemple AB-123-CD'],'pays'=>['type'=>'string','enum'=>array_keys(PLQ_PAYS),'description'=>'Pays, FR par défaut']],'required'=>['plaque']],'annotations'=>['readOnlyHint'=>true,'openWorldHint'=>true]]]]);
if($m!=='tools/call')rep(['jsonrpc'=>'2.0','id'=>$id,'error'=>['code'=>-32601,'message'=>'Méthode inconnue']]);
if(($r['params']['name']??'')!=='chercher_plaque')rep(['jsonrpc'=>'2.0','id'=>$id,'error'=>['code'=>-32602,'message'=>'Outil inconnu']]);
$a=$r['params']['arguments']??[];$p=is_scalar($a['plaque']??null)?plq_net($a['plaque']):'';$y=$a['pays']??'FR';$y=is_string($y)&&isset(PLQ_PAYS[$y])?$y:'FR';
$dit=fn($x)=>$ok(['content'=>[['type'=>'text','text'=>json_encode($x,JSON_UNESCAPED_UNICODE)]],'structuredContent'=>$x,'isError'=>false]);
if(strlen($p)<4)$dit(['erreur'=>'Tape la plaque complète.']);if(plq_cle()==='')$dit(['erreur'=>'La clé du service des plaques n’est pas encore dans les Réglages du file service.']);
if(!plq_cache($p,$y)){if(frein('facture',60,86400))$dit(['erreur'=>'Trop de recherches aujourd’hui.']);essai('facture');}
[$c,$f]=plq_cherche($p,$y);if($c!=='ok')$dit(['erreur'=>['inconnu'=>'Plaque non trouvée. Vérifie-la.','quota'=>'Les recherches gratuites du mois sont toutes utilisées.','cle'=>'Le service des plaques refuse la clé.'][$c]??'Le service des plaques ne répond pas. Réessaie.']);
unset($f['vin'],$f['cnit'],$f['logo'],$f['v']);$dit(['vehicule'=>plq_nom($f)]+$f);
