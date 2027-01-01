<?php // Recherche d'un véhicule par sa plaque (service api-plaque.fr, par RapidAPI). La clé est collée par l'atelier, hors du site.
const PLQ_HOTE='api-plaque-immatriculation-siv.p.rapidapi.com';
const PLQ_PAYS=['FR'=>'France','ES'=>'Espagne','UK'=>'Royaume-Uni','DE'=>'Allemagne','IT'=>'Italie','PT'=>'Portugal','NL'=>'Pays-Bas'];
$db->exec('CREATE TABLE IF NOT EXISTS plq(cle TEXT PRIMARY KEY,j TEXT,cree INTEGER);');
if(!in_array('fiche',array_column($db->query('PRAGMA table_info(d)')->fetchAll(),'name'),true))$db->exec('ALTER TABLE d ADD COLUMN fiche TEXT DEFAULT ""');
// 1er janvier 2027 : le patron accepte tous les comptes en attente
if(!is_file($ouv=$C['donnees'].'/attente-ouverte')){file_put_contents($ouv,(string)time(),LOCK_EX);foreach(q('SELECT id,mail FROM u WHERE etat="attente" AND admin=0')->fetchAll()as$x)if(q('UPDATE u SET etat="actif" WHERE id=? AND etat="attente"',[$x['id']])->rowCount())courrier($x['mail'],'Votre compte est ouvert','Votre compte est accepté. Vous pouvez envoyer vos fichiers.');}
function plq_cle(){global $C;$f=$C['donnees'].'/cle-plaque';return is_file($f)?trim((string)file_get_contents($f)):'';}
function plq_net($s){return mb_substr((string)preg_replace('/[^A-Z0-9]/','',mb_strtoupper((string)$s)),0,12);}
function plq_txt($v,$n=80){return is_scalar($v)?mb_substr(trim((string)preg_replace('/\s+/u',' ',strip_tags((string)$v))),0,$n):'';}
// Renvoie [code, données brutes]. Codes : ok, inconnu, cle, quota, panne
function plq_appel($plaque,$pays,$cle){$c=curl_init((getenv('FS_PLAQUE_URL')?:'https://'.PLQ_HOTE).'/get-vehicule-info?'.http_build_query(['immatriculation'=>$plaque,'pays'=>$pays]));
 curl_setopt_array($c,[CURLOPT_RETURNTRANSFER=>1,CURLOPT_CONNECTTIMEOUT=>6,CURLOPT_TIMEOUT=>20,CURLOPT_HTTPHEADER=>['x-rapidapi-key: '.$cle,'x-rapidapi-host: '.PLQ_HOTE]]);
 $r=json_decode((string)curl_exec($c),true);$n=curl_getinfo($c,CURLINFO_HTTP_CODE);if($n===401||$n===403)return['cle',null];if($n===429)return['quota',null];
 $d=is_array($r['data']??null)?$r['data']:[];if($n===404||$n===400||($n===200&&(plq_txt($d['erreur']??'')!==''||plq_txt($d['marque']??'')==='')))return['inconnu',null];
 if($n!==200){error_log('OPM plaque : réponse '.$n);return['panne',null];}return['ok',$d];}
