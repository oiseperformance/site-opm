<?php // Paires suggérées dans ta base : aide montrée à l'atelier sur un ticket resté en manuel. Jamais au client, et jamais d'envoi sans la validation de l'atelier.
// Le site compare la taille exacte, la famille de calculateur, le HW et le SW, puis les octets de l'original. Les fichiers étiquetés OFF ne sont jamais proposés.
if(!in_array('sg',array_column($db->query('PRAGMA table_info(d)')->fetchAll(),'name'),true))$db->exec('ALTER TABLE d ADD COLUMN sg TEXT DEFAULT ""');
const SG_MAX=6;     // suggestions montrées
const SG_LUS=14;    // originaux ouverts pour comparer les octets
const SG_SWI='SW illisible dans le fichier';
function sg_mots($sw){return array_values(array_filter(array_map('trim',explode(' + ',(string)$sw)),'strlen'));}
// L'original d'un fichier modifié : celui de la paire, sinon celui rangé avec lui dans le même dossier d'import
function sg_original($s){$p=json_decode((string)($s['paire']??''),true);if(!empty($p['o'])&&($o=q('SELECT * FROM b WHERE id=?',[$p['o']])->fetch()))return$o;
 if(!preg_match('/^(?:ZIP|Dossier) ./u',(string)$s['source']))return null;$l=q('SELECT * FROM b WHERE source=? AND taille=? AND genre!="modifie" LIMIT 2',[$s['source'],$s['taille']])->fetchAll();return count($l)===1?$l[0]:null;}
function sg_ligne($t,$id){return$t==='r'?q('SELECT * FROM r WHERE id=? AND derive=0',[(int)$id])->fetch():q('SELECT * FROM b WHERE id=? AND genre="modifie"',[(int)$id])->fetch();}
// [original, modifié, fiche de l'original] d'une paire de la base
function sg_fichiers($t,$s){if($t==='r')return[f_lit($s['o']),f_lit($s['m']),null];$o=sg_original($s);return$o?[b_lit($o),b_lit($s),$o]:null;}
// SW écrit nulle part dans ce type de lecture : accepté seulement si les deux lectures sont presque le même fichier, et toujours avec la validation de l'atelier
function sg_reste($stop,$b,$o){if(!in_array(SG_SWI,$stop,true)||vr_id($b)['sw']!==''||vr_id($o)['sw']!=='')return$stop;$j=vr_jumeau($b,$o);return$j&&$j['ok']?array_values(array_diff($stop,[SG_SWI])):$stop;}
// Pose le réglage de la paire sur la lecture du client, avec tous les verrous. Rend ['out','rap'] ou ['non'=>raison]
function sg_meme_demande($a,$b){
 $a=explode(',',(string)$a);$b=explode(',',(string)$b);
 sort($a,SORT_STRING);sort($b,SORT_STRING);
 return $a=== $b && !in_array('',$a,true);
}
function sg_prepare($d,$b,$t,$id){$s=sg_ligne($t,$id);if(!$s)return['non'=>'fiche introuvable'];
 $dem=$t==='r'?$s['presta']:ap_reg($s);if($t==='b'){if(ap_tags($s))return['non'=>'fichier étiqueté OFF : jamais proposé'];if($dem==='')return['non'=>'son réglage n’est pas indiqué'];}
 if(!sg_meme_demande($dem,$d['presta']))return['non'=>'réglage différent de la demande du client'];
 if($t==='b'&&!ap_droit($s))return['non'=>'fichier venu d’un autre service : coche d’abord « J’ai le droit » sur sa fiche'];
 $f=sg_fichiers($t,$s);if(!$f)return['non'=>'son original n’est pas dans ta base'];[$o,$m,$of]=$f;
 if(!is_string($o)||!is_string($m)||strlen($o)!==strlen($b)||strlen($m)!==strlen($b))return['non'=>'taille incorrecte ou paire illisible'];
 if($t==='b'&&(!hash_equals((string)$of['sha'],hash('sha256',$o))||!hash_equals((string)$s['sha'],hash('sha256',$m))))return['non'=>'empreinte différente de celle de l’import'];
 $e=m_apprendre($o,$m);if(isset($e['err']))return['non'=>$e['err']];$cp=c_coupe($o,$m);if($cp>=3)return['non'=>'ce fichier efface '.$cp.' blocs : sûrement une suppression'];
 $v=verrou($b,$o,$m,$d);if($x=sg_reste($v['stop'],$b,$o))return['non'=>implode('. ',$x)];
 $dx=$b^$o;foreach($e['z']as[$i,$g])if(trim(substr($dx,max(0,$i-32),$g-$i+32+min(32,$i)),"\0")!=='')return['non'=>'les zones à modifier sont différentes dans le fichier du client'];
 $n=strlen($dx)-substr_count($dx,"\0");if($n>strlen($b)*.01)return['non'=>'trop de différences avec l’original de la paire'];
 $out=$b;foreach($e['z']as[$i,$g])$out=substr_replace($out,substr($m,$i,$g-$i),$i,$g-$i);$c=ing_controle($b,$out);if($c['stop'])return['non'=>$c['stop']];
 $vr=array_merge(['Paire suggérée, à vérifier par toi'],$v['stop']?['SW non écrit dans ces fichiers : paire retenue sur la comparaison octet par octet, '.number_format($n,0,',',' ').' octets différents']:[],$v['doute'],$cp?['Ce stage efface '.$cp.' bloc'.($cp>1?'s':'')]:[]);
 return['out'=>$out,'rap'=>['src'=>'Suggestion','match'=>ap_match_type($b,$o,$v),'fichier'=>$t==='r'?$s['voiture']:$s['nom'],'origine'=>$of['nom']??'',$t=>(int)$s['id'],'oi'=>(int)($of['id']??0),'n'=>$e['n'],'z'=>count($e['z']),'sur'=>0,'cp'=>$cp,'ec'=>$n,'route'=>$t==='b'&&!empty($s['essaye'])?1:0,'vrs'=>$v['s'],'vr'=>$vr,'sg'=>1]];}
