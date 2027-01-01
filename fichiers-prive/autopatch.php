<?php // Auto-patch par SW : même logiciel, même taille, même demande, et une vraie paire origine + stage de la biblio. Sinon, rien ne part tout seul.
foreach(['b'=>['dem'=>'TEXT','droit'=>'INTEGER','paire'=>'TEXT'],'d'=>['ap'=>'TEXT DEFAULT ""'],'r'=>['derive'=>'INTEGER DEFAULT 0']]as$t=>$l){$x=array_column($db->query('PRAGMA table_info('.$t.')')->fetchAll(),'name');foreach($l as$k=>$v)if(!in_array($k,$x,true))$db->exec('ALTER TABLE '.$t.' ADD COLUMN '.$k.' '.$v);}
$db->exec('CREATE INDEX IF NOT EXISTS b_sw ON b(sw,taille)');
const AP_DEM=['s1'=>'Stage 1','s2'=>'Stage 2','e85'=>'Éthanol','s1,e85'=>'Stage 1 + éthanol','s2,e85'=>'Stage 2 + éthanol','ec'=>'Éco'];

// Interrupteur : « manuel » (l’atelier valide) ou « auto » (livraison instantanée). Au moindre doute, manuel.
function ap_fichier(){global $C;return$C['donnees'].'/autopatch.json';}
function ap_mode(){$f=ap_fichier();$x=is_file($f)?json_decode((string)file_get_contents($f),true):null;return($x['mode']??'')==='auto'?'auto':'manuel';}
function ap_regle($m){file_put_contents(ap_fichier(),json_encode(['mode'=>$m==='auto'?'auto':'manuel','le'=>time()]),LOCK_EX);}

// Ce que le nom annonce : 'off' (suppression), 's1', 's1,e85'… ou '' si ce n’est pas clair
function ap_demande($nom){
 $t=' '.mb_strtolower(strtr($nom,['É'=>'e','é'=>'e','è'=>'e'])).' ';
 if(preg_match('/(?<![a-z])(?:dpf|fap|gpf|opf|egr|agr|scr|nox|urea|uree|tprot|dtc|vmax|immo|lambda|swirl|flaps?|evap|tva|maf|o2|decat|cata|cat|kat|off|delete|suppr\w*|pops?|bangs?|hard-?cut|hot-?start|launch)(?![a-z])|ad-?blue|(?:dpf|fap|egr|dtc|lambda|nox|immo|cat|stop|start)-?_?f?off|cat-kat|pop-?_?bang|[ _]p[0-3][0-9a-f]{3}(?![0-9a-f])/',$t))return'off';
 if(preg_match('/(?<![a-z])(?:tcu|dsg|dl\d{3}|dq\d{3})(?![a-z])/',$t))return'';
 $s='';if(preg_match_all('/(?:stage|stg|etape)[ _\-]*([0-9])?/',$t,$m)){$n=array_values(array_unique(array_filter($m[1],'strlen')));if(count($n)!==1||!in_array($n[0],['1','2'],true))return'';$s='s'.$n[0];}
 $e=preg_match('/e-?85|ethanol|flex-?_?fuel/',$t)?'e85':'';
 if(!$s&&!$e)return preg_match('/(?<![a-z])eco(?![a-z]|[ _]?pieces)/',$t)?'ec':'';
 return implode(',',array_filter([$s,$e]));
}
// Fichier venu d’un autre service de fichiers : pas servi aux clients tant que le patron n’a pas dit qu’il en a le droit
function ap_tiers($nom){return(bool)preg_match('/gamil[ _]?charki-|(?:^|[ ,])job_\d|-export\b|(?:^|[ ,])fp ?\(|(?:^|[ ,])fp[-_]|(?:^|[ ,])\d{6}_stage|(?:^|[ ,])(?:[a-z0-9]{5}-){4}[a-z0-9]{5}_|_chk_ok|reprog_fichier_service|_decrypted/i',$nom);}
function ap_dem($x){return$x['dem']!==null&&$x['dem']!==''?$x['dem']:ap_demande($x['nom']);}
function ap_droit($x){return$x['droit']!==null?(int)$x['droit']===1:!ap_tiers($x['nom']);}

