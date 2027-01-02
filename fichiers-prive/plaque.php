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
// Les fournisseurs possibles. Tous passent par le serveur : la clé n'arrive jamais dans le navigateur.
const PLQ_FOURN=['rapid'=>['api-plaque.fr, par RapidAPI','RapidAPI'],'rapid2'=>['api-plaque-immatriculation.com, par RapidAPI','RapidAPI'],'direct'=>['apiplaqueimmatriculation.com, en direct','du service'],'autre'=>['Un autre fournisseur','du service']];
const PLQ_HOTE2='api-de-plaque-d-immatriculation-france.p.rapidapi.com';
foreach(['annee'=>'INTEGER DEFAULT 0','vin'=>'TEXT DEFAULT ""','carbu'=>'TEXT DEFAULT ""','ch'=>'INTEGER DEFAULT 0']as$kc=>$ty)if(!in_array($kc,array_column($db->query('PRAGMA table_info(d)')->fetchAll(),'name'),true))$db->exec('ALTER TABLE d ADD COLUMN '.$kc.' '.$ty);
function plq_conf(){global $C;$f=$C['donnees'].'/plaque.json';$x=is_file($f)?json_decode((string)file_get_contents($f),true):null;return['f'=>isset(PLQ_FOURN[$x['f']??''])?$x['f']:'rapid','url'=>(string)($x['url']??''),'tete'=>(string)($x['tete']??'')];}
function plq_url_ok($u){$h=parse_url($u,PHP_URL_HOST);return str_starts_with($u,'https://')&&is_string($h)&&str_contains($h,'.')&&!filter_var($h,FILTER_VALIDATE_IP)&&!str_ends_with($h,'.local')&&str_contains($u,'{plaque}');}
// Renvoie [code, données brutes]. Codes : ok, inconnu, cle, quota, panne
function plq_appel($plaque,$pays,$cle,$cf=null){$cf??=plq_conf();$b=getenv('FS_PLAQUE_URL');$t=['Accept: application/json'];$post=false;
 if($cf['f']==='rapid2'){$u=($b?:'https://'.PLQ_HOTE2).'/?'.http_build_query(['plaque'=>$plaque]);array_push($t,'x-rapidapi-key: '.$cle,'x-rapidapi-host: '.PLQ_HOTE2);}
 elseif($cf['f']==='direct'){$u=($b?:'https://api.apiplaqueimmatriculation.com').'/plaque?'.http_build_query(['immatriculation'=>$plaque,'token'=>$cle,'pays'=>$pays]);$post=true;}
 elseif($cf['f']==='autre'){$u=strtr($cf['url'],['{plaque}'=>rawurlencode($plaque),'{pays}'=>rawurlencode($pays),'{cle}'=>rawurlencode($cle)]);if($cf['tete']!=='')$t[]=$cf['tete'].': '.($cf['tete']==='Authorization'?'Bearer ':'').$cle;if($b)$u=$b.'/autre?p='.$plaque;}
 else{$u=($b?:'https://'.PLQ_HOTE).'/get-vehicule-info?'.http_build_query(['immatriculation'=>$plaque,'pays'=>$pays]);array_push($t,'x-rapidapi-key: '.$cle,'x-rapidapi-host: '.PLQ_HOTE);}
 $c=curl_init($u);curl_setopt_array($c,[CURLOPT_RETURNTRANSFER=>1,CURLOPT_CONNECTTIMEOUT=>6,CURLOPT_TIMEOUT=>20,CURLOPT_FOLLOWLOCATION=>false,CURLOPT_HTTPHEADER=>$t]+($post?[CURLOPT_POST=>1,CURLOPT_POSTFIELDS=>'']:[]));
 $r=json_decode((string)curl_exec($c),true);$n=curl_getinfo($c,CURLINFO_HTTP_CODE);if($n===401||$n===403)return['cle',null];if($n===429||$n===402)return['quota',null];
 $d=is_array($r['data']??null)?$r['data']:(is_array($r)&&($cf['f']==='rapid2'||$cf['f']==='autre')?$r:[]);$d=array_change_key_case($d);
 if($n===404||$n===400||($n===200&&(plq_txt($d['erreur']??'')!==''||plq_txt($d['marque']??'')==='')))return['inconnu',null];
 if($n!==200){error_log('OPM plaque : réponse '.$n);return['panne',null];}return['ok',$d];}
