<?php date_default_timezone_set('Europe/Paris');require __DIR__.'/moteur.php';require __DIR__.'/ingenieur.php';require __DIR__.'/cartes.php';
$C=require __DIR__.'/config.php';$P=$C['prestations'];
foreach([$C['donnees'],$C['donnees'].'/f'] as $d)if(!is_dir($d))mkdir($d,0700,true);
$db=new PDO('sqlite:'.$C['donnees'].'/base.sqlite',null,null,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC]);
$db->exec('PRAGMA busy_timeout=5000;PRAGMA foreign_keys=ON;
CREATE TABLE IF NOT EXISTS u(id INTEGER PRIMARY KEY,mail TEXT UNIQUE,mdp TEXT,societe TEXT,siret TEXT,tel TEXT,credits INTEGER DEFAULT 0 CHECK(credits>=0),etat TEXT DEFAULT "attente",admin INTEGER DEFAULT 0,jeton TEXT,jeton_fin INTEGER,cree INTEGER);
CREATE TABLE IF NOT EXISTS d(id INTEGER PRIMARY KEY,u INTEGER REFERENCES u(id),voiture TEXT,outil TEXT,lecture TEXT,presta TEXT,remarque TEXT,prix INTEGER,etat TEXT,auto INTEGER DEFAULT 0,raison TEXT,nom TEXT,ecu TEXT,hw TEXT,sw TEXT,origine TEXT,rendu TEXT,cree INTEGER);
CREATE TABLE IF NOT EXISTS m(id INTEGER PRIMARY KEY,d INTEGER REFERENCES d(id),qui TEXT,texte TEXT,cree INTEGER);
CREATE TABLE IF NOT EXISTS r(id INTEGER PRIMARY KEY,voiture TEXT,presta TEXT,ecu TEXT,sw TEXT,taille INTEGER,n INTEGER,z TEXT,o TEXT,m TEXT,cree INTEGER);
CREATE TABLE IF NOT EXISTS c(id INTEGER PRIMARY KEY,u INTEGER,n INTEGER,motif TEXT,cree INTEGER);
CREATE TABLE IF NOT EXISTS t(id INTEGER PRIMARY KEY,u INTEGER,n INTEGER,etat TEXT DEFAULT "attente",cree INTEGER);
CREATE TABLE IF NOT EXISTS e(cle TEXT,cree INTEGER);');
foreach(['d'=>['propose'=>'TEXT','propose_j'=>'TEXT'],'r'=>['modele'=>'INTEGER DEFAULT 0']]as$t=>$l){$x=array_column($db->query('PRAGMA table_info('.$t.')')->fetchAll(),'name');foreach($l as$k=>$v)if(!in_array($k,$x,true))$db->exec('ALTER TABLE '.$t.' ADD COLUMN '.$k.' '.$v);}
if(!in_array('ref',array_column($db->query('PRAGMA table_info(d)')->fetchAll(),'name'),true))$db->exec('ALTER TABLE d ADD COLUMN ref TEXT DEFAULT ""');
function q($s,$a=[]){global $db;$x=$db->prepare($s);$x->execute($a);return $x;}
function h($s){return htmlspecialchars((string)$s,ENT_QUOTES,'UTF-8');}
function ch($k,$n=200){$v=$_POST[$k]??'';if(!is_string($v)||!mb_check_encoding($v,'UTF-8'))return'';return mb_substr(trim(preg_replace('/[\x00-\x08\x0B-\x1F\x7F]+/u',' ',$v)),0,$n);}
function va($p,$msg=''){if($msg)$_SESSION['msg']=$msg;header('Location: ?p='.$p,true,303);exit;}
function courrier($a,$s,$t){global $C;@mail($a,'=?UTF-8?B?'.base64_encode($s).'?=',$t."\n\nOPM File Service\n".$C['url'],['From'=>'OPM File Service <'.$C['mail_site'].'>','Content-Type'=>'text/plain; charset=UTF-8']);}
function f_ecrit($b){global $C;$n=bin2hex(random_bytes(16));if(file_put_contents($C['donnees'].'/f/'.$n,$b,LOCK_EX)!==strlen($b))throw new Exception('Fichier non enregistré');return $n;}
function f_lit($n){global $C;if(!preg_match('/^[a-f0-9]{32}$/',(string)$n))throw new Exception('Fichier inconnu');return file_get_contents($C['donnees'].'/f/'.$n);}
function recu($k){global $C;$f=$_FILES[$k]??null;if(!$f||!is_string($f['tmp_name']??null)||$f['error']!==UPLOAD_ERR_OK||!is_uploaded_file($f['tmp_name']))return[null,'Le fichier n’est pas arrivé. Vérifiez sa taille : 16 Mo maximum.'];if($f['size']>$C['max'])return[null,'Fichier trop lourd : 16 Mo maximum.'];if($f['size']<1024)return[null,'Fichier trop petit pour une lecture de calculateur.'];return[file_get_contents($f['tmp_name']),mb_substr(preg_replace('/[^\w.\-]+/u','_',basename($f['name'])),-120)];}
function msg($d,$q,$t){q('INSERT INTO m(d,qui,texte,cree)VALUES(?,?,?,?)',[$d,$q,$t,time()]);}
function credit($u,$n,$motif){global $db;$x=q('UPDATE u SET credits=credits+? WHERE id=? AND credits+?>=0',[$n,$u,$n]);if(!$x->rowCount())return false;q('INSERT INTO c(u,n,motif,cree)VALUES(?,?,?,?)',[$u,$n,$motif,time()]);return true;}
function noms($p){global $P;return implode(' + ',array_map(fn($k)=>$P[$k][0]??$k,explode(',',$p)));}
function frein($cle,$max,$sec){q('DELETE FROM e WHERE cree<?',[time()-86400]);return q('SELECT COUNT(*) n FROM e WHERE cle=? AND cree>?',[$cle,time()-$sec])->fetch()['n']>=$max;}
function essai($cle){q('INSERT INTO e VALUES(?,?)',[$cle,time()]);}
// Cherche une modification apprise. Rend [fichier, texte] ou [null, raison]
function auto_essaie($d,$b){global $P;foreach(explode(',',$d['presta'])as$k)if(!$P[$k][4])return[null,$P[$k][0].' : toujours vérifié par l’atelier'];foreach(ing_lecture($d,$b)as$l)if($l[0]==='stop')return[null,'contrôle de la lecture : '.$l[1]];if($d['remarque']!=='')return[null,'une remarque est à lire'];$non='pas encore appris par le moteur';
  foreach(q('SELECT * FROM r WHERE modele=0 AND presta=? AND taille=?',[$d['presta'],strlen($b)])as$r){$a=m_appliquer(f_lit($r['o']),f_lit($r['m']),json_decode($r['z'],true),$r['sw'],$b);if(isset($a['out']))return[$a['out'],($a['ecart']?'Même logiciel, autre voiture. ':'Fichier déjà connu. ').$r['n'].' octets modifiés dans '.count(json_decode($r['z'],true)).' zones. Le checksum doit être contrôlé par votre outil avant l’écriture.'];$non=$a['non'];}return[null,$non];}
function livre($d,$out,$qui,$t,$auto){$x=q('UPDATE d SET etat="pret",auto=?,rendu=?,raison="" WHERE id=? AND etat="atelier"',[$auto,f_ecrit($out),$d['id']]);if(!$x->rowCount())return false;msg($d['id'],$qui,$t);$u=q('SELECT mail FROM u WHERE id=?',[$d['u']])->fetch();courrier($u['mail'],'Votre fichier est prêt','Votre dossier '.$d['id'].' ('.$d['voiture'].') est prêt. Connectez-vous pour le télécharger.');return true;}
// Propose un fichier d'après un exemple du même calculateur, dans une autre version de logiciel
function propose($d,$b){global $C;if($d['ecu']===''||$d['etat']!=='atelier')return null;$best=null;foreach(q('SELECT * FROM r WHERE presta=? AND ecu=? ORDER BY id DESC LIMIT 12',[$d['presta'],$d['ecu']])as$r){$x=c_transpose(f_lit($r['o']),f_lit($r['m']),$b);if(isset($x['out'])&&(!$best||count($x['cartes'])/$x['total']>$best['part']))$best=$x+['part'=>count($x['cartes'])/$x['total'],'voiture'=>$r['voiture'],'sw'=>$r['sw']];if($best&&$best['part']==1)break;}
 if(!$best||$best['out']===$b)return null;foreach(['propose']as$k)if(!empty($d[$k]))@unlink($C['donnees'].'/f/'.$d[$k]);$n=f_ecrit($best['out']);unset($best['out']);q('UPDATE d SET propose=?,propose_j=? WHERE id=?',[$n,json_encode($best,JSON_UNESCAPED_UNICODE),$d['id']]);return$best;}
function apprend($v,$p,$o,$m){$a=m_apprendre($o,$m);if(isset($a['err']))return$a;$modele=0;$coupe=c_coupe($o,$m);
 if($coupe>=3){$x=c_transpose($o,$m,$o);if(!isset($x['out']))return['err'=>'Ce fichier coupe des fonctions ('.$coupe.' blocs effacés) et je n’y reconnais pas assez de cartes. Donne-moi la version puissance seule.'];$m=$x['out'];$modele=1;$a=m_apprendre($o,$m);if(isset($a['err']))return$a;}
 foreach(q('SELECT * FROM r WHERE presta=? AND sw=? AND taille=? AND modele>=?',[$p,$a['sw'],strlen($o),$modele])->fetchAll()as$r)if($a['sw']!==''){q('DELETE FROM r WHERE id=?',[$r['id']]);foreach(['o','m']as$k)@unlink($GLOBALS['C']['donnees'].'/f/'.$r[$k]);}
 q('INSERT INTO r(voiture,presta,ecu,sw,taille,n,z,o,m,cree,modele)VALUES(?,?,?,?,?,?,?,?,?,?,?)',[$v,$p,$a['ecu'],$a['sw'],strlen($o),$a['n'],json_encode($a['z']),f_ecrit($o),f_ecrit($m),time(),$modele]);
 foreach(q('SELECT * FROM d WHERE etat="atelier" AND presta=?',[$p])->fetchAll()as$d){$b=f_lit($d['origine']);[$x,$t]=auto_essaie($d,$b);if($x!==null)livre($d,$x,'Moteur',$t,1);else propose($d,$b);}
 return$a+['modele'=>$modele,'coupe'=>$coupe,'cartes'=>count(c_cartes($o,$m)[1])];}