// Un critère : [nom, état (ok, ko, vide), texte]
function sg_crit($n,$c,$p,$ok){$e=$c===''||$p===''?'vide':($ok?'ok':'ko');return[$n,$e,$e==='ok'?$c:($e==='ko'?$c.' chez le client, '.$p.' dans la paire':($c===''&&$p===''?'non lu dans les deux':($c===''?'non lu chez le client, '.$p.' dans la paire':$c.' chez le client, non lu dans la paire')))];}
// Les paires les plus proches de la lecture du client
function sg_cherche($d,$b){$L=strlen($b);$i=vr_id($b);$ec=$i['ecu'][0]??vr_ecunet($i['nom']);$hc=$i['hw']?:array_values(array_filter([hw_net($d['hw']??'')]));$sc=sg_mots($i['sw']);$R=[];$ic=ix_contenu($b);$in=ix_du_nom($d['nom']??'');foreach(['h','s']as$z)if(!$ic[$z])$ic[$z]=$in[$z];if(!$ic['h'])$ic['h']=ix_mots($hc);$hc=$ic['h'];$sc=$ic['s'];
 $sha=hash('sha256',$b);
 $ori=q('SELECT id FROM b WHERE sha=? AND taille=? AND genre!="modifie"',[$sha,$L])->fetchColumn();
 $refs=[];
 if($ic['h']&&$ic['s']){
  $params=[implode(' + ',$ic['h']),implode(' + ',$ic['s']),implode(' + ',$ic['u'])];
  $refs=array_fill_keys(q('SELECT id FROM ix WHERE hb=? AND sb=? AND ub=? AND v=?',[...$params,IX_V])->fetchAll(PDO::FETCH_COLUMN),true);
 }
 $T=[];foreach(q('SELECT b.id,nom,source,ecu,hw,sw,taille,dem,tags,droit,pause,paire,marque,genre,
  ix.hb,ix.sb,ix.ub,ix.hm,ix.sm,ix.hn,ix.sn,ix.un
  FROM b LEFT JOIN ix ON b.id=ix.id WHERE genre="modifie" AND taille=? ORDER BY b.id DESC',[$L])as$s){if(ap_tags($s)||($k=ap_reg($s))==='')continue;$T[]=['b',$s,null,$k,(string)$s['hw']];}
 foreach(q('SELECT id,voiture,presta,ecu,sw,taille,pause,coupe FROM r WHERE derive=0 AND taille=? ORDER BY id DESC LIMIT 300',[$L])->fetchAll()as$s)$T[]=['r',$s,b_nom(['id'=>0,'nom'=>$s['voiture'],'ecu'=>$s['ecu'],'hw'=>'','sw'=>$s['sw']]),$s['presta'],implode(' + ',hw_lus('r',$s['id']))];
 foreach($T as[$t,$s,$nom,$k,$hw]){$ep=vr_ecunet($s['ecu']);$hp=array_values(array_filter(array_map('hw_net',sg_mots($hw))));$sp=ix_mots(sg_mots($s['sw']));if($t==='b'){$ip=ix_identite($s);$hp=$hp?:$ip['h'];$sp=$sp?:$ip['s'];}$hp=ix_mots($hp);[$sco,$niv]=ix_score(['h'=>$hc,'s'=>$sc],['h'=>$hp,'s'=>$sp]);$com=array_intersect($sc,$sp);$tot=$com&&count($com)===count($sc)&&count($sc)===count($sp);
  $ce=sg_crit('Calculateur',$ec,$ep,$ec===$ep||$ep!==''&&$ec!==''&&(str_starts_with($ec,$ep)||str_starts_with($ep,$ec)));if($ce[1]==='ko')continue;
  $ch=sg_crit('HW',implode(' + ',$hc),implode(' + ',$hp),$hc===$hp);
  if($hc!==$hp&&array_intersect($hc,$hp))$ch=['HW','part','Références en commun : '.implode(' + ',array_intersect($hc,$hp))];
  $cs=sg_crit('SW',implode(' + ',$sc),implode(' + ',$sp),$tot);if($com&&!$tot)$cs=['SW','part','En partie : '.implode(' + ',$com).' en commun'];
  $pd=sg_meme_demande($k,$d['presta']);$pts=(int)round($sco*1.5)-30+($ce[1]==='ok'?20:0)+($pd?15:0);
  if($pd&&$t==='b'&&isset($refs[$s['id']]))$pts+=25;
  if($ori&&$t==='b'&&(int)(json_decode((string)$s['paire'],true)['o']??0)===(int)$ori&&$pd)$pts+=200;
  $R[]=['n'=>$niv,'sc'=>$sco,'t'=>$t,'id'=>(int)$s['id'],'nom'=>$nom,'dem'=>$k,'pts'=>$pts,'c'=>[['Taille','ok',number_format($L,0,',',' ').' octets'],$ce,$ch,$cs,['Réglage',$pd?'ok':'ko',$pd?noms($k):noms($k).', le client demande '.noms($d['presta'])]]];}
 usort($R,fn($x,$y)=>$y['pts']<=>$x['pts']?:$y['id']<=>$x['id']);$F=[];$vu=[]; // le même réglage peut être dans la Biblio et dans les réglages appris
 foreach(array_slice($R,0,SG_LUS)as$x){$s=sg_ligne($x['t'],$x['id']);if(!$s)continue;if($x['t']==='b')$x['nom']=b_nom($s);try{$f=$s?sg_fichiers($x['t'],$s):null;}catch(Throwable $err){continue;}if($f&&(!is_string($f[0])||!is_string($f[1])||strlen($f[0])!==$L||strlen($f[1])!==$L))continue;$j=$f?vr_jumeau($b,$f[0]):null;if($f){$y=hash('sha256',$f[1]).'|'.$x['dem'].'|'.hash('sha256',$f[0]);if(isset($vu[$y]))continue;$vu[$y]=1;}
  $x['match']='Suggestion proche';
  if($f){
   $source=vr_id($f[0]);
   $x['match']=ap_match_type($b,$f[0],['c'=>$i,'s'=>$source]);
   $x['c'][]=sg_crit('SW Upg',implode(' + ',$i['up']),implode(' + ',$source['up']),$i['up']===$source['up']);
  }
  if($x['match']==='Match exact SHA-256')$x['c'][]=['SHA-256','ok','Original identique au dépôt'];
  if($j){$x['c'][]=['Octets',$j['ok']?'ok':($j['n']>strlen($b)*.03?'ko':'part'),$j['n']?number_format($j['n'],0,',',' ').' octets différents de l’original de la paire':'Identique à l’original de la paire'];$x['pts']+=$j['ok']?90:($j['n']>strlen($b)*.03?-40:10);}else$x['c'][]=['Octets','vide','original de la paire absent'];
  // Une même taille ne suffit pas : il faut au moins un vrai point commun
  if(!array_filter($x['c'],fn($c)=>in_array($c[0],['Calculateur','HW','SW','Octets'],true)&&in_array($c[1],$c[0]==='Calculateur'||$c[0]==='HW'?['ok']:['ok','part'],true)))continue;
  $st=$x['t']==='b'?ap_etat($s):[$s['pause']||(int)$s['coupe']?'doute':'ok'];$x['st']=$st[0]==='ok'?'Prêt':'À vérifier';$F[]=$x;}
 usort($F,fn($x,$y)=>$y['pts']<=>$x['pts']);$F=array_slice($F,0,SG_MAX);foreach($F as&$x){$p=sg_prepare($d,$b,$x['t'],$x['id']);$x['non']=$p['non']??'';if($x['non']!=='')$x['st']='À vérifier';unset($x['pts']);}return$F;}
// Gardé en mémoire tant que la base et le ticket ne changent pas
function sg_cle($d){return md5(json_encode([q('SELECT COUNT(*),MAX(id),SUM(pause),SUM(COALESCE(droit,7)),SUM(LENGTH(COALESCE(paire,"")||COALESCE(dem,"")||COALESCE(tags,"")||COALESCE(sw,""))) FROM b')->fetch(),q('SELECT COUNT(*),MAX(id),SUM(pause) FROM r')->fetch(),$d['presta'],$d['hw'],$d['sw'],6,IX_V,q('SELECT COUNT(*),SUM(v),SUM(LENGTH(k)) FROM ix')->fetch()]));}
function sg_liste($d){$k=sg_cle($d);$c=json_decode((string)($d['sg']??''),true);if($c&&($c['k']??'')===$k)return$c['l'];try{$l=sg_cherche($d,f_lit($d['origine']));}catch(Throwable$e){error_log('OPM suggestion, dossier '.$d['id'].' : '.$e->getMessage());return null;}q('UPDATE d SET sg=? WHERE id=?',[json_encode(['k'=>$k,'l'=>$l],JSON_UNESCAPED_UNICODE|JSON_INVALID_UTF8_SUBSTITUTE),$d['id']]);return$l;}
function sg_ouvert($d){return$d['etat']==='atelier'&&!$d['rev']&&$d['presta']!=='ck'&&!isset(STK[$d['presta']]);}
// Le bloc du ticket. Appelé seulement pour l'atelier, et vérifié une deuxième fois ici
function sg_bloc($d){if(empty($GLOBALS['moi']['admin'])||!sg_ouvert($d))return'';$l=sg_liste($d);$a=ap_lu($d);$h='<div class="bx sug" id="suggestions"><h2 class="m">Paires suggérées dans ta base</h2>';
 if(!$l)return$h.'<p class="mut">'.($l===null?'La recherche n’a pas marché sur ce fichier.':'Aucune paire proche : même taille, avec un calculateur, un HW ou un SW en commun.').'</p></div>';
 $h.='<p class="mut">Toi seul les vois. Rien ne part au client sans ta validation.</p>';
 foreach($l as$x){$u=$x['t']==='b'?'?p=basef&amp;id='.$x['id']:'?p=moteur';$pris=($a['e']??'')==='pret'&&!empty($d['propose'])&&(int)($a[$x['t']]??0)===$x['id'];
  $h.='<section class="sgp"><h3><a href="'.$u.'">'.h($x['nom']).'</a> <span class="st'.($x['st']==='Prêt'?' ok':' aco').'">'.$x['st'].'</span></h3><p class="sgn"><b>'.h($x['match']??'Suggestion proche').' · '.h($x['n']??'').'</b>, '.(int)($x['sc']??0).' sur 100</p><div class="sc"><table class="tc">';
  foreach($x['c']as[$n,$e,$t])$h.='<tr><th scope="row">'.$n.'</th><td>'.h($t).'</td><td class="vr'.(['ok'=>'ok','ko'=>'ko'][$e]??'dt').'">'.($n==='Octets'&&$e==='ok'&&!str_starts_with($t,'Identique')?'Très proche':['ok'=>'Identique','ko'=>'Différent','part'=>'En partie','vide'=>'Manquant'][$e]).'</td></tr>';
  $h.='</table></div>'.($pris?'<p class="nt"><b>Chargé.</b> Contrôle-le, puis valide plus haut.</p>':($x['non']===''?'<form method="post">'.jeton().'<input type="hidden" name="a" value="sgcharge"><input type="hidden" name="id" value="'.$d['id'].'"><input type="hidden" name="t" value="'.$x['t'].'"><input type="hidden" name="s" value="'.$x['id'].'"><button class="btn g s">Charger ce MOD sur ce fichier</button></form>':'<p class="nt">Pour comparer seulement : '.h($x['non']).'.</p>')).'</section>';}
 return$h.'</div>';}
// Charge la paire choisie : le fichier est préparé et attend la validation de l'atelier
function sg_charge($d,$t,$id){global $C;if(!sg_ouvert($d))return'Ce dossier n’attend pas de fichier.';$b=f_lit($d['origine']);$r=sg_prepare($d,$b,$t==='r'?'r':'b',$id);if(isset($r['non']))return'Pas chargé : '.$r['non'].'.';
 [$out,$ck]=livre_ck($d,$r['out']);if(!empty($d['propose']))@unlink($C['donnees'].'/f/'.$d['propose']);q('UPDATE d SET propose=?,propose_j=NULL,raison=? WHERE id=? AND etat="atelier"',[f_ecrit($out),'paire suggérée chargée par toi, à contrôler avant d’envoyer',$d['id']]);
 ap_note($d['id'],['e'=>'pret']+$r['rap']+['ck'=>$ck,'sw'=>$d['sw'],'le'=>time()]);jn($d['id'],'Suggestion',1,'Tu as chargé « '.b_nom($r['rap']['fichier']).' ». Rien n’est envoyé au client.');return'Fichier préparé. Télécharge-le, contrôle-le, puis valide.';}
// Import « A_VERIFIER » : ce réglage ne part jamais tout seul. S'il avait déjà été appris, il est mis en pause aussi
function sg_pause($sha){$x=q('SELECT * FROM b WHERE sha=? AND genre="modifie"',[$sha])->fetch();if(!$x)return 0;q('UPDATE b SET pause=1,essaye=0 WHERE id=?',[$x['id']]);$m=null;foreach(q('SELECT id,m FROM r WHERE taille=? AND pause=0',[$x['taille']])->fetchAll()as$r){$m??=b_lit($x);if(f_lit($r['m'])===$m)q('UPDATE r SET pause=1 WHERE id=?',[$r['id']]);}return 1;}