// On ne garde que la fiche technique : ni numéro de châssis, ni rien sur le propriétaire.
function plq_fiche($d){$e=mb_strtoupper(plq_txt($d['energieNGC']??'').' '.plq_txt($d['type_moteur']??''));$nb=fn($k)=>preg_match('/\d+(?:[.,]\d+)?/',plq_txt($d[$k]??''),$m)?(int)round((float)str_replace(',','.',$m[0])):0;
 $ch=$nb('puisFiscReelCH');$kw=$nb('puisFiscReelKW');if(!$ch&&$kw)$ch=(int)round($kw*1.35962);if(!$ch)$ch=$nb('puisFiscReel');$dt=plq_txt($d['date1erCir_us']??'',10);
 return['marque'=>plq_txt($d['marque']),'modele'=>plq_txt($d['modele']??''),'version'=>plq_txt($d['version']??''),'ch'=>$ch,'kw'=>$kw,'ccm'=>$nb('ccm'),
  'carbu'=>preg_match('/DIESEL|GAZOLE|GASOIL|\bGO\b/',$e)?'d':(preg_match('/ESS|PETROL|GASOLINE|BENZIN|ETHANOL|\bES\b|GPL/',$e)?'e':''),'energie'=>mb_convert_case(mb_strtolower(plq_txt($d['energieNGC']??'',30)),MB_CASE_TITLE),
  'annee'=>preg_match('/^(\d{4})-/',$dt,$m)?(int)$m[1]:0,'date'=>preg_match('/^(\d{4})-(\d\d)/',$dt,$m)?$m[2].'/'.$m[1]:'','moteur'=>str_replace('_',' ',plq_txt($d['code_moteur']??'',60)),
  'boite'=>['M'=>'Manuelle','B'=>'Manuelle','A'=>'Automatique','V'=>'Automatique','S'=>'Automatique','X'=>'Robotisée'][mb_strtoupper(plq_txt($d['boite_vitesse']??'',3))]??'','genre'=>plq_txt($d['genreVCGNGC']??'',20)];}
function plq_cache($p,$pays){$x=q('SELECT j FROM plq WHERE cle=? AND cree>?',[hash('sha256',$pays.$p),time()-31536000])->fetch();return $x?json_decode($x['j'],true):null;}
function plq_cherche($p,$pays){if($f=plq_cache($p,$pays))return['ok',$f];[$c,$d]=plq_appel($p,$pays,plq_cle());if($c!=='ok')return[$c,null];$f=plq_fiche($d);q('INSERT OR REPLACE INTO plq(cle,j,cree)VALUES(?,?,?)',[hash('sha256',$pays.$p),json_encode($f,JSON_UNESCAPED_UNICODE),time()]);return['ok',$f];}
function plq_ligne($f){return implode(', ',array_filter([trim($f['marque'].' '.$f['modele'].' '.$f['version']),$f['ch']?$f['ch'].' ch':'',$f['ccm']?$f['ccm'].' cm³':'',$f['energie'],$f['moteur']!==''?'moteur '.$f['moteur']:'',$f['date']]));}
// Véhicule le plus souvent vu avec ce logiciel. Ne sort que des noms du catalogue, jamais un texte écrit par un client.
function veh_connu($sw){if(!preg_match('/^(?:1037|10SW)\d{6}(?: \+ (?:1037|10SW)\d{6})*$/',$sw))return null;$n=[];foreach(['r','d']as$t)foreach(q('SELECT voiture,COUNT(*) k FROM '.$t.' WHERE sw=? GROUP BY voiture',[$sw])->fetchAll()as$x)$n[$x['voiture']]=($n[$x['voiture']]??0)+$x['k'];if(!$n)return null;
 $c=[];foreach(json_decode((string)file_get_contents(__DIR__.'/gains.json'),true)?:[]as$a=>$l)foreach($l as$o=>$m)foreach($m as$x)$c[$a.' '.preg_replace('/ \(.*\)/','',$o).' '.$x[0]][]=[$a,$o,$x[0]];
 $b=null;$bk=0;$eg=false;foreach($n as$v=>$k)if(isset($c[$v])){if($k>$bk){$b=$c[$v][0];$bk=$k;$eg=false;}elseif($k===$bk)$eg=true;}return$eg?null:$b;}

// Lien secret du connecteur de facturation
function plq_jeton(){global $C;$f=$C['donnees'].'/jeton-facture';return is_file($f)?trim((string)file_get_contents($f)):'';}
function plq_nom($f){$t=fn($x)=>implode(' ',array_map(fn($m)=>preg_match('/^[A-ZÀ-Ý\-]{4,}$/u',$m)?mb_convert_case($m,MB_CASE_TITLE):$m,explode(' ',$x)));$n=trim($t($f['marque']).' '.$t($f['modele']).' '.$f['version']);return trim($n.($f['ch']&&!preg_match('/\b'.$f['ch'].' ?ch\b/i',$n)?' '.$f['ch'].' ch':''));}