// La fiche technique du véhicule. Rien sur le propriétaire.
function plq_fiche($d){$d=array_change_key_case($d);$v=function(...$k)use($d){foreach($k as$x){$t=plq_txt($d[$x]??'');if($t!==''&&!in_array(mb_strtolower($t),['null','n/a','-','inconnu'],true))return$t;}return'';};
 $nb=fn(...$k)=>preg_match('/\d+(?:[.,]\d+)?/',$v(...$k),$m)?(int)round((float)str_replace(',','.',$m[0])):0;$en=$v('energiengc','energie_libelle','carburant','energie');$e=mb_strtoupper($en.' '.$v('type_moteur'));
 $ch=$nb('puisfiscreelch','puissance_chevaux','puissance_din','puissance_ch');$kw=$nb('puisfiscreelkw','puissance_kw');if(!$ch&&$kw)$ch=(int)round($kw*1.35962);if(!$ch)$ch=$nb('puisfiscreel');if(!$kw&&$ch)$kw=(int)round($ch/1.35962);
 $jr='';foreach(['date1ercir_us','date1ercir_fr','date_mise_en_circulation','date_mise_circulation','date_1er_cir_fr','date_1er_cir_us']as$k){$t=$v($k);if(preg_match('/^(\d{4})-(\d\d)-(\d\d)/',$t,$m)&&checkdate((int)$m[2],(int)$m[3],(int)$m[1])){$jr=$m[3].'/'.$m[2].'/'.$m[1];break;}if(preg_match('#^(\d\d)[-/.](\d\d)[-/.](\d{4})#',$t,$m)&&checkdate((int)$m[2],(int)$m[1],(int)$m[3])){$jr=$m[1].'/'.$m[2].'/'.$m[3];break;}}
 $cc=$nb('ccm','cylindree','cylindree_cm3');if($cc<300)$cc=$nb('nbr_cylindre_energie');if($cc<300)$cc=0;$vin=strtoupper((string)preg_replace('/[^A-Za-z0-9]/','',$v('vin','numero_vin')));
 return['v'=>2,'marque'=>$v('marque'),'modele'=>$v('modele'),'version'=>$v('version','sra_commercial','finition'),'ch'=>$ch,'kw'=>$kw,'cv'=>$nb('puisfisc','puissance_fiscale'),'ccm'=>$cc,
  'carbu'=>preg_match('/DIESEL|GAZOLE|GASOIL|\bGO\b/',$e)?'d':(preg_match('/ESS|PETROL|GASOLINE|BENZIN|ETHANOL|\bES\b|GPL/',$e)?'e':''),'energie'=>mb_convert_case(mb_strtolower(mb_substr($en,0,30)),MB_CASE_TITLE),
  'annee'=>$jr!==''?(int)substr($jr,-4):0,'date'=>$jr!==''?substr($jr,3):'','jour'=>$jr,'moteur'=>mb_substr(str_replace('_',' ',$v('code_moteur')),0,60),'cnit'=>mb_substr(mb_strtoupper($v('cnit','type_mine')),0,20),'vin'=>plq_vin($vin),
  'boite'=>['M'=>'Manuelle','B'=>'Manuelle','A'=>'Automatique','V'=>'Automatique','S'=>'Automatique','X'=>'Robotisée'][mb_strtoupper(mb_substr($v('boite_vitesse'),0,3))]??'','genre'=>mb_substr($v('genrevcgngc','genre'),0,20),'logo'=>plq_logo($v('marque'),$v('logo_marque','url_image'))];}
function plq_vin($v){$v=strtoupper((string)preg_replace('/[\s\-]/','',(string)$v));return preg_match('/^[A-HJ-NPR-Z0-9]{17}$/',$v)?$v:'';}
// Logo donné par le fournisseur : copié une fois sur le serveur, jamais appelé par le navigateur
function plq_logo($ma,$u){global $C;$k=slug($ma);if($k===''||strlen($k)>40)return'';$r=$C['donnees'].'/logos';$f=$r.'/'.$k;if(is_file($f))return$k;if(!preg_match('#^https://(?:[a-z0-9\-]+\.)*(?:apiplaqueimmatriculation\.com|api-plaque-immatriculation\.com|api-plaque\.fr)/#i',$u))return'';
 $c=curl_init($u);curl_setopt_array($c,[CURLOPT_RETURNTRANSFER=>1,CURLOPT_TIMEOUT=>4,CURLOPT_FOLLOWLOCATION=>false,CURLOPT_MAXFILESIZE=>400000]);$b=curl_exec($c);if(!is_string($b)||strlen($b)>400000||!($i=@getimagesizefromstring($b))||!in_array($i['mime'],['image/png','image/jpeg','image/webp'],true))return'';if(!is_dir($r))mkdir($r,0700);file_put_contents($f,$b,LOCK_EX);return$k;}
