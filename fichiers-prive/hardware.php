<?php
// Hardware : un stage part seul seulement si le numéro du calculateur est connu et confirmé pour ce réglage. La plaque n’entre jamais en compte.
$db->exec('CREATE TABLE IF NOT EXISTS hwc(cle TEXT NOT NULL,hw TEXT NOT NULL,le INTEGER,PRIMARY KEY(cle,hw))');
if(!in_array('hw_c',array_column($db->query('PRAGMA table_info(d)')->fetchAll(),'name'),true))$db->exec('ALTER TABLE d ADD COLUMN hw_c INTEGER DEFAULT 0');
// Un réglage effacé emporte ses numéros : un autre réglage ne doit jamais en hériter
$db->exec('CREATE TRIGGER IF NOT EXISTS hwc_r AFTER DELETE ON r BEGIN DELETE FROM hwc WHERE cle=\'r\'||OLD.id;END');$db->exec('CREATE TRIGGER IF NOT EXISTS hwc_b AFTER DELETE ON b BEGIN DELETE FROM hwc WHERE cle=\'b\'||OLD.id;END');
function hw_net($t){$t=preg_replace('/[^A-Z0-9]/','',strtoupper((string)$t));return strlen($t)>=7&&strlen($t)<=20&&preg_match_all('/\d/',$t)>=5&&!preg_match('/^(?:1037\d{6}|10SW\d{6})$/',$t)?$t:'';}
function hw_strict(){global $C;static $s;if($s!==null)return$s;if(!getenv('FS_TEST_VR'))return$s=true;$x=is_file($f=$C['donnees'].'/hardware.json')?json_decode((string)file_get_contents($f),true):null;return$s=!(is_array($x)&&($x['strict']??1)===0);}
function hw_regle($on){global $C;file_put_contents($C['donnees'].'/hardware.json',json_encode(['strict'=>$on?1:0,'le'=>time()]),LOCK_EX);}
// Les numéros déjà confirmés : lus dans l’original et le stage, puis ceux que l’atelier a validés
function hw_lus($type,$id){static $m=[];$k=$type.$id;if(isset($m[$k]))return$m[$k];$l=[];
 if($type==='r'){$r=q('SELECT o,hwl FROM r WHERE id=?',[$id])->fetch();if($r){if($r['hwl']===null){$r['hwl']=m_ident(f_lit($r['o']))['hw'];q('UPDATE r SET hwl=? WHERE id=?',[$r['hwl'],$id]);}$l[]=$r['hwl'];}}
 else{$b=q('SELECT hw,paire FROM b WHERE id=?',[$id])->fetch();if($b){$l[]=(string)$b['hw'];$p=json_decode((string)$b['paire'],true);if(!empty($p['o'])){$o=q('SELECT hw FROM b WHERE id=?',[$p['o']])->fetch();if($o)$l[]=(string)$o['hw'];}}}
 foreach(q('SELECT hw FROM hwc WHERE cle=?',[$k])as$x)$l[]=$x['hw'];return$m[$k]=array_values(array_unique(array_filter(array_map('hw_net',$l))));}
if(!in_array('hwl',array_column($db->query('PRAGMA table_info(r)')->fetchAll(),'name'),true))$db->exec('ALTER TABLE r ADD COLUMN hwl TEXT');
function hw_cle($rap){return!empty($rap['r'])?['r',(int)$rap['r']]:(!empty($rap['b'])?['b',(int)$rap['b']]:null);}
// Rend [état, raison] : ok, voir (l’atelier confirme) ou diff (refus)
function hw_controle($d,$rap){$k=hw_cle($rap);if(!$k)return['ok',''];$h=hw_net($d['hw']??'');$l=hw_lus(...$k);
 if($h!==''&&$l&&!in_array($h,$l,true))return['diff','hardware différent : '.$h.' chez le client, '.implode(', ',$l).' pour ce stage'];
 if(!hw_strict()||!empty($rap['vr'])||(!getenv('FS_TEST_VR')))return['ok',''];if(isset($rap['ec'])&&$rap['ec']===0)return['ok',''];
 if($h==='')return['voir','SW reconnu, mais hardware non lu : demande le numéro au client avant de valider'];
 if(!$l)return['voir','SW reconnu, mais le hardware '.$h.' n’a jamais été confirmé pour ce stage : vérifie-le, le site le retiendra'];
 return['ok',''];}
function hw_ajoute($type,$id,$t){$n=0;foreach(preg_split('/[,;\n]+/',(string)$t)as$x)if(($h=hw_net($x))!=='')$n+=q('INSERT OR IGNORE INTO hwc(cle,hw,le)VALUES(?,?,?)',[$type.$id,$h,time()])->rowCount();return$n;}
// L’atelier a validé un fichier préparé : ce hardware est bon pour ce stage
function hw_retient($d){$k=hw_cle(ap_lu($d));if($k&&hw_net($d['hw']??'')!=='')hw_ajoute($k[0],$k[1],$d['hw']);}
function hw_liste(){$t=[];foreach(q('SELECT id,voiture,presta,ecu,sw FROM r WHERE derive=0 AND coupe=0 ORDER BY id')->fetchAll()as$r)$t[]=['r',$r['id'],$r['voiture'],$r['presta'],$r['ecu'],$r['sw']];
 foreach(q('SELECT id,nom,source,ecu,sw,taille,dem,tags,droit,pause,paire FROM b WHERE genre="modifie"')->fetchAll()as$s)if(ap_etat($s)[0]==='ok')$t[]=['b',$s['id'],b_nom($s+['hw'=>q('SELECT hw FROM b WHERE id=?',[$s['id']])->fetchColumn()]),ap_dem($s),$s['ecu'],$s['sw']];return$t;}
