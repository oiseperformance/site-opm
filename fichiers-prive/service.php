<?php // Horaires de l’atelier, délai annoncé et couverture du catalogue. Une API externe (gains, checksum) se branche ici ou dans catalogue().
const JOURS=[1=>'Lundi','Mardi','Mercredi','Jeudi','Vendredi','Samedi','Dimanche'];
function horaires(){global $C;$h=etat_site()['h']??null;return is_array($h)?$h:$C['horaires'];}
function atelier_ligne($n=null){$n??=time();$e=etat_site();if($e['mode']==='conges'&&date('Y-m-d',$n)<$e['fin'])return false;$h=horaires()[(int)date('N',$n)]??null;return$h&&date('H:i',$n)>=$h[0]&&date('H:i',$n)<$h[1];}
// Délai : la vraie moyenne dès 5 fichiers faits à la main en 60 jours, sinon l’objectif écrit dans les Réglages
function delai_manuel(){$x=q('SELECT COUNT(*) n,AVG(d.livre-d.cree) m FROM d JOIN u ON u.id=d.u WHERE u.admin=0 AND d.auto=0 AND d.rev=0 AND d.livre>0 AND d.cree>?',[time()-5184000])->fetch();return$x['n']>=5?['Temps moyen des demandes manuelles',attente((int)$x['m'])]:['Demandes manuelles, objectif',(etat_site()['delai']??'')?:'20 à 40 min en horaires ouvrés'];}
function bandeau(){$o=atelier_ligne();[$a,$b]=delai_manuel();return'<div class="sla"><span class="ouv'.($o?' on1':'').'">'.($o?'Atelier EN LIGNE':'Atelier HORS LIGNE').'</span><span><small>'.$a.'</small> <b>'.h($b).'</b></span><span class="ec">⚡ Livraison instantanée 24h/24 et 7j/7</span></div>';}
// Motorisations du catalogue pour lesquelles un réglage part tout seul. Gardé 10 minutes.
function couverture(){static $r;if($r!==null)return$r;global $C;$f=$C['donnees'].'/couverture.json';if(is_file($f)&&time()-filemtime($f)<600)return$r=json_decode((string)file_get_contents($f),true)?:[];
 $r=[];$ix=[];$ok=fn($p)=>ap_valide($p)&&ap_mode($p)==='auto';foreach(catalogue()as$ma=>$l)foreach($l as$mo=>$m)foreach($m as$x)$ix[$ma.' '.preg_replace('/ \(.*\)/','',$mo).' '.$x[0]][]=$ma.'|'.$mo.'|'.$x[0];
 foreach(q('SELECT DISTINCT voiture,presta FROM r WHERE derive=0 AND sw!=""')as$x)if($ok($x['presta']))foreach($ix[$x['voiture']]??[]as$k)$r[$k]=1;
 $L=q('SELECT * FROM b WHERE genre="modifie" AND sw!=""')->fetchAll();$db2=ap_doubles($L);$pl=fn($t)=>preg_replace('/[^a-z0-9]+/','',mb_strtolower(strtr($t,['ë'=>'e','é'=>'e','è'=>'e','Š'=>'s','š'=>'s'])));
 foreach($L as$s){if(ap_etat($s)[0]!=='ok'||isset($db2[ap_cle_double($s)])||!$ok(ap_dem($s)))continue;if(!preg_match('/([A-Za-z-]+)_([A-Za-z0-9-]+)_((?:19|20)\d\d)_(.*?)_(\d{2,3})_hp/',$s['nom'],$m))continue;preg_match('/(\d\.\d)/',$m[4],$cy);
  foreach(catalogue()as$ma=>$l)if($pl($ma)===$pl($m[1]))foreach($l as$mo=>$e){if(!str_starts_with($pl($mo),$pl($m[2])))continue;if(preg_match('/(\d{4})(?:-(\d{4}))?\)/',$mo,$a)&&((int)$m[3]<(int)$a[1]-1||(int)$m[3]>(int)($a[2]??2100)+1))continue;foreach($e as$x)if(abs($x[2]-(int)$m[5])<=2&&(!$cy||!preg_match('/\d\.\d/',$x[0],$c2)||$c2[0]===$cy[1]))$r[$ma.'|'.$mo.'|'.$x[0]]=1;}}
 @file_put_contents($f,json_encode($r,JSON_UNESCAPED_UNICODE),LOCK_EX);return$r;}
