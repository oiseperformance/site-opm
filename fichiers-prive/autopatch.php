<?php // Auto-patch par SW : même logiciel, même taille, même demande, et une vraie paire origine + stage de la biblio. Sinon, rien ne part tout seul.
foreach(['b'=>['dem'=>'TEXT','droit'=>'INTEGER','paire'=>'TEXT','tags'=>'TEXT','cat'=>'TEXT','hw'=>'TEXT','marque'=>'TEXT','conf'=>'TEXT'],'d'=>['ap'=>'TEXT DEFAULT ""','flux'=>'TEXT DEFAULT ""','attend'=>'INTEGER DEFAULT 0'],'r'=>['derive'=>'INTEGER DEFAULT 0','coupe'=>'INTEGER'],'c'=>['d'=>'INTEGER','etat'=>'TEXT DEFAULT ""']]as$t=>$l){$x=array_column($db->query('PRAGMA table_info('.$t.')')->fetchAll(),'name');foreach($l as$k=>$v)if(!in_array($k,$x,true))$db->exec('ALTER TABLE '.$t.' ADD COLUMN '.$k.' '.$v);}
$db->exec('CREATE INDEX IF NOT EXISTS b_sw ON b(sw,taille)');
const AP_DEM=['s1'=>'Stage 1','s2'=>'Stage 2','e85'=>'Éthanol','s1,e85'=>'Stage 1 + éthanol','s2,e85'=>'Stage 2 + éthanol','ec'=>'Éco'];
// Étiquettes de réglage, combinables. Une demande est la liste exacte de ces étiquettes, dans cet ordre
const AP_REG=['s1'=>'Stage 1','s2'=>'Stage 2','ec'=>'Éco','e85'=>'Éthanol E85','ss'=>'Start & Stop','vm'=>'Vmax','pb'=>'Pops & Bangs','rg'=>'Limiteur de régime'];
function ap_valide($k){$x=explode(',',(string)$k);return$k!==''&&$k!==null&&!array_diff($x,array_keys(AP_REG))&&count(array_intersect($x,['s1','s2','ec']))<2;}
function ap_cle_dem($t){$k=implode(',',array_values(array_intersect(array_keys(AP_REG),$t)));return ap_valide($k)?$k:'';}
function ap_nom($k){return AP_DEM[$k]??implode(' + ',array_map(fn($x)=>AP_REG[$x]??$x,explode(',',$k)));}

// Interrupteurs, un par type de demande : « auto » (livraison instantanée) ou « manuel » (l’atelier valide). Au moindre doute, manuel.
function ap_fichier(){global $C;return$C['donnees'].'/autopatch.json';}
function ap_modes(){static $m;if($m!==null)return$m;$x=is_file($f=ap_fichier())?(json_decode((string)file_get_contents($f),true)?:[]):[];$m=[];foreach(AP_DEM+['opt'=>1]as$k=>$t)$m[$k]=isset($x['modes'])?($x['modes'][$k]??'')==='auto':($x['mode']??'')==='auto';return$m;}
// Seules les demandes simples peuvent partir seules. Une option cochée, et l’atelier s’en occupe.
function ap_mode($dem){$m=ap_modes();return isset(AP_DEM[$dem])&&!empty($m[$dem])?'auto':'manuel';}
function ap_resume(){$n=count(array_filter(array_intersect_key(ap_modes(),AP_DEM)));return$n===0?'validation manuelle':($n===count(AP_DEM)?'livraison instantanée':'instantanée sur '.$n.' demande'.($n>1?'s':''));}
function ap_regle($on){$m=[];foreach(AP_DEM+['opt'=>1]as$k=>$t)$m[$k]=$k==='opt'||in_array($k,$on,true)?'auto':'manuel';file_put_contents(ap_fichier(),json_encode(['modes'=>$m,'le'=>time()]),LOCK_EX);}

// Étiquettes de suppression. Elles servent à ranger et à bloquer : un fichier étiqueté n’est jamais pris par l’auto-patch.
const AP_OFF=['dpf'=>'DPF OFF','egr'=>'EGR OFF','adblue'=>'AdBlue OFF','dtc'=>'DTC OFF','lambda'=>'Lambda OFF','volets'=>'Volets OFF','autre'=>'Autres OFF'];
const AP_CAT=['pur'=>'Stages purs','off'=>'Solutions OFF','mix'=>'Combinés (Stage + OFF)','verif'=>'À vérifier'];
function ap_norme($nom){return' '.mb_strtolower(strtr($nom,['É'=>'e','é'=>'e','è'=>'e'])).' ';}
// Une demande de suppression antipollution ou de codes défaut, même écrite en texte libre
function demande_off($t){$t=' '.strtr(ap_norme($t),['à'=>'a','ê'=>'e','ç'=>'c']).' ';$q='(?:fap|dpf|gpf|opf|filtre a particules?|egr|ad-?blue|scr|nox|dtc|codes? defauts?|lambda|o2|volets?|swirl|cata(?:lyseurs?)?|decata|anti-?demarrage|immo)';$v='(?:off|suppr\w*|supress\w*|delete\w*|deleted?|remove\w*|retir\w*|desactiv\w*|inhib\w*|enlev\w*|annul\w*|neutralis\w*|defap\w*|condamn\w*)';return(bool)preg_match("/(?<![a-z])(?:$q(?:[^a-z0-9]+[a-z0-9]+){0,3}[^a-z0-9]*$v|$v(?:[^a-z0-9]+[a-z0-9]+){0,4}[^a-z0-9]+$q)(?![a-z])|(?<![a-z])(?:defap|decata)(?![a-z])/",$t);}
const T_OFF='Nous ne supprimons pas le FAP, l’EGR, l’AdBlue, le catalyseur, l’antidémarrage ni les codes défaut. Décrivez la panne, nous aidons à la réparer.';
// Le client avait choisi « Automatique », mais le fichier n’est pas dans la Biblio
const MSG_BASC='Ce fichier n’est pas encore disponible en livraison immédiate. Votre demande a été transférée à notre atelier pour un traitement sur mesure.';
// Le message type envoyé avec un fichier préparé à la main
const MSG_LIVRE='Votre fichier est prêt. Contrôlez le checksum avec votre outil avant l’écriture. Gardez votre fichier d’origine.';
const ATT_PRET="etat='atelier' AND ap LIKE '%\"e\":\"pret\"%' AND ap NOT LIKE '%\"vr\":%'",ATT_MAN="etat='atelier' AND (ap IS NULL OR ap NOT LIKE '%\"e\":\"pret\"%' OR ap LIKE '%\"vr\":%')";
function taille_m($o){return$o>=1048576?str_replace('.',',',(string)round($o/1048576,1)).' Mo':round($o/1024).' Ko';}
function ap_off($nom){$t=ap_norme($nom);$r=[];$mot=fn($m)=>(bool)preg_match('/(?<![a-z])(?:'.$m.')(?![a-z])|(?<![a-z])(?:'.$m.')[ _-]?f?off/',$t);
 if($mot('dpf|fap|gpf|opf')||str_contains($t,'dpf'))$r[]='dpf';if($mot('egr|agr|degr|egrf')||preg_match('/egr(?![ae])/',$t))$r[]='egr';if($mot('scr|nox|urea|uree|tprot|ablue')||preg_match('/ad-?blue/',$t))$r[]='adblue';if($mot('dtc')||preg_match('/[ _]p[0-3][0-9a-f]{3}(?![0-9a-f])/',$t))$r[]='dtc';
 if($mot('lambda|o2'))$r[]='lambda';if($mot('flaps?|swirl|volets?'))$r[]='volets';if($mot('immo|evap|tva|maf|decat|cata?|kat|delete|suppr\w*')||preg_match('/cat-kat/',$t)||(!$r&&preg_match('/off(?![a-z])/',preg_replace('/(?:start[ _-]?(?:and|&|n)?[ _-]?stop|vmax)[ _-]?off/','',$t))))$r[]='autre';return$r;}