// Deux noms de la même lecture : même date à la seconde, ou même nom une fois les mots du stage enlevés
function ap_cle($n){$n=mb_strtolower(preg_replace('/\.(bin|ori|fw|dtf|zip)\b/i','',$n));$n=preg_replace(['/^job_\d+-/','/gamil[ _]charki-/','/_decrypted/','/[-_ ]*(?:stg|stage)[ _]?\d(?:_?v\d)?/','/[-_ ]*(?:e85(?:[_ ](?:flex|conversion))?|flexfuel_e85_plus)(?:_v\d)?/','/ ?\(\d\)/','/[^a-z0-9]+/'],['','','','','','',''],$n);return$n;}
function ap_meme($a,$b){if(preg_match('/(?<!\d)20\d{12}(?!\d)/',$a,$x)&&preg_match('/(?<!\d)20\d{12}(?!\d)/',$b,$y))return$x[0]===$y[0];$a=ap_cle($a);$b=ap_cle($b);if(min(strlen($a),strlen($b))<14)return false;return$a===$b||str_ends_with($a,$b);}
function ap_vin($b){preg_match_all('/(?:WVW|WV[123G]|WAU|WUA|TRU|VSS|TMB|VF[1-9]|VR[137]|UU1|WB[ASYX]|WMW|WD[BDCF]|W1[KNV]|WF0|W0[LV]|VXK|ZFA|ZAR|ZCF|SAL|SAJ|YV1|VNK|SB1|SJN|VSK|KN[AE]|U5Y|KMH|TMA|NLH|WP[01])[A-HJ-NPR-Z0-9]{9}\d{5}/',$b,$m);$x=array_values(array_unique($m[0]));sort($x);return$x;}

