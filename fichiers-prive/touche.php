<?php // Le fichier envoyé a-t-il déjà été modifié ? Trois réponses : touche, origine, inconnu. Jamais de certitude sans preuve.
function touche_ck($b){ // zones de contrôle fausses, parmi celles que l'on sait calculer
 if($L=k_md($b)){$t=$f=0;foreach($L as$z){$v=k_mv($b,$z);if($v===null)continue;$t++;if(!k_mj($b,$z))$f++;}return[$t,$f];}
 // Une zone qui ne correspond à aucun calcul connu, alors qu'elle le devrait pour ce calculateur, est une zone fausse
 $E=K_SU[preg_replace('/[^A-Z0-9.]/','',m_ident($b)['ecu'])]??[];$t=$f=0;foreach(k_zones($b)as$z){if($z[0]<0)continue;if($z[2]!=='')$t++;elseif(isset($E[$z[5]])){$t++;$f++;}}return[$t,$f];}
// Compare aux réglages connus du même logiciel : aux endroits qu'un stage change, le fichier a-t-il les valeurs d'origine ou celles du stage ?
function touche_base($b,$sw,$nom=true){$L=strlen($b);$r=null;foreach(q('SELECT voiture,presta,z,o,m,sw FROM r WHERE sw=? AND taille=? ORDER BY id DESC LIMIT 30',[$sw,$L])->fetchAll()as$x){$o=f_lit($x['o']);if(strlen($o)!==$L)continue;if(!preg_match('/^(?:1037|10SW)/',$sw)){$p=0;for($j=1;$j<200;$j++){$c=intdiv($L,200)*$j;if(substr($o,$c,64)===substr($b,$c,64))$p++;}if($p<190)continue;}$m=f_lit($x['m']);$n=$io=$im=0;foreach(json_decode($x['z'],true)?:[]as[$i,$e]){if($e-$i<=4)continue;$A=substr($o,$i,$e-$i);$M=substr($m,$i,$e-$i);$B=substr($b,$i,$e-$i);for($j=0,$k=strlen($A);$j<$k;$j++)if($A[$j]!==$M[$j]){$n++;if($B[$j]===$A[$j])$io++;elseif($B[$j]===$M[$j])$im++;}if($n>60000)break;}
  if($n<20)continue;if($im/$n>.8)return['touche',$x];if($io/$n>.995){$r=['origine',$x];continue;}if($io/$n<.97)$r??=['autre',$x];}return$r;}
// Compare aux lectures d'origine déjà vues, bloc par bloc. Deux voitures au même logiciel ne diffèrent que d'un ou deux blocs. Rend le nombre de blocs différents, ou null
function touche_emp($b,$sw){static $E=null;if($sw==='')return null;$E??=json_decode((string)@file_get_contents(__DIR__.'/empreintes.json'),true)?:[];$L=$E[$sw.'|'.strlen($b)]??null;if(!$L)return null;$e='';for($i=0,$n=strlen($b);$i<$n;$i+=4096)$e.=hash('crc32b',substr($b,$i,4096),true);$m=PHP_INT_MAX;
 foreach($L as$h){$h=base64_decode($h);$x=0;for($i=0,$n=strlen($e);$i<$n;$i+=4)if(substr($e,$i,4)!==substr($h,$i,4))$x++;$m=min($m,$x);}return$m;}
function touche($b,$sw){[$t,$f]=touche_ck($b);$k=touche_base($b,$sw);$g=touche_emp($b,$sw);$pr=b_proche($b,$sw);if($pr&&$pr[1]<=2&&$pr[0]['genre']==='modifie')return['e'=>'touche','t'=>'C’est le même fichier que « '.b_nom($pr[0]).' » dans ta base, rangé comme modifié.'];if($pr&&$pr[0]['genre']!=='modifie'&&($g===null||$pr[1]<$g))$g=$pr[1];
 if($k&&$k[0]==='touche')return['e'=>'touche','t'=>'Ce fichier contient déjà un réglage que je connais : '.noms($k[1]['presta']).'.'];
 if($f)return['e'=>'touche','t'=>'Le checksum est faux sur '.$f.' zone'.($f>1?'s':'').' sur '.$t.' : ce fichier a été modifié, ou la lecture est abîmée.'];
 if($k&&$k[0]==='autre')return['e'=>'touche','t'=>'Les cartographies ne sont pas celles d’origine pour ce logiciel : un autre réglage est sûrement déjà dedans.'];
 if($g!==null&&$g>2)return['e'=>'touche','t'=>'Ce fichier diffère de la lecture d’origine du même logiciel à '.$g.' endroits : il a sûrement déjà été modifié.'];
 if($g!==null)return['e'=>'origine','t'=>'Il est pareil que la lecture d’origine du même logiciel dans ta base.'];
 if($k)return['e'=>'origine','t'=>'Les cartographies que je connais pour ce logiciel sont d’origine.'];
 return['e'=>'inconnu','t'=>($t?'Le checksum est juste, mais je':'Je').' n’ai pas l’original de ce logiciel pour comparer. Demande au client si la voiture a déjà été reprogrammée.'];}
if(isset($db)&&!in_array('touche',array_column($db->query('PRAGMA table_info(d)')->fetchAll(),'name'),true))$db->exec('ALTER TABLE d ADD COLUMN touche TEXT DEFAULT ""');
// Verdict d'un dossier, gardé une fois trouvé. « Inconnu » est recalculé : la base grandit
function d_touche($d,$b=null){$v=json_decode((string)($d['touche']??''),true);if($v&&$v['e']!=='inconnu')return$v;$b??=f_lit($d['origine']);$v=touche($b,(string)$d['sw']);q('UPDATE d SET touche=? WHERE id=?',[json_encode($v,JSON_UNESCAPED_UNICODE),$d['id']]);return$v;}