// Ce que le nom annonce comme réglage : 's1', 's1,e85'… ou '' si ce n’est pas clair
function ap_demande($nom){
 $t=ap_norme($nom);if(preg_match('/(?<![a-z])(?:tcu|dsg|dl\d{3}|dq\d{3})(?![a-z])/',$t))return'';
 $s='';if(preg_match_all('/(?:stage|stg|etape)[ _\-]*([0-9])?|(?<![a-z0-9])st([12])(?![a-z0-9])/',$t,$m)){$n=array_values(array_unique(array_filter(array_merge($m[1],$m[2]),'strlen')));if(count($n)!==1||!in_array($n[0],['1','2'],true))return'';$s='s'.$n[0];}
 $e=preg_match('/e-?85|ethanol|etanol|flex-?_?fuel/',$t)?'e85':'';
 $l=[$s,$e];if(!$s&&preg_match('/(?<![a-z])eco(?![a-z]|[ _]?pieces)/',$t))$l[]='ec';foreach(['ss'=>'start[ _-]?(?:and|&|n)?[ _-]?stop','vm'=>'(?<![a-z])vmax(?![a-z])','pb'=>'pops?[ _&-]*(?:and)?[ _-]*bangs?','rg'=>'hard-?_?cut|rev-?_?limit']as$k=>$m)if(preg_match('/'.$m.'/',$t))$l[]=$k;
 return ap_cle_dem($l);
}
// Fichier venu d’un autre service de fichiers : pas servi aux clients tant que le patron n’a pas dit qu’il en a le droit
function ap_tiers($nom){return(bool)preg_match('/gamil[ _]?charki-|(?:^|[ ,])job_\d|-export\b|(?:^|[ ,])fp ?\(|(?:^|[ ,])fp[-_]|(?:^|[ ,])\d{6}_stage|(?:^|[ ,])(?:[a-z0-9]{5}-){4}[a-z0-9]{5}_|_chk_ok|reprog_fichier_service|_decrypted/i',$nom);}
// Étiquettes et demande d’un fichier : ce que le patron a choisi, sinon ce que dit le nom
function ap_tags($x){return$x['tags']!==null?array_values(array_intersect(explode(',',$x['tags']),array_keys(AP_OFF))):ap_off($x['nom']);}
function ap_reg($x){return$x['dem']!==null&&$x['dem']!=='off'?$x['dem']:ap_demande($x['nom']);}
function ap_dem($x){return ap_tags($x)?'off':ap_reg($x);}
function ap_cat($x){$o=(bool)ap_tags($x);$g=ap_reg($x);$s=$o?(bool)array_intersect(explode(',',$g),['s1','s2','ec','e85']):$g!=='';return$o?($s||($x['tags']===null&&preg_match('/stage|stg/i',$x['nom']))?'mix':'off'):($s?'pur':'verif');}
function ap_range_cat($tout=false){foreach(q('SELECT id,nom,dem,tags FROM b WHERE genre="modifie"'.($tout?'':' AND cat IS NULL'))->fetchAll()as$x)q('UPDATE b SET cat=? WHERE id=?',[ap_cat($x),$x['id']]);}
function ap_bilan(){ap_range_cat();$n=array_fill_keys(array_keys(AP_CAT),0);foreach(q('SELECT cat,COUNT(*) n FROM b WHERE genre="modifie" GROUP BY cat')as$x)if(isset($n[$x['cat']]))$n[$x['cat']]=(int)$x['n'];return$n;}
// Marque de la voiture : châssis lu dans le fichier, sinon dans le nom, sinon le nom lui-même, sinon le type de numéro
function b_marque($b,$nom,$sw){static $V=['WVW'=>'Volkswagen','WV1'=>'Volkswagen','WV2'=>'Volkswagen','WVG'=>'Volkswagen','WAU'=>'Audi','WUA'=>'Audi','TRU'=>'Audi','VSS'=>'Seat','TMB'=>'Skoda','VF1'=>'Renault','VF2'=>'Renault','VF6'=>'Renault','VF3'=>'Peugeot','VR3'=>'Peugeot','VF7'=>'Citroën','VR7'=>'Citroën','VR1'=>'DS','UU1'=>'Dacia','WBA'=>'BMW','WBS'=>'BMW','WBX'=>'BMW','WMW'=>'Mini','WDB'=>'Mercedes','WDD'=>'Mercedes','WDC'=>'Mercedes','WDF'=>'Mercedes','W1K'=>'Mercedes','W1V'=>'Mercedes','WF0'=>'Ford','6FP'=>'Ford','W0L'=>'Opel','W0V'=>'Opel','VXK'=>'Opel','ZFA'=>'Fiat','ZAR'=>'Alfa Romeo','ZCF'=>'Iveco','SAL'=>'Land Rover','SAD'=>'Jaguar','SAJ'=>'Jaguar','YV1'=>'Volvo','VNK'=>'Toyota','SB1'=>'Toyota','SJN'=>'Nissan','VSK'=>'Nissan','U5Y'=>'Kia','KMH'=>'Hyundai','TMA'=>'Hyundai','MPA'=>'Isuzu'];
 $r='/(?:'.implode('|',array_keys($V)).')[A-HJ-NPR-Z0-9]{9}\d{5}/';foreach([$b,strtoupper($nom)]as$t)if(preg_match_all($r,$t,$m)){$x=array_unique(array_map(fn($v)=>$V[substr($v,0,3)],$m[0]));if(count($x)===1)return reset($x);}
 foreach(['Alfa Romeo'=>'alfa','Audi'=>'audi','BMW'=>'bmw','Mini'=>'(?<![a-z])mini cooper','Citroën'=>'citroen','Dacia'=>'dacia|duster','DS'=>'(?<![a-z])ds_\d','Fiat'=>'fiat|ducato','Ford'=>'ford(?![a-z])|fomoco|fiesta','Hyundai'=>'hyundai','Isuzu'=>'isuzu|transtron','Iveco'=>'iveco','Jaguar'=>'jaguar','Kia'=>'(?<![a-z])kia','Land Rover'=>'land_?rover','Mazda'=>'mazda','Mercedes'=>'mercedes|merco|(?<![a-z])mb_|actros','Mitsubishi'=>'mitsubishi','Nissan'=>'nissan','Opel'=>'opel|(?<![a-z])gm_|gmdelphi|chevrolet','Peugeot'=>'peugeot|(?<![0-9])(?:20[5-8]|30[6-8]|40[67]|50[78])(?![0-9])','Porsche'=>'porsche','Renault'=>'renault|clio|megane|kangoo','Seat'=>'(?<![a-z])seat','Skoda'=>'skoda','Toyota'=>'toyota','Volkswagen'=>'volkswagen|golf|polo|passat|jetta|(?<![a-z])vw(?![a-z])','Volvo'=>'volvo','Yamaha'=>'yamaha','PSA'=>'psa_|stellantis','Groupe VAG'=>'vag']as$k=>$m)if(preg_match('/'.$m.'/',mb_strtolower($nom)))return$k;
 if(str_starts_with($sw,'CRD'))return'Mercedes';if(preg_match('/^\d[A-Z]PSA/',$sw))return'PSA';if(preg_match('/(?<!\d)237\d{6}[A-Z]/',$sw))return'Renault ou Nissan';if(preg_match('/90[67]\d{3}/',$sw))return'Groupe VAG';if(str_contains($sw,'-12A650-'))return'Ford';if(str_starts_with($sw,'89663'))return'Toyota';return'';}
