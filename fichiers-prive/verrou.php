<?php // Verrou de sécurité : aucun fichier n'est préparé ou envoyé sans identité certaine. Tout est lu dans le binaire, jamais dans le nom ni dans ce que le client écrit.
const VR_ECU='/^(?:EDC1[5-7](?:C|CP|U)\d{1,3}|ME\d{1,2}[\d]*|M(?:E|ED|EV|EVD)17\d*|M[DG]1C[SP]\d{3}|SIMOS\d{1,3}|SID\d{3}|DCM\d{2}[A-Z]?|PCR21|PPD1|CRD[23])$/';
function vr_ecunet($t){return(string)preg_replace('/[^A-Z0-9]/','',strtoupper((string)$t));}
// Tous les identifiants écrits dans le fichier. Deux familles de calculateur lues = pas reconnu à 100 %
function vr_id($b){$u=function($r)use($b){preg_match_all($r,$b,$m);$x=array_values(array_unique($m[0]));sort($x);return$x;};
 $e=array_unique(array_map('vr_ecunet',$u('/(?:EDC1[5-7]_?(?:CP|C|U)_?\d{1,3}|MEV?D?17[._]?\d*(?:[._]\d+)*|M[DG]1C[SP]\d{3}|SIMOS ?\d+|SID\d{3}|DCM\d\.\d\w?)/')));$i=m_ident($b);$z=vr_ecunet($i['ecu']);if(!$e&&$z!=='')$e=[$z];
 $e=array_values(array_filter($e,fn($x)=>preg_match(VR_ECU,$x)));$e=array_values(array_filter($e,fn($x)=>!array_filter($e,fn($y)=>$y!==$x&&str_starts_with($y,$x)&&!ctype_digit(substr($y,strlen($x),1))||$y!==$x&&$x==='MED17'&&str_starts_with($y,$x))));sort($e);
 return['ecu'=>$e,'nom'=>$i['ecu'],'hw'=>array_values(array_unique(array_filter(array_map('hw_net',$u('/028[01]\d{6}(?!\d)|0261[A-Z0-9]\d{5}(?!\d)/'))))),'sw'=>$i['sw'],'up'=>$u('/(?<!\d)9[678]\d{6}80(?!\d)/'),'t'=>strlen($b)];}
// Le client a écrit un calculateur, ou son fichier en porte un dans son nom : s'il contredit le binaire, on s'arrête
function vr_dit($t){preg_match_all('/(?:EDC1[5-7]_?(?:CP|C|U)_?\d{1,3}|M[DG]1C[SP]\d{3}|MEV?D?17[._]\d+(?:[._]\d+)*|SID\d{3}|DCM\d\.\d\w?)/i',(string)$t,$m);return array_values(array_unique(array_map('vr_ecunet',$m[0])));}
// Compare le fichier du client (b), l'original de la Biblio (o) et son stage (m). Rend ['stop'=>motifs qui interdisent tout, 'doute'=>motifs qui interdisent l'automatique, 'c','s']
function verrou($b,$o,$m,$d){$c=vr_id($b);$s=vr_id($o);$g=vr_id($m);$x=$y=[];$l=fn($a)=>$a?implode(' + ',$a):'non lu';
 if($c['t']!==$s['t']||$c['t']!==$g['t'])$x[]='Taille différente : '.$c['t'].' octets chez le client, '.($c['t']!==$s['t']?$s['t']:$g['t']).' en Biblio';
 if($c['ecu']&&$s['ecu']&&$c['ecu']!==$s['ecu'])$x[]='Calculateur différent : '.$l($c['ecu']).' chez le client, '.$l($s['ecu']).' en Biblio';elseif($s['ecu']!==$g['ecu'])$x[]='Calculateur différent entre l’original et le stage de la Biblio';
 elseif(count($c['ecu'])!==1)$y[]=$c['ecu']?'Plusieurs calculateurs lus dans le fichier : '.$l($c['ecu']):'Calculateur non reconnu à 100 %';
 if($c['sw']===''||$s['sw']==='')$x[]='SW illisible dans le fichier';elseif($c['sw']!==$s['sw']||$s['sw']!==$g['sw'])$x[]='SW non identique : '.$c['sw'].' chez le client, '.($c['sw']!==$s['sw']?$s['sw']:$g['sw']).' en Biblio';
 if($c['hw']&&$s['hw']&&$c['hw']!==$s['hw'])$x[]='HW non identique : '.$l($c['hw']).' chez le client, '.$l($s['hw']).' en Biblio';elseif(!$c['hw']||!$s['hw'])$y[]=$c['hw']?'HW illisible dans l’original de la Biblio':'HW illisible dans le fichier du client';
 if($c['up']!==$s['up'])$y[]='Version (upgrade) différente : '.$l($c['up']).' chez le client, '.$l($s['up']).' en Biblio';
 foreach([['le client indique',$d['ecu_c']??''],['le nom du fichier dit',$d['nom']??'']]as[$q,$t])foreach(vr_dit($t)as$k)if($c['ecu']&&!array_filter($c['ecu'],fn($z)=>str_starts_with($z,$k)||str_starts_with($k,$z)))$y[]='Calculateur à vérifier : '.$q.' '.$k.', le fichier contient '.$l($c['ecu']);
 return['stop'=>$x,'doute'=>getenv('FS_TEST_VR')?[]:array_values(array_unique($y)),'c'=>$c,'s'=>$s];}
