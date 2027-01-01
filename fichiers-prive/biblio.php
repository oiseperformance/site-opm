<?php // Ma base : les fichiers de l'atelier, rangés et compressés. Privé, jamais montré aux clients, jamais utilisé par le moteur de réglages.
$db->exec('CREATE TABLE IF NOT EXISTS b(id INTEGER PRIMARY KEY,sha TEXT UNIQUE,nom TEXT,genre TEXT,source TEXT,ecu TEXT,sw TEXT,taille INTEGER,emp TEXT,f TEXT,cree INTEGER)');
const BG=['origine'=>'Origine','backup'=>'Full backup','modifie'=>'Modifié'];
function b_emp($b){$e='';for($i=0,$n=strlen($b);$i<$n;$i+=4096)$e.=hash('crc32b',substr($b,$i,4096),true);return base64_encode($e);}
function b_range($b,$nom,$genre,$source,$ecu=''){if(!isset(BG[$genre])||strlen($b)<256)return 0;$s=hash('sha256',$b);if(q('SELECT 1 FROM b WHERE sha=?',[$s])->fetch())return 0;$e=m_ident($b);$z=gzencode($b,6);
 q('INSERT INTO b(sha,nom,genre,source,ecu,sw,taille,emp,f,cree)VALUES(?,?,?,?,?,?,?,?,?,?)',[$s,mb_substr($nom,0,200),$genre,mb_substr($source,0,80),$e['ecu']?:mb_substr($ecu,0,30),$e['sw'],strlen($b),$e['sw']!==''&&strlen($b)>=262144?b_emp($b):'',f_ecrit($z),time()]);return 1;}
function b_lit($x){return gzdecode(f_lit($x['f']));}
// Le même fichier, ou le même logiciel à deux blocs près, dans ma base
function b_proche($b,$sw){if($x=q('SELECT * FROM b WHERE sha=?',[hash('sha256',$b)])->fetch())return[$x,0];if($sw==='')return null;$e=null;$r=null;foreach(q('SELECT * FROM b WHERE sw=? AND taille=? AND emp!="" LIMIT 40',[$sw,strlen($b)])as$x){$e??=base64_decode(b_emp($b));$h=base64_decode($x['emp']);$n=0;for($i=0,$l=strlen($e);$i<$l;$i+=4)if(substr($e,$i,4)!==substr($h,$i,4))$n++;if(!$r||$n<$r[1]||($n===$r[1]&&$x['genre']==='modifie'))$r=[$x,$n];}return$r;}