// Relit le contenu d’un fichier déjà rangé : calculateur, hardware, software, marque. Le fichier lui-même n’est jamais modifié
function b_relit($x){$b=b_lit($x);$e=m_ident($b);$n=$e['sw']!==$x['sw'];if(($x['swr']??'')!==''&&$e['sw']===$x['swr']){$e['sw']=$x['sw'];$n=false;}q('UPDATE b SET ecu=?,hw=?,sw=?,marque=CASE WHEN genre="modifie" THEN ? ELSE marque END,vehv=0,emp=?'.($n?',paire=NULL':'').' WHERE id=?',[$e['ecu']?:$x['ecu'],$e['hw'],$e['sw'],b_marque($b,$x['nom'],$e['sw']),$n||($x['emp']===''&&$e['sw']!==''&&strlen($b)>=262144)?($e['sw']!==''&&strlen($b)>=262144?b_emp($b):''):$x['emp'],$x['id']]);}
// Le stage porte un autre numéro de logiciel que son original : on le range sous le logiciel de l'original, et on garde le numéro écrit dans swr.
// swr : NULL = pas encore regardé, '' = rien de spécial. Il faut la même lecture (nom, date ou dossier) ET un fichier qui en dérive vraiment
if(!in_array('swr',array_column($db->query('PRAGMA table_info(b)')->fetchAll(),'name'),true))$db->exec('ALTER TABLE b ADD COLUMN swr TEXT');
function b_lie($s){if($s['genre']!=='modifie'||$s['sw']==='')return false;$m=null;$mots=explode(' + ',$s['sw']);$ok=false;
 if(!q('SELECT 1 FROM b WHERE sw=? AND taille=? AND genre!="modifie" LIMIT 1',[$s['sw'],$s['taille']])->fetch())foreach(q('SELECT id,nom,source,sw,f FROM b WHERE taille=? AND genre!="modifie" AND sw!="" AND sw!=? ORDER BY genre="origine" DESC,id',[$s['taille'],$s['sw']])->fetchAll()as$o){if(!array_intersect($mots,explode(' + ',$o['sw']))||!(ap_meme($s['nom'],$o['nom'])||ap_dossier($s['source']??'',$o['source']??'')))continue;$m??=b_lit($s);if(!vr_derive(b_lit($o),$m))continue;q('UPDATE b SET swr=?,sw=?,paire=NULL WHERE id=?',[$s['sw'],$o['sw'],$s['id']]);$ok=true;break;}
 if(!$ok)q('UPDATE b SET swr="" WHERE id=?',[$s['id']]);return$ok;}
function b_lie_tout($taille=0,$sec=4,$vus=false){$t=microtime(true);$n=0;foreach(q('SELECT * FROM b WHERE genre="modifie" AND sw!="" AND swr IS NULL'.($taille?' AND taille='.(int)$taille:'').' ORDER BY id DESC LIMIT 400')->fetchAll()as$s){$n+=b_lie($s)||$vus?1:0;if(microtime(true)-$t>$sec)break;}return$n;}
// Pause choisie par l'atelier : le réglage est encore préparé, mais il attend toujours une validation
foreach(['b','r']as$tp)if(!in_array('pause',array_column($db->query('PRAGMA table_info('.$tp.')')->fetchAll(),'name'),true))$db->exec('ALTER TABLE '.$tp.' ADD COLUMN pause INTEGER NOT NULL DEFAULT 0');
// Comment ce dossier a été traité. Rend [texte court, couleur, explication]
function ap_type($d){$a=ap_lu($d);$e=$a['e']??'';$pret=$d['etat']==='pret';if(isset(STK[$d['presta']]))return['Base ORI','',''];if($d['etat']==='refuse')return null;
 if($e==='ck'&&$d['auto'])return['Auto : checksum','ok','Checksum recalculé, aucun réglage changé'];
 if($e==='livre'&&$d['auto']){if(empty($a['ec']))return['Auto : fichier identique','ok','Même empreinte SHA-256 que l’original de ta Biblio'];return!empty($a['vrs']['hw'])?['Auto : HW + SW','ok','Même calculateur, même HW, même SW, même taille']:['Auto : SW + octets','ok','Même calculateur, même SW, même taille. HW non écrit dans ce type de fichier : remplacé par la comparaison octet par octet'];}
 if($pret&&($a['fichier']??'')!=='')return['Validé par toi','av','Réglage préparé par le site, livré après ton accord'];
 if($e==='pret'&&!$pret)return['À valider par toi','av',(string)$d['raison']];
 return['Manuel','ma',(string)(($a['non']??'')?:$d['raison'])];}
function ap_droit($x){return$x['droit']!==null?(int)$x['droit']===1:!ap_tiers($x['nom'])&&!preg_match('/ols-?matic/i',(string)($x['source']??''));}

// Deux noms de la même lecture : même date à la seconde, ou même nom une fois les mots du stage enlevés
function ap_cle($n){$n=mb_strtolower(preg_replace('/\.(bin|ori|fw|dtf|zip)\b/i','',$n));$n=preg_replace('/(?:^|[-_ ]+)(?:ori|orig|original|origine|stock)(?=[-_ ]|$)/','',$n);$n=preg_replace(['/^job_\d+-/','/gamil[ _]charki-/','/_decrypted/','/[-_ ]*(?:stg|stage)[ _]?\d(?:_?v\d)?/','/[-_ ]*(?:e85(?:[_ ](?:flex|conversion))?|flexfuel_e85_plus)(?:_v\d)?/','/ ?\(\d\)/','/[^a-z0-9]+/'],['','','','','','',''],$n);return$n;}
function ap_meme($a,$b){$o=ap_cle($b);if(strlen($o)>=20&&preg_match('/^(.+?)[-_ ]+(?:stg|stage)[ _]?\d/i',$a,$x)&&str_ends_with(ap_cle($x[1]),$o))return true;if(preg_match('/(?<!\d)20\d{12}(?!\d)/',$a,$x)&&preg_match('/(?<!\d)20\d{12}(?!\d)/',$b,$y))return$x[0]===$y[0];$a=ap_cle($a);$b=ap_cle($b);if($a===$b&&strlen($a)>=10)return true;if(min(strlen($a),strlen($b))<14)return false;return$a===$b||str_ends_with($a,$b);}
function ap_vin($b){preg_match_all('/(?:WVW|WV[123G]|WAU|WUA|TRU|VSS|TMB|VF[1-9]|VR[137]|UU1|WB[ASYX]|WMW|WD[BDCF]|W1[KNV]|WF0|W0[LV]|VXK|ZFA|ZAR|ZCF|SAL|SAJ|YV1|VNK|SB1|SJN|VSK|KN[AE]|U5Y|KMH|TMA|NLH|WP[01])[A-HJ-NPR-Z0-9]{9}\d{5}/',$b,$m);$x=array_values(array_unique($m[0]));sort($x);return$x;}