// La paire d’un stage de la biblio : son original, et ce qui change entre les deux. Gardée en mémoire une fois trouvée.
function ap_paire($s,$neuf=false){
 $o=q('SELECT id,nom,f FROM b WHERE sw=? AND taille=? AND genre!="modifie" ORDER BY genre="origine" DESC,id LIMIT 40',[$s['sw'],$s['taille']])->fetchAll();$sig=count($o).'.'.($o?max(array_column($o,'id')):0);
 $c=json_decode((string)$s['paire'],true);if(!$neuf&&$c&&$c['sig']===$sig)return$c;
 $r=['sig'=>$sig,'non'=>'aucun original de ce SW dans la biblio'];
 if($s['sw']==='')$r['non']='SW non lisible';
 elseif($o){usort($o,fn($a,$b)=>ap_meme($s['nom'],$b['nom'])<=>ap_meme($s['nom'],$a['nom']));$m=b_lit($s);$vm=ap_vin($m);$best=null;
  foreach(array_slice($o,0,12)as$x){$b=b_lit($x);$e=m_apprendre($b,$m);if(isset($e['err'])){$r['non']='le stage ne correspond à aucun original de ce SW';continue;}
   $mm=ap_meme($s['nom'],$x['nom']);$vo=ap_vin($b);if($vo!==$vm&&$vo&&$vm){$r['non']='les originaux de ce SW viennent d’une autre voiture';continue;}
   if($e['n']>strlen($b)*.03){$r['non']='trop de différences avec l’original : '.round($e['n']/strlen($b)*100,1).' % du fichier';continue;}
   $cp=c_coupe($b,$m);if($cp>=3){$r['non']='ce fichier efface '.$cp.' blocs : il contient sûrement une suppression';if($mm)break;continue;}
   if(!$best||$mm||$e['n']<$best['n'])$best=['o'=>$x['id'],'n'=>$e['n'],'z'=>count($e['z']),'sur'=>$mm&&!$cp,'cp'=>$cp,'sig'=>$sig];if($mm)break;}
  if($best)$r=$best;}
 q('UPDATE b SET paire=? WHERE id=?',[json_encode($r,JSON_UNESCAPED_UNICODE),$s['id']]);return$r;
}
// Cherche le patch exact. Rend ['out'=>…, 'rap'=>…] ou ['non'=>raison]
function ap_cherche($d,$b){
 $sw=(string)$d['sw'];$L=strlen($b);$dem=$d['presta'];
 if(!isset(AP_DEM[$dem])&&!q('SELECT 1 FROM r WHERE presta=? AND sw!="" LIMIT 1',[$dem])->fetch())return['non'=>'pas d’auto-patch pour « '.noms($dem).' »'];
 if($sw==='')return['non'=>'SW non lisible dans ce fichier'];
 $non=null;$doute=null;
 foreach(q('SELECT * FROM r WHERE sw=? AND taille=? AND presta=? AND derive=0 ORDER BY modele,id DESC LIMIT 10',[$sw,$L,$dem])->fetchAll()as$r){$z=json_decode($r['z'],true);$a=m_appliquer(f_lit($r['o']),f_lit($r['m']),$z,$r['sw'],$b);
  if(isset($a['out']))return['out'=>$a['out'],'rap'=>['src'=>'Réglages appris','fichier'=>$r['voiture'],'origine'=>'','r'=>(int)$r['id'],'n'=>(int)$r['n'],'z'=>count($z),'sur'=>1,'route'=>$r['modele']?0:1]];$non='SW trouvé, mais '.$a['non'];}
 $off=0;$bloq=0;$flou=0;
 foreach(q('SELECT * FROM b WHERE sw=? AND taille=? AND genre="modifie" ORDER BY id LIMIT 40',[$sw,$L])->fetchAll()as$s){$k=ap_dem($s);if($k==='off'){$off++;continue;}if($k===''){$flou++;continue;}if($k!==$dem)continue;if(!ap_droit($s)){$bloq++;continue;}
  $p=ap_paire($s);if(isset($p['non'])){$non??='stage trouvé, mais '.$p['non'];continue;}$o=q('SELECT * FROM b WHERE id=?',[$p['o']])->fetch();if(!$o)continue;$x=b_lit($o);$m=b_lit($s);$e=m_apprendre($x,$m);if(isset($e['err']))continue;
  $a=m_appliquer($x,$m,$e['z'],$sw,$b);if(!isset($a['out'])){$non='SW trouvé, mais '.$a['non'];continue;}
  $t=['out'=>$a['out'],'rap'=>['src'=>'Biblio','fichier'=>$s['nom'],'origine'=>$o['nom'],'b'=>(int)$s['id'],'n'=>$e['n'],'z'=>count($e['z']),'sur'=>$p['sur']?1:0,'cp'=>$p['cp']??0,'route'=>0]];if($p['sur'])return$t;$doute??=$t;}
 if($doute)return$doute;if($non)return['non'=>$non];
 if($bloq)return['non'=>'le stage de ce SW vient d’un autre service : à autoriser dans Auto-patch'];
 if($off)return['non'=>'ce SW est dans la biblio, mais seulement avec des suppressions (FAP, EGR, AdBlue…)'];
 if($flou)return['non'=>'un fichier modifié de ce SW existe, mais son nom ne dit pas quel stage c’est'];
 if(q('SELECT 1 FROM b WHERE sw=? AND taille=? LIMIT 1',[$sw,$L])->fetch())return['non'=>'SW connu, mais pas de '.noms($dem).' dans la biblio'];
 if(q('SELECT 1 FROM b WHERE sw=? LIMIT 1',[$sw])->fetch()||q('SELECT 1 FROM r WHERE sw=? LIMIT 1',[$sw])->fetch())return['non'=>'SW connu, mais la taille du fichier est différente'];
 return['non'=>'SW absent de la biblio'];
}
function ap_note($id,$x){q('UPDATE d SET ap=? WHERE id=?',[json_encode($x,JSON_UNESCAPED_UNICODE),$id]);}
// Traite un ticket qui vient d’arriver, ou que l’atelier relance. Rend 'livre', 'pret' (à valider) ou 'manuel'
function ap_traite($d,$b){global $C;
 if($d['presta']==='ck'){[$x,$t]=auto_essaie($d,$b);if($x!==null&&livre($d,$x,'Moteur',$t,1)){ap_note($d['id'],['e'=>'ck','le'=>time()]);return['livre',$x];}q('UPDATE d SET raison=? WHERE id=?',[$t,$d['id']]);ap_note($d['id'],['e'=>'manuel','non'=>$t,'le'=>time()]);return['manuel',null];}
 [,$non]=auto_essaie($d,$b);$r=$non===null?ap_cherche($d,$b):['non'=>$non];
 if(isset($r['out'])){$e=ing_controle($b,$r['out']);if($e['stop'])$r=['non'=>'contrôle du fichier patché : '.$e['stop']];}
 if(isset($r['non'])){q('UPDATE d SET raison=? WHERE id=?',[$r['non'],$d['id']]);ap_note($d['id'],['e'=>'manuel','non'=>$r['non'],'le'=>time()]);propose($d,$b);return['manuel',null];}
 [$out,$ck]=livre_ck($d,$r['out']);$rap=$r['rap']+['ck'=>$ck,'sw'=>$d['sw'],'le'=>time()];
 if(ap_mode()==='auto'&&$rap['sur']){if(livre($d,$r['out'],'Moteur',ap_message($d),1)){ap_note($d['id'],['e'=>'livre','mode'=>'auto']+$rap);return['livre',$out];}return['manuel',null];}
 if(!empty($d['propose']))@unlink($C['donnees'].'/f/'.$d['propose']);
 $w=$rap['sur']?'auto-patch prêt, il attend ta validation':'auto-patch prêt, mais à regarder avant d’envoyer';
 q('UPDATE d SET propose=?,propose_j=NULL,raison=? WHERE id=?',[f_ecrit($out),$w,$d['id']]);ap_note($d['id'],['e'=>'pret']+$rap);return['pret',null];
}
function ap_message($d){return'Votre fichier est prêt. Logiciel '.$d['sw'].' reconnu, '.noms($d['presta']).' appliqué.';}
function ap_lu($d){return json_decode((string)($d['ap']??''),true)?:[];}
// Tickets en attente, relancés quand la biblio change
function ap_relance(){$n=['livre'=>0,'pret'=>0];foreach(q('SELECT * FROM d WHERE etat="atelier" AND presta!="ck" ORDER BY id LIMIT 30')->fetchAll()as$d){if((ap_lu($d)['e']??'')==='pret')continue;[$e]=ap_traite($d,f_lit($d['origine']));if(isset($n[$e]))$n[$e]++;}return$n;}
// Ticket d’essai : l’original de la paire est déposé comme le ferait un client, gratuitement, sur le compte de l’atelier
function ap_essai($b,$nom,$dem,$moi){$i=m_ident($b);$o=f_ecrit($b);q('INSERT INTO d(urgent,ouvert,type,ref,u,voiture,outil,lecture,presta,remarque,prix,etat,nom,ecu,hw,sw,origine,cree)VALUES(0,1,"auto","ESSAI",?,?,"Essai","",?,"",0,"atelier",?,?,?,?,?,?)',[$moi['id'],mb_substr('Essai, '.preg_replace('/\.bin$/i','',$nom),0,140),$dem,mb_substr($nom,0,120),$i['ecu'],$i['hw'],$i['sw'],$o,time()]);$id=(int)$GLOBALS['db']->lastInsertId();ap_traite(q('SELECT * FROM d WHERE id=?',[$id])->fetch(),$b);return$id;}
// Rapport montré à l’atelier sur chaque ticket
function ap_bloc($d){$a=ap_lu($d);if(!$a)return'';$l=[];$e=$a['e'];$rep=$d['etat']==='atelier';
 if($e==='ck')[$t,$c]=['Traité par : checksum automatique','ok'];
 elseif($e==='manuel')[$t,$c]=[$rep?'Resté en manuel':'Traité à la main','inconnu'];
 elseif($e==='pret')[$t,$c]=['Auto-patch SW : prêt, à valider',$a['sur']?'origine':'inconnu'];
 else[$t,$c]=['Traité par : auto-patch SW','origine'];
 if($e==='manuel')$l['Pourquoi']=$a['non'];elseif($e!=='ck'){$l['SW']=$a['sw'];$l['Fichier source']=$a['fichier'];if($a['origine']!=='')$l['Son original']=$a['origine'];$l['Changements']=number_format($a['n'],0,',',' ').' octets dans '.$a['z'].' zones';$l['Checksum']=$a['ck']==='Corrigé'?'corrigé par le site, l’outil doit le confirmer':'à corriger par l’outil de lecture/écriture';$l['Essai sur route']=$a['route']?'oui, tu l’as noté':'pas noté';if($e==='livre')$l['Envoi']=$a['mode']==='auto'?'livraison instantanée':'validé par toi';if(!$a['sur'])$l['À regarder']=(empty($a['cp'])?'l’original retrouvé vient d’une autre lecture du même SW':'ce stage efface '.$a['cp'].' bloc'.($a['cp']>1?'s':'').' : vérifie que ce n’est pas une suppression').'. Jamais envoyé tout seul.';}
 $h='<div class="bx tch '.$c.'"><h2 class="m">'.$t.'</h2>';if($l){$h.='<dl class="apl">';foreach($l as$k=>$v)$h.='<div><dt>'.$k.'</dt><dd>'.h($v).'</dd></div>';$h.='</dl>';}
 $f=fn($x,$y,$g='')=>'<form method="post">'.jeton().'<input type="hidden" name="a" value="'.$x.'"><input type="hidden" name="id" value="'.$d['id'].'"><button class="btn'.$g.'">'.$y.'</button></form>';
 if($rep&&$e==='pret'&&$d['propose'])$h.='<div class="acts">'.$f('apvalider','Valider et envoyer au client').'<a class="btn g" href="?p=telecharger&amp;f=propose&amp;id='.$d['id'].'">Télécharger pour contrôler</a></div>';
 elseif($rep&&$e==='manuel'&&$d['presta']!=='ck')$h.='<div class="acts">'.$f('aprelance','Chercher à nouveau dans la biblio',' g s').'</div>';
 return$h.'</div>';}
// Les stages de la biblio, avec leur état
function ap_etat($s){$k=ap_dem($s);if($k==='off')return['non','Suppression dans le nom : jamais envoyé'];if($k==='')return['non','Le nom ne dit pas quel stage c’est'];if($s['sw']==='')return['non','SW non lisible'];$p=json_decode((string)$s['paire'],true);if(!$p)return['att','À vérifier'];if(isset($p['non']))return['non',ucfirst($p['non'])];if(!ap_droit($s))return['bloq','Paire trouvée, à autoriser'];return$p['sur']?['ok','Prêt pour l’envoi automatique']:['doute','Prêt, mais toujours à valider'];}