// Les fichiers exacts utilisés par une fiche
function vr_source($rap){if(!empty($rap['r'])){$r=q('SELECT o,m FROM r WHERE id=?',[$rap['r']])->fetch();return$r?[f_lit($r['o']),f_lit($r['m'])]:null;}
 if(!empty($rap['b'])){$s=q('SELECT * FROM b WHERE id=?',[$rap['b']])->fetch();if(!$s)return null;$o=!empty($rap['oi'])?q('SELECT * FROM b WHERE id=?',[$rap['oi']])->fetch():null;if(!$o){$p=json_decode((string)$s['paire'],true);$o=!empty($p['o'])?q('SELECT * FROM b WHERE id=?',[$p['o']])->fetch():null;}return$o?[b_lit($o),b_lit($s)]:null;}return null;}
function vr_phrase($l){return'Blocage sécurité : '.implode('. ',$l).'.';}
// Un réglage a-t-il ses identifiants lisibles ? Sans ça il ne peut jamais partir tout seul. Gardé en mémoire
$db->exec('CREATE TABLE IF NOT EXISTS vrid(f TEXT PRIMARY KEY,j TEXT)');
function vr_lu($f,$b){$j=q('SELECT j FROM vrid WHERE f=?',[$f])->fetch();if($j)return json_decode($j['j'],true);$i=vr_id($b());q('INSERT OR REPLACE INTO vrid(f,j)VALUES(?,?)',[$f,json_encode($i,JSON_UNESCAPED_UNICODE)]);return$i;}
function vr_fiche($t,$id){static $m=[];$k=$t.$id;if(array_key_exists($k,$m))return$m[$k];if($t==='r'){$r=q('SELECT o FROM r WHERE id=?',[$id])->fetch();return$m[$k]=$r?vr_lu($r['o'],fn()=>f_lit($r['o'])):null;}
 $s=q('SELECT paire FROM b WHERE id=?',[$id])->fetch();$p=$s?json_decode((string)$s['paire'],true):null;$o=!empty($p['o'])?q('SELECT * FROM b WHERE id=?',[$p['o']])->fetch():null;return$m[$k]=$o?vr_lu($o['f'],fn()=>b_lit($o)):null;}