// Même dossier client dans un import (ZIP ou dossier), si ce dossier est petit : vraie preuve que les fichiers vont ensemble
function ap_dossier($a,$b){static $n=[];if($a!==$b||!preg_match('/^(?:ZIP|Dossier) ./u',(string)$a))return false;return($n[$a]??=n1('SELECT COUNT(*) FROM b WHERE source=?',[$a]))<=12;}
// La paire d’un stage de la biblio : son original, et ce qui change entre les deux. Gardée en mémoire une fois trouvée.
// « sur » = livraison automatique : aucun bloc effacé, et soit le même nom, dossier ou VIN, soit ta confirmation, soit tous les originaux de ce SW et de cette taille d’accord entre eux.
function ap_paire($s,$neuf=false){
 $o=q('SELECT id,nom,f,source FROM b WHERE sw=? AND taille=? AND genre!="modifie" ORDER BY genre="origine" DESC,id LIMIT 40',[$s['sw'],$s['taille']])->fetchAll();$sig='3.'.count($o).'.'.($o?max(array_column($o,'id')):0);
 $c=json_decode((string)$s['paire'],true);if(!$neuf&&$c&&$c['sig']===$sig&&(isset($c['non'])||isset($c['h'])))return$c;
 $r=['sig'=>$sig,'non'=>'aucun original de ce SW dans la biblio'];
 if($s['sw']==='')$r['non']='SW non lisible';
 elseif($o){$lien=fn($x)=>ap_meme($s['nom'],$x['nom'])||ap_dossier($s['source']??'',$x['source']??'');usort($o,fn($a,$b)=>$lien($b)<=>$lien($a));$m=b_lit($s);$vm=ap_vin($m);$hm=m_ident($m)['hw'];$best=null;$bz=[];$lus=array_slice($o,0,12);
  foreach($lus as$x){$b=b_lit($x);$e=m_apprendre($b,$m);if(isset($e['err'])){$r['non']=str_contains($e['err'],'identiques')?'identique à un original : ce n’est pas un stage':'le stage ne correspond à aucun original de ce SW';continue;}
   $mm=$lien($x);$vo=ap_vin($b);if($vo!==$vm&&$vo&&$vm){$r['non']='les originaux de ce SW viennent d’une autre voiture';continue;}
   if($e['n']>strlen($b)*.03){$r['non']='trop de différences avec l’original : '.round($e['n']/strlen($b)*100,1).' % du fichier';continue;}
   $cp=c_coupe($b,$m);if($cp>=3){$r['non']='ce fichier efface '.$cp.' blocs : il contient sûrement une suppression';if($mm)break;continue;}
   if(!$best||$mm||$e['n']<$best['n']){$best=['o'=>$x['id'],'n'=>$e['n'],'z'=>count($e['z']),'pr'=>$mm?'nom':($vm&&$vo===$vm?'vin':''),'hw'=>$hm===''||$e['hw']===''||$hm===$e['hw'],'cp'=>$cp,'sig'=>$sig,'h'=>substr(hash('sha256',$b^$m),0,16)];$bz=array_map(fn($z)=>[$z[0],substr($b,$z[0],$z[1]-$z[0])],$e['z']);}if($mm)break;}
  if($best){if($best['pr']===''&&($s['conf']??'')===$best['h'])$best['pr']='toi';
   if($best['pr']===''&&$best['hw']&&$best['n']>64){$best['pr']='sw';foreach($lus as$x){if($x['id']===$best['o'])continue;$b=b_lit($x);foreach($bz as[$p,$v])if(substr($b,$p,strlen($v))!==$v){$best['pr']='';break 2;}}}
   $best['sur']=$best['pr']!==''&&!$best['cp'];unset($best['hw']);$r=$best;}}
 q('UPDATE b SET paire=? WHERE id=?',[json_encode($r,JSON_UNESCAPED_UNICODE),$s['id']]);return$r;
}
// Cherche le patch exact. Rend ['out'=>…, 'rap'=>…] ou ['non'=>raison]
// Blocs effacés dans un réglage appris : comme pour les paires, il ne part jamais sans l’atelier
function r_coupe($r){if($r['coupe']!==null)return(int)$r['coupe'];$n=c_coupe(f_lit($r['o']),f_lit($r['m']));q('UPDATE r SET coupe=? WHERE id=?',[$n,$r['id']]);return$n;}
function r_coupes(){foreach(q('SELECT id,o,m,coupe FROM r WHERE coupe IS NULL')->fetchAll()as$r)r_coupe($r);}
// Comparer uniquement les références lues dans les binaires, jamais les noms.
function ap_match_type($b,$o,$v){
 if($b!==''&&strlen($b)===strlen($o)&&hash_equals(hash('sha256',$b),hash('sha256',$o)))return 'Match exact SHA-256';
 $c=$v['c']??[];$s=$v['s']??[];
 if(!empty($c['hw'])&&$c['hw']===($s['hw']??[])&&!empty($c['sw'])&&$c['sw']===($s['sw']??'')
    &&($c['up']??[])===($s['up']??[])&&strlen($b)===strlen($o))return 'Match exact HW+SW';
 return 'Suggestion proche';
}
// Réparations validées par l’atelier. L’autorisation porte sur les deux empreintes,
// une liste exacte de prestations et les codes relevés, jamais sur une catégorie entière.
const OP_REP=['df'=>'FAP / DPF','dg'=>'EGR','da'=>'AdBlue / SCR','dn'=>'NOx','dk'=>'Catalyseur','dl'=>'Sonde Lambda','dv'=>'Swirl','dm'=>'Débitmètre','im'=>'Antidémarrage','di'=>'Codes défaut'];
$db->exec('CREATE TABLE IF NOT EXISTS op_rep(
 ori INTEGER NOT NULL,modif INTEGER NOT NULL,ho TEXT NOT NULL,hm TEXT NOT NULL,
 demande TEXT NOT NULL,codes TEXT NOT NULL,cree INTEGER NOT NULL,
 PRIMARY KEY(ho,demande,codes), UNIQUE(modif))');