function plq_bloc($dep){global $moi;return'<div class="plq" id="plq">'.($dep?'':jeton()).'<div class="pll"><label class="fl" for="ref">Plaque d’immatriculation</label><select name="pays" id="pays" aria-label="Pays de la plaque">'.implode('',array_map(fn($k,$x)=>'<option value="'.$k.'">'.$x.'</option>',array_keys(PLQ_PAYS),PLQ_PAYS)).'</select></div><div class="plr"><span class="plp"><i>F</i><input id="ref" name="ref" maxlength="20" placeholder="AB-123-CD" autocomplete="off" autocapitalize="characters" spellcheck="false"></span>'.($moi?'<button type="button" class="btn" id="plgo">Trouver le véhicule</button>':'<a class="btn" href="?p=connexion">Se connecter pour chercher</a>').'</div><p class="er" id="pler" role="alert"></p><div class="plc" id="plca" aria-live="polite" hidden></div><input type="hidden" name="plq_ok" id="plok"></div><p class="plo">Ou choisissez à la main</p>';}
function plq_cache($p,$pays){$x=q('SELECT j FROM plq WHERE cle=? AND cree>?',[hash('sha256',$pays.$p),time()-31536000])->fetch();return $x?(json_decode($x['j'],true)?:null):null;}
// Déjà cherchée : on relit la fiche enregistrée, sans consommer de recherche. Les fiches d'avant, sans VIN ni CNIT, sont complétées une fois.
function plq_cherche($p,$pays){$f=plq_cache($p,$pays);if($f&&($f['v']??1)>=2)return['ok',$f];[$c,$d]=plq_appel($p,$pays,plq_cle());if($c!=='ok')return$f?['ok',$f+['jour'=>'','cv'=>0,'cnit'=>'','vin'=>'','logo'=>'']]:[$c,null];$f=plq_fiche($d);q('INSERT OR REPLACE INTO plq(cle,j,cree)VALUES(?,?,?)',[hash('sha256',$pays.$p),json_encode($f,JSON_UNESCAPED_UNICODE),time()]);return['ok',$f];}
function plq_ligne($f){return implode(', ',array_filter([trim($f['marque'].' '.$f['modele'].' '.$f['version']),$f['ch']?$f['ch'].' ch':'',$f['ccm']?$f['ccm'].' cm³':'',$f['energie'],$f['moteur']!==''?'moteur '.$f['moteur']:'',$f['date']]));}
// Véhicule le plus souvent vu avec ce logiciel. Ne sort que des noms du catalogue, jamais un texte écrit par un client.
function veh_connu($sw){if(!preg_match('/^(?:1037|10SW)\d{6}(?: \+ (?:1037|10SW)\d{6})*$/',$sw))return null;$n=[];foreach(['r','d']as$t)foreach(q('SELECT voiture,COUNT(*) k FROM '.$t.' WHERE sw=? GROUP BY voiture',[$sw])->fetchAll()as$x)$n[$x['voiture']]=($n[$x['voiture']]??0)+$x['k'];if(!$n)return null;
 $c=[];foreach(catalogue()as$a=>$l)foreach($l as$o=>$m)foreach($m as$x)$c[$a.' '.preg_replace('/ \(.*\)/','',$o).' '.$x[0]][]=[$a,$o,$x[0]];
 $b=null;$bk=0;$eg=false;foreach($n as$v=>$k)if(isset($c[$v])){if($k>$bk){$b=$c[$v][0];$bk=$k;$eg=false;}elseif($k===$bk)$eg=true;}return$eg?null:$b;}

// Lien secret du connecteur de facturation
function plq_jeton(){global $C;$f=$C['donnees'].'/jeton-facture';return is_file($f)?trim((string)file_get_contents($f)):'';}
function plq_nom($f){$t=fn($x)=>implode(' ',array_map(fn($m)=>preg_match('/^[A-ZÀ-Ý\-]{4,}$/u',$m)?mb_convert_case($m,MB_CASE_TITLE):$m,explode(' ',$x)));$n=trim($t($f['marque']).' '.$t($f['modele']).' '.$f['version']);return trim($n.($f['ch']&&!preg_match('/\b'.$f['ch'].' ?ch\b/i',$n)?' '.$f['ch'].' ch':''));}
