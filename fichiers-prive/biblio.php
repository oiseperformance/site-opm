<?php // Ma base : les fichiers de l'atelier, rangés et compressés. Privé, jamais montré aux clients, jamais utilisé par le moteur de réglages.
$db->exec('CREATE TABLE IF NOT EXISTS b(id INTEGER PRIMARY KEY,sha TEXT UNIQUE,nom TEXT,genre TEXT,source TEXT,ecu TEXT,sw TEXT,taille INTEGER,emp TEXT,f TEXT,cree INTEGER)');
if(!in_array('z',array_column($db->query('PRAGMA table_info(b)')->fetchAll(),'name'),true))$db->exec('ALTER TABLE b ADD COLUMN z INTEGER DEFAULT 0');
// L'hébergement fait 1 000 Mo : ma base ne prend jamais plus que sa part, pour laisser vivre le site et les dossiers des clients
function b_max(){return(int)(getenv('FS_BASE_MAX')?:600)*1048576;}
function b_pris(){return n1('SELECT COALESCE(SUM(z),0) FROM b');}
function b_plein($n=0){return b_pris()+$n>b_max();}
const BG=['origine'=>'Origine','backup'=>'Full backup','modifie'=>'Modifié'];
function b_emp($b){$e='';for($i=0,$n=strlen($b);$i<$n;$i+=4096)$e.=hash('crc32b',substr($b,$i,4096),true);return base64_encode($e);}
function b_range($b,$nom,$genre,$source,$ecu=''){if(!isset(BG[$genre])||strlen($b)<256)return 0;$s=hash('sha256',$b);if(q('SELECT 1 FROM b WHERE sha=?',[$s])->fetch())return 0;$z=gzencode($b,9);if(b_plein(strlen($z)))return 0;$e=m_ident($b);
 q('INSERT INTO b(sha,nom,genre,source,ecu,sw,taille,emp,f,cree,z)VALUES(?,?,?,?,?,?,?,?,?,?,?)',[$s,mb_substr($nom,0,200),$genre,mb_substr($source,0,80),$e['ecu']?:mb_substr($ecu,0,30),$e['sw'],strlen($b),$e['sw']!==''&&strlen($b)>=262144?b_emp($b):'',f_ecrit($z),time(),strlen($z)]);return 1;}
function b_lit($x){return gzdecode(f_lit($x['f']));}
// Le même fichier, ou le même logiciel à deux blocs près, dans ma base
function b_proche($b,$sw){if($x=q('SELECT * FROM b WHERE sha=?',[hash('sha256',$b)])->fetch())return[$x,0];if($sw==='')return null;$e=null;$r=null;foreach(q('SELECT * FROM b WHERE sw=? AND taille=? AND emp!="" LIMIT 40',[$sw,strlen($b)])as$x){$e??=base64_decode(b_emp($b));$h=base64_decode($x['emp']);$n=0;for($i=0,$l=strlen($e);$i<$l;$i+=4)if(substr($e,$i,4)!==substr($h,$i,4))$n++;if(!$r||$n<$r[1]||($n===$r[1]&&$x['genre']==='modifie'))$r=[$x,$n];}return$r;}
// Un nom qui annonce une modification ne sera jamais rangé comme origine
function b_genre($n,$g){return preg_match('/stage|stg|e85|ethanol|flexfuel|tuned|[_ \-]mod[_ .\-]|modif|off(?![a-z])|ad-?blue|-nox|tprot|egr|dpf|dtc|rocketdump|hot-?start|ecudecoder|_calc_/i',$n)?'modifie':$g;}
// Réglages d'une base .zip : exemples pour le moteur. Rend [ajoutés, déjà connus]
function b_reglages($z,$lit){global $P;$k=0;$dj=0;foreach(array_slice(json_decode((string)$z->getFromName('base.json'),true)?:[],0,60)as$x){$o=$lit($x['o']??'');$d=$lit($x['x']??'');$pz=(string)($x['presta']??'');if($o===null||$d===null||strlen($o)!==strlen($d))continue;foreach(explode(',',$pz)as$y)if(empty($P[$y][4]))continue 2;$m=$o^$d;$e=m_apprendre($o,$m);if(isset($e['err'])||c_coupe($o,$m)>=3)continue;$vu=false;foreach(q('SELECT o,m FROM r WHERE presta=? AND taille=? AND n=?',[$pz,strlen($o),$e['n']])as$r)if(f_lit($r['o'])===$o&&f_lit($r['m'])===$m)$vu=true;if($vu){$dj++;continue;}q('INSERT INTO r(voiture,presta,ecu,sw,taille,n,z,o,m,cree,modele)VALUES(?,?,?,?,?,?,?,?,?,?,1)',[mb_substr((string)($x['voiture']??'Sans nom'),0,140),$pz,$e['ecu'],$e['sw'],strlen($o),$e['n'],json_encode($e['z']),f_ecrit($o),f_ecrit($m),time()]);$k++;}return[$k,$dj];}
// Un original du même logiciel, pour remettre d'origine ou comparer
function b_original($b,$sw){if($sw==='')return null;return q('SELECT id,nom FROM b WHERE sw=? AND taille=? AND genre!="modifie" AND sha!=? ORDER BY genre="origine" DESC,id LIMIT 1',[$sw,strlen($b),hash('sha256',$b)])->fetch()?:null;}