function op_demande($liste){
 $a=explode(',',(string)$liste);
 if(!array_intersect($a,array_keys(OP_REP))||array_diff($a,array_keys(OP_REP),['s1','s2','e85'])
    ||count($a)!==count(array_unique($a))||count(array_intersect($a,['s1','s2']))>1)return '';
 sort($a,SORT_STRING);return implode(',',$a);
}
function op_codes($texte){
 $s=strtoupper(trim($texte));
 $s=preg_replace('/^CODES DÉFAUT\s*:\s*|^CODES DéFAUT\s*:\s*/u','',$s);
 if(!preg_match('/^[PBCU][0-3][0-9A-F]{3}(?:[\s,;]+[PBCU][0-3][0-9A-F]{3})*$/D',$s))return '';
 $a=array_unique(preg_split('/[\s,;]+/',$s));sort($a,SORT_STRING);return implode(',',$a);
}
function op_paire_valide($o,$m,$dem){
 if(!$o||!$m||$o['genre']!=='origine'||$m['genre']!=='modifie'||$o['taille']!=$m['taille']
    ||$o['sha']===$m['sha']||!ap_droit($m)||$m['pause']||ap_tags($m)||ap_off($m['nom']))return false;
 $p=json_decode((string)$m['paire'],true);
 if(empty($p['sur'])||!empty($p['cp'])||($p['o']??0)!=$o['id'])return false;
 $reg=array_values(array_diff(explode(',',$dem),array_keys(OP_REP)));
 $lu=ap_reg($m);
 return $reg?sg_meme_demande(implode(',',$reg),$lu):$lu==='';
}
function op_inscrit($id,$dem,$codes){
 $m=q('SELECT * FROM b WHERE id=?',[$id])->fetch();
 $p=json_decode((string)($m['paire']??''),true);
 $o=q('SELECT * FROM b WHERE id=?',[(int)($p['o']??0)])->fetch();
 if(!$dem||!$codes||!op_paire_valide($o,$m,$dem))return 'Paire non admissible. Vérifie les codes, les droits, la demande et la paire confirmée.';
 $x=b_lit($o);$y=b_lit($m);
 if(!is_string($x)||!is_string($y)||strlen($x)!=(int)$o['taille']||strlen($y)!==strlen($x)
    ||hash('sha256',$x)!==$o['sha']||hash('sha256',$y)!==$m['sha'])return 'Intégrité de la paire non confirmée.';
 $ok=q('INSERT OR IGNORE INTO op_rep(ori,modif,ho,hm,demande,codes,cree) VALUES(?,?,?,?,?,?,?)',
   [$o['id'],$id,$o['sha'],$m['sha'],$dem,$codes,time()])->rowCount();
 return $ok?'Réparation enregistrée.':'Cette demande ou ce MOD est déjà enregistré. Retire d’abord la référence précédente.';
}
function op_admin(){
 if(empty($GLOBALS['moi']['admin']))return '';
 $html='<details><summary>Réparations validées par l’atelier</summary><p>Original identique ou HW, SW, version et zones compatibles. Mêmes prestations et mêmes codes. Toute autre remarque impose une relecture. Aucune suppression de protection ou de diagnostic.</p>';
 foreach(q('SELECT modif,demande,codes FROM op_rep ORDER BY cree DESC')as$row){
  $html.='<form method="post">'.jeton().'<input type="hidden" name="a" value="opretire"><input type="hidden" name="id" value="'.(int)$row['modif'].'">MOD #'.(int)$row['modif'].' · '.h(noms($row['demande'])).' · '.h($row['codes']).' <button class="btn g">Retirer de l’automatique</button></form>';
 }
 $html.='<form method="post">'.jeton().'<input type="hidden" name="a" value="opinscrit"><label>N° MOD <input type="number" name="id" min="1" required></label> <label>Codes défaut <input name="codes" maxlength="300" required placeholder="P0123"></label>';
 foreach(['s1'=>'Stage 1','s2'=>'Stage 2','e85'=>'E85']+OP_REP as$k=>$v)$html.='<label><input type="checkbox" name="rep[]" value="'.$k.'"> '.$v.'</label> ';
 return $html.'<p><label><input type="checkbox" name="atteste" value="1" required> Je confirme les droits, les essais, les prestations exactes et le maintien de toutes les protections, du diagnostic et des dispositifs antipollution.</label></p><button class="btn">Autoriser cette paire</button></form></details>';
}
function op_refs_reparation($dem,$codes,$b){
 $i=ix_contenu($b);
 if(count($i['h'])!==1||!$i['s'])return [];
 return q('SELECT op_rep.* FROM ix JOIN op_rep ON op_rep.ori=ix.id JOIN b ON b.id=ix.id
   WHERE ix.hb=? AND ix.sb=? AND ix.ub=? AND ix.v=? AND b.taille=? AND op_rep.demande=? AND op_rep.codes=?
   LIMIT 2',[$i['h'][0],implode(' + ',$i['s']),implode(' + ',$i['u']),IX_V,strlen($b),$dem,$codes])->fetchAll();
}
function op_reparation($d,$b,$dem){
 if($dem===''||$dem!==op_demande($d['presta']))return ['non'=>'Prestations différentes du ticket'];
 $codes=op_codes($d['remarque']);
 if(!$codes)return ['non'=>'Codes manquants ou commentaire à lire par l’atelier'];
 $row=q('SELECT * FROM op_rep WHERE ho=? AND demande=? AND codes=?',[hash('sha256',$b),$dem,$codes])->fetch();
 if(!$row){
  $proches=op_refs_reparation($dem,$codes,$b);
  if(count($proches)>1)return ['non'=>'Plusieurs paires HW et SW admissibles. Contrôle atelier requis.'];
  $row=$proches[0]??null;
 }
 if(!$row){
  if(q('SELECT 1 FROM m WHERE d=? AND pj!="" LIMIT 1',[$d['id']])->fetch())return ['non'=>'Pièce jointe à contrôler'];
  foreach(ing_lecture($d,$b)as$avis)if($avis[0]==='stop')return ['non'=>$avis[1]];
  if(d_touche($d,$b)['e']==='touche')return ['non'=>'Lecture déjà modifiée'];
  return ['non'=>'Aucune réparation validée pour cet original, ces prestations et ces codes','absente'=>true];
 }
 $o=q('SELECT * FROM b WHERE id=?',[$row['ori']])->fetch();
 $m=q('SELECT * FROM b WHERE id=?',[$row['modif']])->fetch();
 if(!op_paire_valide($o,$m,$dem)||$m['sha']!==$row['hm']||$o['sha']!==$row['ho'])return ['non'=>'Paire de réparation à revalider'];
 if(q('SELECT 1 FROM m WHERE d=? AND pj!="" LIMIT 1',[$d['id']])->fetch())return ['non'=>'Pièce jointe à contrôler'];
 foreach(ing_lecture($d,$b)as$avis)if($avis[0]==='stop')return ['non'=>$avis[1]];
 $x=b_lit($o);$y=b_lit($m);
 if(!is_string($x)||strlen($x)!==strlen($b)||hash('sha256',$x)!==$row['ho']||!is_string($y)||strlen($y)!==strlen($b)||strlen($b)!==(int)$o['taille']||hash('sha256',$y)!==$row['hm'])
  return ['non'=>'Paire de réparation corrompue ou de taille incorrecte'];
 $e=m_apprendre($x,$y);
 if(isset($e['err'])||c_coupe($x,$y)>0)return ['non'=>'Structure de la réparation à contrôler'];
 $ecart=0;
 if($x!==$b){
  $v=verrou($b,$x,$y,$d);
  if($v['stop']||$v['doute']||ap_match_type($b,$x,$v)!=='Match exact HW+SW')
   return ['non'=>'Références incompatibles ou incomplètes'];
  if(d_touche($d,$b)['e']==='touche')return ['non'=>'Lecture déjà modifiée'];
  $applique=m_appliquer($x,$y,$e['z'],$o['sw'],$b);
  if(!isset($applique['out']))return ['non'=>'Zones incompatibles avec la paire validée'];
  $y=$applique['out'];$ecart=$applique['ecart'];
 }
 return ['out'=>$y,'rap'=>['src'=>'Biblio','rep'=>1,'fichier'=>$m['nom'],'origine'=>$o['nom'],'b'=>(int)$m['id'],'oi'=>(int)$o['id'],'n'=>$e['n'],'z'=>count($e['z']),'sur'=>1,'ec'=>$ecart,'route'=>1]];
}

function ap_cherche($d,$b){
 $sw=(string)$d['sw'];$L=strlen($b);$dem=$d['presta'];
 if(!ap_valide($dem)&&!q('SELECT 1 FROM r WHERE presta=? AND sw!="" LIMIT 1',[$dem])->fetch())return['non'=>'Combinaison exacte non trouvée en Biblio : '.noms($dem)];
 if($sw==='')return['non'=>'SW non lisible dans ce fichier'];
 $non=null;$doute=null;b_lie_tout($L);
 $surs=[];$premier=null;
 // Tous les réglages appris de même demande doivent concorder avant envoi.
 foreach(q('SELECT * FROM r WHERE sw=? AND taille=? AND presta=? AND derive=0 ORDER BY pause,modele,id DESC',[$sw,$L,$dem])->fetchAll()as$r){
  $z=json_decode($r['z'],true);$oLu=f_lit($r['o']);$mLu=f_lit($r['m']);
  if(!is_array($z)||!is_string($oLu)||!is_string($mLu)||strlen($oLu)!==$L||strlen($mLu)!==$L)
   return ['non'=>'Réglage appris incomplet ou illisible'];
  $a=m_appliquer($oLu,$mLu,$z,$r['sw'],$b);
  if(!isset($a['out'])){$non='SW trouvé, mais '.$a['non'];continue;}
  $t=['out'=>$a['out'],'rap'=>['src'=>'Réglages appris','fichier'=>$r['voiture'],'origine'=>'','r'=>(int)$r['id'],'n'=>(int)$r['n'],'z'=>count($z),'sur'=>r_coupe($r)||$r['pause']?0:1,'pz'=>(int)$r['pause'],'ec'=>$a['ecart'],'route'=>$r['modele']?0:1]];
  if(!$t['rap']['sur']){$doute??=$t;continue;}
  $surs[hash('sha256',$a['out'])]=true;
  if(count($surs)>1)return ['non'=>'Plusieurs résultats différents pour la même demande. Contrôle atelier requis.'];
  if(!$premier||$b===$oLu)$premier=$t;
 }
 unset($oLu,$mLu,$a,$t);
 $off=0;$bloq=0;$flou=0;
 $shaClient=hash('sha256',$b);
 foreach(q('SELECT * FROM b WHERE sw=? AND taille=? AND genre="modifie" ORDER BY pause,id',[$sw,$L])->fetchAll()as$s){$k=ap_dem($s);if($k==='off'){$off++;continue;}if($k===''){$flou++;continue;}if(!sg_meme_demande($k,$dem))continue;if(!ap_droit($s)){$bloq++;continue;}
  try{$p=ap_paire($s);}catch(Throwable $err){return['non'=>'Comparaison de la paire impossible, contrôle atelier nécessaire'];}if(isset($p['non'])){$non??='stage trouvé, mais '.$p['non'];continue;}$o=q('SELECT * FROM b WHERE id=?',[$p['o']])->fetch();if(!$o)continue;try{$x=b_lit($o);$m=b_lit($s);}catch(Throwable $err){return['non'=>'Paire illisible en Biblio, contrôle atelier nécessaire'];}
  if(!is_string($x)||!is_string($m)||strlen($x)!==$L||strlen($m)!==$L||
     !hash_equals((string)$o['sha'],hash('sha256',$x))||!hash_equals((string)$s['sha'],hash('sha256',$m)))
   return['non'=>'Taille ou empreinte SHA-256 incorrecte en Biblio, contrôle atelier nécessaire'];
  $e=m_apprendre($x,$m);if(isset($e['err']))continue;
  $a=m_appliquer($x,$m,$e['z'],$sw,$b);if(!isset($a['out'])){$non='SW trouvé, mais '.$a['non'];continue;}
  $t=['out'=>$a['out'],'rap'=>['src'=>'Biblio','fichier'=>$s['nom'],'origine'=>$o['nom'],'b'=>(int)$s['id'],'oi'=>(int)$o['id'],'n'=>$e['n'],'z'=>count($e['z']),'sur'=>$p['sur']&&!$s['pause']?1:0,'pz'=>(int)$s['pause'],'cp'=>$p['cp']??0,'ec'=>$a['ecart'],'route'=>empty($s['essaye'])?0:1]];if(!$t['rap']['sur']){$doute??=$t;continue;}
  // Ne garder qu’un seul résultat en mémoire. Deux sorties distinctes imposent une validation.
  $surs[hash('sha256',$a['out'])]=true;
  if(!$premier||$shaClient===$o['sha'])$premier=$t;
  if(count($surs)>1)break;}
 if($surs){$t=$premier;if(count($surs)>1){$t['rap']['sur']=0;$t['rap']['plus']=count($surs);}return$t;}
 if($doute)return$doute;if($non)return['non'=>$non];
 if($bloq)return['non'=>noms($dem).' trouvé pour ce SW, mais la case « J’ai le droit de donner ce réglage à mes clients » n’est pas cochée dans Ma Biblio'];
 if($off)return['non'=>'Combinaison exacte non trouvée en Biblio : au moins un fichier de ce SW est classé OFF et exclu de l’envoi automatique'];
 if($flou)return['non'=>'un fichier modifié de ce SW existe, mais son nom ne dit pas quel stage c’est'];
 if(q('SELECT 1 FROM b WHERE sw=? AND taille=? LIMIT 1',[$sw,$L])->fetch())return['non'=>'Combinaison exacte non trouvée en Biblio : SW connu, mais pas de '.noms($dem)];
 if(q('SELECT 1 FROM b WHERE sw=? LIMIT 1',[$sw])->fetch()||q('SELECT 1 FROM r WHERE sw=? LIMIT 1',[$sw])->fetch())return['non'=>'Taille différente : SW connu, mais pas avec cette taille de fichier'];
 $v=m_ident($b)['ecu'];return['non'=>'SW inconnu : absent de la Biblio'.($v!==''&&q('SELECT 1 FROM b WHERE ecu=? LIMIT 1',[$v])->fetch()?' (calculateur '.$v.' connu, mais avec d’autres SW)':'')];
}
function ap_note($id,$x){q('UPDATE d SET ap=? WHERE id=?',[json_encode($x,JSON_UNESCAPED_UNICODE),$id]);}
// Traite un ticket qui vient d’arriver, ou que l’atelier relance. Rend 'livre', 'pret' (à valider) ou 'manuel'
// Journal : chaque décision en français, étape par étape. Une erreur technique est écrite elle aussi, jamais avalée
$db->exec('CREATE TABLE IF NOT EXISTS jn(id INTEGER PRIMARY KEY,d INTEGER,le INTEGER,e TEXT,ok INTEGER,t TEXT)');
function jn($id,$e,$ok,$t){q('INSERT INTO jn(d,le,e,ok,t)VALUES(?,?,?,?,?)',[$id,time(),$e,$ok,mb_substr($t,0,500)]);}
function ap_traite($d,$b){if(isset(STK[$d['presta']]))return ap_traite2($d,$b);$id=(int)$d['id'];$i=vr_id($b);$l=fn($a)=>$a?implode(' + ',$a):'non écrit dans le fichier';
 jn($id,'Réception',1,'Fichier reçu : '.number_format(strlen($b),0,',',' ').' octets. Demande : '.noms($d['presta']).'.');jn($id,'Lecture',$i['sw']!==''&&count($i['ecu'])===1?1:0,'Calculateur '.($i['ecu']?$l($i['ecu']):'non reconnu').', SW '.($i['sw']?:'introuvable').', calibration '.$l($i['up']).', HW '.$l($i['hw']).'.');
 try{$r=ap_traite2($d,$b);}catch(Throwable$e){error_log('OPM moteur, dossier '.$id.' : '.$e->getMessage().' '.basename($e->getFile()).':'.$e->getLine());global $db;if($db->inTransaction())$db->rollBack();$t='erreur technique du site : '.$e->getMessage();q('UPDATE d SET raison=? WHERE id=? AND etat="atelier"',[$t,$id]);ap_note($id,['e'=>'manuel','non'=>$t,'le'=>time()]);jn($id,'Décision',0,'MANUEL. '.ucfirst($t));return['manuel',null];}
 $x=q('SELECT * FROM d WHERE id=?',[$id])->fetch();$a=ap_lu($x);if(!empty($a['fichier']))jn($id,'Recherche',1,'Réglage trouvé : '.b_nom($a['fichier']).(!empty($a['origine'])?'. Son original : '.b_nom($a['origine']):'').'. '.(!empty($a['ec'])?'Même logiciel, autre lecture : '.$a['ec'].' octets différents.':'Lecture identique à l’original (même empreinte SHA-256).'));elseif(!empty($a['non']))jn($id,'Recherche',0,ucfirst($a['non']).'.');
 if(!empty($a['pv']))jn($id,'Contrôle',1,$a['pv'].'.');foreach($a['vr']??[]as$v)jn($id,'Contrôle',0,$v.'.');
 jn($id,'Décision',$r[0]==='livre'?1:0,$r[0]==='livre'?'AUTOMATIQUE. Fichier livré, '.($x['prix']?$x['prix'].' crédits débités.':'aucun crédit à débiter.'):($r[0]==='pret'?'À VALIDER. Le fichier est préparé, il attend ton accord. ':'MANUEL. ').ucfirst((string)$x['raison']).($r[0]!=='livre'&&!str_ends_with((string)$x['raison'],'.')?'.':''));return$r;}
function jn_bloc($id){$l=q('SELECT * FROM jn WHERE d=? ORDER BY id DESC LIMIT 24',[$id])->fetchAll();if(!$l)return'';$r='<details class="pli jn" open><summary><b>Journal de la décision</b><small>toi seul le vois</small></summary><ol>';foreach(array_reverse($l)as$x)$r.='<li class="'.($x['ok']?'ok':'ko').'"><b>'.h($x['e']).'</b><span>'.h($x['t']).'</span><small>'.date('d/m H:i:s',$x['le']).'</small></li>';return$r.'</ol></details>';}
function ap_traite2($d,$b){global $C;$t0=microtime(true);if(!empty($d['rev'])||isset(STK[$d['presta']]))return['manuel',null]; // une révision n’est jamais renvoyée toute seule
 if(!empty($d['sha'])&&!hash_equals((string)$d['sha'],hash('sha256',$b))){
  $why='Empreinte différente du dépôt initial';
  q('UPDATE d SET raison=? WHERE id=? AND etat="atelier"',[$why,$d['id']]);
  ap_note($d['id'],['e'=>'manuel','non'=>$why,'le'=>time()]);return ['manuel',null];
 }
 $man=($d['flux']??'')==='manuel'; // choisi « sur mesure » : rien ne part sans l’atelier
 if($d['presta']==='ck'&&!$man){[$x,$t]=auto_essaie($d,$b);if($x!==null&&livre($d,$x,'Moteur',$t,1)){ap_note($d['id'],['e'=>'ck','le'=>time()]);return['livre',$x];}q('UPDATE d SET raison=? WHERE id=?',[$t,$d['id']]);ap_note($d['id'],['e'=>'manuel','non'=>$t,'le'=>time()]);return['manuel',null];}
 $demRep=op_demande($d['presta']);
 $non=null;
 if(!is_string($b)||strlen($b)<262144||strlen($b)%1024||strspn($b,"\x00\xff")===strlen($b)){
  $non='Lecture potentiellement incomplète ou de format inhabituel. Contrôle atelier requis.';
  $r=['non'=>$non];
 }elseif($demRep!==''){
  $r=op_reparation($d,$b,$demRep);
  $non=$r['non']??null;
  if(!$man&&!empty($r['absente'])&&($fx=fx_essaie($d,$b)))return $fx;
 }else{
  [,$non]=auto_essaie($d,$b);
  $r=$non===null?ap_cherche($d,$b):['non'=>$non];
 }
 if(!$man&&$non===null&&isset($r['non'])&&preg_match('/^(SW inconnu|Combinaison exacte non trouvée)/u',$r['non'])&&($fx=fx_essaie($d,$b)))return$fx;
 if(isset($r['out'])&&(!is_string($r['out'])||strlen($r['out'])!==strlen($b)))$r=['non'=>'Taille de sortie incorrecte'];
 if(isset($r['out'])){$e=ing_controle($b,$r['out']);if($e['stop'])$r=['non'=>'contrôle du fichier patché : '.$e['stop']];}
 if(isset($r['out'])){$so=vr_source($r['rap']);$v=$so?verrou($b,$so[0],$so[1],$d):['stop'=>['Fiche de la Biblio introuvable'],'doute'=>[],'s'=>null];if($v['stop'])$r=['non'=>vr_phrase($v['stop']),'vr'=>$v['stop'],'vrs'=>$v['s']];else{
  $r['rap']['match']=ap_match_type($b,$so[0],$v);
  if($r['rap']['match']==='Suggestion proche')$v['doute'][]='Correspondance exacte non établie';
  $r['rap']['vrs']=$v['s'];if(!empty($v['preuve']))$r['rap']['pv']=$v['preuve'];if($v['doute']){$r['rap']['sur']=0;$r['rap']['vr']=$v['doute'];}}}
 if(isset($r['out'])&&!$r['rap']['sur']&&empty($r['rap']['vr']))$r['rap']['vr']=[!empty($r['rap']['pz'])?'Automatique mis en pause par toi sur ce réglage':(!empty($r['rap']['plus'])?'Plusieurs versions de ce réglage en Biblio':(!empty($r['rap']['cp'])?'Ce stage efface des blocs':'L’original retrouvé vient d’une autre lecture du même SW'))];
 if(isset($r['out'])){[$hc,$ht]=hw_controle($d,$r['rap']);if($hc==='diff')$r=['non'=>$ht];elseif($hc==='voir'){$r['rap']['sur']=0;$r['rap']['hwn']=$ht;}}
 if($man&&isset($r['non']))$r['non']='demande sur mesure. '.ucfirst($r['non']);
 if(isset($r['non'])){q('UPDATE d SET raison=? WHERE id=?',[$r['non'],$d['id']]);ap_note($d['id'],['e'=>'manuel','non'=>$r['non'],'le'=>time()]+array_intersect_key($r,['vr'=>1,'vrs'=>1]));return['manuel',null];}
 [$out,$ck]=livre_ck($d,$r['out']);$rap=$r['rap']+['ck'=>$ck,'sw'=>$d['sw'],'le'=>time(),'ms'=>(int)round((microtime(true)-$t0)*1000)];
 if(!empty($rap['rep'])&&$ck!=='Corrigé'){
  $rap['sur']=0;$rap['vr'][]='Checksum de la réparation non vérifié.';
 }
 if($out!==$r['out']){
  $out=$r['out'];$rap['ck']='À contrôler';$rap['sur']=0;$rap['vr'][]='Une correction de checksum changerait le fichier. Contrôle atelier requis.';
 }
 $autoRep=!empty($rap['rep'])&&$demRep!==''&&$ck==='Corrigé'&&in_array($rap['match'],['Match exact SHA-256','Match exact HW+SW'],true);
 if(!$man&&($autoRep||ap_mode($d['presta'])==='auto')&&$rap['sur']&&empty($rap['vr'])){$GLOBALS['VR_OK']=$d['id'].'|'.hash('sha256',$r['out']);if(livre($d,$r['out'],'Moteur',ap_message($d),1)){ap_note($d['id'],['e'=>'livre','mode'=>'auto']+$rap);return['livre',$out];}return['manuel',null];}
 if(!empty($d['propose']))@unlink($C['donnees'].'/f/'.$d['propose']);
 $w=!empty($rap['pz'])?'automatique en pause sur ce réglage : le fichier est préparé, il attend ta validation':(!empty($rap['vr'])?vr_phrase($rap['vr']):($man?'demande sur mesure : un fichier est préparé, il attend ta validation':(!empty($rap['hwn'])?$rap['hwn']:($rap['sur']?'auto-patch prêt, il attend ta validation':'auto-patch prêt, mais à regarder avant d’envoyer'))));
 q('UPDATE d SET propose=?,propose_j=NULL,raison=? WHERE id=?',[f_ecrit($out),$w,$d['id']]);ap_note($d['id'],['e'=>'pret']+$rap);return['pret',null];
}
function ap_message($d){return'Votre fichier est prêt. Logiciel '.$d['sw'].' reconnu, '.noms($d['presta']).' appliqué.';}
function ap_lu($d){return json_decode((string)($d['ap']??''),true)?:[];}
// Ce qui peut partir tout de suite pour ce logiciel et cette taille, montré au client dès le dépôt
function ap_dispo($sw,$L,$hw=null){$r=$h=[];if($sw==='')return$r;$hv=$hw===null||!hw_strict()?fn($t,$i)=>vr_pret($t,$i):function($t,$i)use($hw){if(getenv('FS_TEST_VR'))return$hw!==''&&in_array($hw,hw_lus($t,$i),true);$f=vr_fiche($t,$i);return$f&&vr_pret($t,$i)&&$f['hw']===($hw!==''?[$hw]:[]);};r_coupes();foreach(q('SELECT id,presta FROM r WHERE sw=? AND taille=? AND derive=0 AND coupe=0 AND pause=0',[$sw,$L])as$x)if($hv('r',$x['id']))$r[$x['presta']]=1;foreach(q('SELECT * FROM b WHERE sw=? AND taille=? AND genre="modifie"',[$sw,$L])->fetchAll()as$x){if(!ap_valide(ap_dem($x))||!ap_droit($x)||$x['pause'])continue;$p=ap_paire($x);if(!empty($p['sur'])&&$hv('b',$x['id']))$h[ap_dem($x)][$p['h']??'']=1;}foreach($h as$k=>$x)if(count($x)===1)$r[$k]=1;return array_values(array_filter(array_keys($r),fn($k)=>ap_valide($k)&&ap_mode($k)==='auto'));}
// Tickets en attente, relancés quand la biblio change
function ap_relance(){$n=['livre'=>0,'pret'=>0];foreach(q('SELECT * FROM d WHERE etat="atelier" AND presta!="ck" ORDER BY id LIMIT 30')->fetchAll()as$d){if((ap_lu($d)['e']??'')==='pret')continue;[$e]=ap_traite($d,f_lit($d['origine']));if(isset($n[$e]))$n[$e]++;}return$n;}
// Ticket d’essai : l’original de la paire est déposé comme le ferait un client, gratuitement, sur le compte de l’atelier
function ap_essai($b,$nom,$dem,$moi){$i=m_ident($b);$o=f_ecrit($b);q('INSERT INTO d(urgent,ouvert,type,ref,u,voiture,outil,lecture,presta,remarque,prix,etat,nom,ecu,hw,sw,origine,cree)VALUES(0,1,"auto","ESSAI",?,?,"Essai","",?,"",0,"atelier",?,?,?,?,?,?)',[$moi['id'],mb_substr('Essai, '.preg_replace('/\.bin$/i','',$nom),0,140),$dem,mb_substr($nom,0,120),$i['ecu'],$i['hw'],$i['sw'],$o,time()]);$id=(int)$GLOBALS['db']->lastInsertId();ap_traite(q('SELECT * FROM d WHERE id=?',[$id])->fetch(),$b);return$id;}
// Rapport montré à l’atelier sur chaque ticket
// Checksum, tel que le client doit le lire sur sa livraison
function ck_etat($d){$a=ap_lu($d);$c=array_key_exists('ck',$a)?(string)$a['ck']:(($a['e']??'')==='ck'?'Corrigé':'');$o=trim((string)$d['outil']);$o=$o===''||$o==='Autre'||$o==='Base OPM'||$o==='Essai'?'Flex, AutoTuner, KESS3…':$o;if(in_array($c,['Corrigé','Déjà juste','OK'],true))return[1,'Checksum OK','Calculé par l’atelier. Laissez votre outil le confirmer à l’écriture.'];return[0,'Checksum à corriger à l’écriture','Par votre outil ('.$o.'). N’écrivez pas le fichier s’il ne le corrige pas.'];}
function ap_bloc($d){$a=ap_lu($d);if(!$a||$a['e']==='stock')return'';$l=[];$e=$a['e'];$rep=$d['etat']==='atelier';
 if($e==='ck')[$t,$c]=['Traité par : checksum automatique','ok'];
 elseif($e==='manuel')[$t,$c]=[$rep?'Resté en manuel':'Traité à la main','inconnu'];
 elseif($e==='pret')[$t,$c]=['Auto-patch SW : prêt, à valider',$a['sur']?'origine':'inconnu'];
 else[$t,$c]=['Traité par : auto-patch SW','origine'];
 if($e==='manuel')$l['Pourquoi']=$a['non'];elseif($e!=='ck'){$l['SW']=$a['sw'];$l['Fichier source']=b_nom($a['fichier']);if($a['origine']!=='')$l['Son original']=b_nom($a['origine']);$l['Changements']=number_format($a['n'],0,',',' ').' octets dans '.$a['z'].' zones';$l['Checksum']=$a['ck']==='Corrigé'?'corrigé par le site, l’outil doit le confirmer':'à corriger par l’outil de lecture/écriture';$l['Essai sur route']=$a['route']?'oui, tu l’as noté':'pas noté';if($e==='livre')$l['Envoi']=$a['mode']==='auto'?'livraison instantanée':'validé par toi';if(!empty($a['hwn']))$l['Hardware']=$a['hwn'];if(!$a['sur']&&(empty($a['hwn'])||!empty($a['plus'])||!empty($a['cp'])))$l['À regarder']=(!empty($a['plus'])?'tu as '.$a['plus'].' versions différentes de ce réglage pour ce SW. Ouvre Ma Biblio, cherche ce SW, et décoche « J’ai le droit » sur celles à ne pas donner':(empty($a['cp'])?'l’original retrouvé vient d’une autre lecture du même SW':'ce stage efface '.$a['cp'].' bloc'.($a['cp']>1?'s':'').' : vérifie que ce n’est pas une suppression')).'. Jamais envoyé tout seul.';}
 if($e!=='ck')$l['Correspondance']=$a['match']??($e==='manuel'?'Aucune paire validée':'Non enregistrée sur ce dossier');
 $l=['Mode de traitement'=>$e==='manuel'?'Manuel':($e==='ck'?'Checksum automatique':'Auto-patch SW')]+$l;if($d['livre'])$l['Temps de traitement']=(isset($a['ms'])?'patch fait en '.str_replace('.',',',(string)round($a['ms']/1000,1)).' s, ':'').'livré '.($d['livre']-$d['cree']<60?max(0,$d['livre']-$d['cree']).' s':attente($d['livre']-$d['cree'])).' après le dépôt';
 $h='<div class="bx tch '.$c.'"><h2 class="m">'.$t.'</h2>';if($l){$h.='<dl class="apl">';foreach($l as$k=>$v)$h.='<div><dt>'.$k.'</dt><dd>'.h($v).'</dd></div>';$h.='</dl>';}
 $f=fn($x,$y,$g='')=>'<form method="post">'.jeton().'<input type="hidden" name="a" value="'.$x.'"><input type="hidden" name="id" value="'.$d['id'].'"><button class="btn'.$g.'">'.$y.'</button></form>';
 if($rep&&$e==='pret'&&$d['propose'])$h.='<div class="acts">'.(!empty($a['vr'])?'<form method="post" class="vrv">'.jeton().'<input type="hidden" name="a" value="apvalider"><input type="hidden" name="id" value="'.$d['id'].'"><label class="ck"><input type="checkbox" name="controle" value="1" required><span>J’ai vérifié moi-même le calculateur, le HW et le SW.</span></label><button class="btn">Valider et livrer</button></form>':$f('apvalider','Valider et livrer')).'<a class="btn g" href="?p=telecharger&amp;f=propose&amp;id='.$d['id'].'">Télécharger pour contrôler</a></div>';
 elseif($rep&&$e==='manuel'&&$d['presta']!=='ck'&&!$d['rev']&&!isset(STK[$d['presta']]))$h.='<div class="acts">'.$f('aprelance','Chercher à nouveau dans la biblio',' g s').'</div>';
 elseif($d['etat']==='pret'&&$d['rendu']&&$e==='manuel'&&empty($a['biblio'])&&ap_apprenable($d['presta']))$h.='<div class="acts">'.$f('apbiblio','Enregistrer cette réponse en Biblio',' g s').'</div><p class="nt">Seulement si ce réglage est à toi. La prochaine fois, ce SW sera fait tout seul.</p>';
 if($rep&&in_array($e,['pret','manuel'],true)&&($d['hw']===''||$d['hw']===null||!empty($d['hw_c'])))$h.='<form method="post" class="hwf">'.jeton().'<input type="hidden" name="a" value="hwdossier"><input type="hidden" name="id" value="'.$d['id'].'"><label class="fl">Hardware du calculateur<input name="hw" maxlength="40" value="'.h($d['hw']).'" placeholder="Ligne HW de l’outil" required></label><button class="btn g s">Enregistrer et relancer</button></form>';
 return$h.'</div>';}
function ap_apprenable($p){global $P;foreach(explode(',',$p)as$k)if(empty($P[$k][4]))return false;return true;}
// Les stages de la biblio, avec leur état
// Réglages en double : même SW, même taille, même demande, mais des valeurs différentes
function ap_doubles($L){$g=[];foreach($L as$s)if(ap_etat($s)[0]==='ok')$g[$s['sw'].'|'.$s['taille'].'|'.ap_dem($s)][json_decode($s['paire'],true)['h']??'']=1;return array_filter(array_map('count',$g),fn($n)=>$n>1);}
function ap_cle_double($s){return$s['sw'].'|'.$s['taille'].'|'.ap_dem($s);}
// Point sur la Biblio : combien par réglage et par état, et ce qui manque
function ap_point(){ap_range_cat();$L=q('SELECT * FROM b WHERE genre="modifie" ORDER BY marque,ecu,sw,nom')->fetchAll();$db2=ap_doubles($L);$c=[];$t=[];$m=[];foreach($L as$s){$k=ap_dem($s);$n=$k==='off'?'Avec suppression (OFF)':($k===''?'À vérifier : réglage inconnu':ap_nom($k));[$e,$x]=ap_etat($s);$st=$k===''||$k==='off'?'bloq':($e==='ok'?(isset($db2[ap_cle_double($s)])?'doute':'ok'):($e==='bloq'||$e==='doute'?$e:'non'));$c[$n]??=['ok'=>0,'doute'=>0,'bloq'=>0,'non'=>0];$c[$n][$st]++;if($st==='non'){$x=preg_replace('/\d+ blocs?/','des blocs',preg_replace('/ : [\d.]+ % du fichier/','',$x));$t[$x]=($t[$x]??0)+1;if(str_starts_with($x,'Aucun original'))$m[$s['sw'].'|'.$s['taille']][]=$s;}}uasort($c,fn($a,$b)=>array_sum($b)<=>array_sum($a));arsort($t);return[$c,$t,$m];}
function ap_etat($s){$k=ap_dem($s);if($k==='off')return['non','Étiquette OFF : jamais envoyé'];if($k==='')return['non','À vérifier : on ne sait pas quel stage c’est'];if($s['sw']==='')return['non','SW non lisible'];$p=json_decode((string)$s['paire'],true);if(!$p)return['att','À vérifier'];if(isset($p['non']))return['non',ucfirst($p['non'])];if(!ap_droit($s))return['bloq','Paire trouvée, à autoriser'];if(!isset(AP_DEM[$k]))return['doute','Avec une option : toujours fait à la main'];if($p['sur']&&$s['pause'])return['doute','Automatique en pause : il attend ta validation'];return$p['sur']?['ok','Paire prête, sous réserve du mode auto et des contrôles du dossier']:['doute','Prêt, mais toujours à valider'];}
// Ce que je sais déjà d’un fichier au réglage inconnu, pour aider à choisir. Rend [texte, peut partir]
function ap_indice($s){if($s['sw']==='')return['SW non lisible : il ne pourra pas partir tout seul',0];$p=json_decode((string)$s['paire'],true);if(!$p||(!isset($p['o'])&&($p['non']??'')==='pas concerné'))return['Pas encore comparé',0];if(isset($p['non']))return[ucfirst($p['non']),0];if($p['n']<=64)return['Presque identique à l’original ('.$p['n'].' octets) : sûrement pas un stage',0];if(!ap_droit($s))return['Vient d’un autre service : reste bloqué',0];if($p['cp'])return['Original trouvé, mais un bloc est effacé : il restera à valider par toi',0];return$p['sur']?['Original trouvé : il partira tout seul dès que tu choisis',1]:['Original trouvé, paire à confirmer ensuite',1];}
function ap_confirmer(){return array_values(array_filter(q('SELECT * FROM b WHERE genre="modifie" AND cat="pur" ORDER BY marque,nom')->fetchAll(),fn($s)=>ap_etat($s)[0]==='doute'&&!(json_decode((string)$s['paire'],true)['cp']??0)));}