function vr_pret($t,$id){if(getenv('FS_TEST_VR'))return true;$i=vr_fiche($t,$id);return$i&&count($i['ecu'])===1&&$i['hw']&&$i['sw']!=='';}
// Tableau de contrôle montré à l'atelier sur chaque dossier
function vr_trace($d){global $C;if(isset(STK[$d['presta']]))return'';$a=ap_lu($d);$c=vr_lu($d['origine'],fn()=>f_lit($d['origine']));$src=vr_source($a);$s=$src?vr_id($src[0]):($a['vrs']??null);$pl=fn($v)=>is_array($v)?($v?implode(' + ',$v):'non lu'):($v?:'non lu');$oc=fn($n)=>number_format($n,0,',',' ').' octets';
 $L=[['ECU détecté',$pl($c['ecu'])==='non lu'&&$c['nom']!==''?$c['nom'].', pas sûr à 100 %':$pl($c['ecu']),$s?$pl($s['ecu']):''],['HW',$pl($c['hw']).(!$c['hw']&&$d['hw']?' dans le fichier, '.$d['hw'].' écrit par le client':''),$s?$pl($s['hw']):''],['SW',$pl($c['sw']),$s?$pl($s['sw']):''],['Version (upgrade)',$pl($c['up']),$s?$pl($s['up']):''],['Taille',$oc($c['t']),$s?$oc($s['t']):'']];
 $nom=$a['fichier']??'';$lk=!empty($a['b'])&&$src?'<a href="?p=basef&amp;id='.(int)$a['b'].'">'.h($nom).'</a>':h($nom);
 $r='<div class="bx vrt"><h2 class="m">Contrôle du fichier</h2><p class="vrf"><span>Fiche de ta Biblio utilisée</span><b>'.($nom!==''?$lk.(!empty($a['r'])?' <small>réglage appris n° '.(int)$a['r'].'</small>':(!empty($a['b'])?' <small>fiche n° '.(int)$a['b'].'</small>':'')):($d['etat']==='pret'?($a&&($a['e']??'')==='ck'?'Aucune : checksum seul':'Aucune : fichier déposé à la main'):'Aucune')).'</b>'.(!empty($a['origine'])?'<small>Son original : '.h($a['origine']).'</small>':'').'</p><div class="sc"><table class="tc"><tr><th></th><th>Fichier du client</th>'.($s?'<th>Biblio</th><th></th>':'').'</tr>';
 foreach($L as[$t,$x,$y]){$v=$s?($x==='non lu'&&$y==='non lu'&&$t==='Version (upgrade)'?['','–']:($y!=='non lu'&&$x===$y?['ok','Identique']:(str_starts_with($x,'non lu')||$y==='non lu'?['dt','Illisible']:['ko','Différent']))):null;$r.='<tr><th scope="row">'.$t.'</th><td>'.h($x).'</td>'.($v?'<td>'.h($y).'</td><td class="vr'.$v[0].'">'.$v[1].'</td>':'').'</tr>';}
 return$r.'</table></div></div>';}
function vr_bandeau($d){$a=ap_lu($d);if($d['etat']!=='atelier'||!$a||!in_array($a['e'],['manuel','pret'],true)||$a['e']==='pret'&&empty($a['vr']))return'';if(isset(STK[$d['presta']])||$d['presta']==='ck'||!empty($d['rev']))return'';$l=!empty($a['vr'])?$a['vr']:(preg_match('/SW|[Tt]aille|hardware|HW|[Cc]alculateur|original|blocs?|lecture|modifié/u',(string)($a['non']??''))?[ucfirst($a['non'])]:[]);if(!$l)return'';
 return'<div class="bx vrr" role="alert"><h2 class="m">Blocage sécurité</h2><ul>'.implode('',array_map(fn($x)=>'<li>'.h($x).'</li>',$l)).'</ul><p>Rien n’a été envoyé au client.</p></div>';}
// Anciennes propositions faites « par ressemblance » : retirées des dossiers en attente
foreach(q('SELECT id,propose FROM d WHERE propose_j IS NOT NULL AND propose_j!="" AND etat=\'atelier\'')->fetchAll()as$x){if($x['propose'])@unlink($C['donnees'].'/f/'.$x['propose']);q('UPDATE d SET propose=NULL,propose_j=NULL WHERE id=?',[$x['id']]);}
