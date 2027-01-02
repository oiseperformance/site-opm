<?php // Index de la Biblio : calculateur, HW, SW et version (SW Upg) de chaque fichier, normalisés. Lecture seule : le .bin n’est jamais modifié.
// Règle : ce qui est lu dans le contenu peut appuyer un envoi automatique (verrou.php). Ce qui vient du nom, des familles ajoutées ici ou de ta saisie sert seulement à chercher et à suggérer.
$db->exec('CREATE TABLE IF NOT EXISTS ix(id INTEGER PRIMARY KEY,v INTEGER,sha TEXT,hb TEXT,sb TEXT,ub TEXT,hn TEXT,sn TEXT,un TEXT,hm TEXT DEFAULT "",sm TEXT DEFAULT "",k TEXT)');
const IX_V=3;
$db->exec('CREATE INDEX IF NOT EXISTS ix_sha_opm ON ix(sha,id)');
$db->exec('CREATE INDEX IF NOT EXISTS b_genre_taille_opm ON b(genre,taille,id)');
$db->exec('CREATE INDEX IF NOT EXISTS ix_refs_opm ON ix(hb,sb,ub)');
// Même clé pour « HW 0 281-018.288 » et « 0281018288 »
function ix_net($t){$t=strtoupper((string)$t);$t=preg_replace('/^\s*(?:HW|SW|UPG|REF|N°)\s*[:.]?\s*/u','',$t);return(string)preg_replace('/[^A-Z0-9]/','',$t);}
function ix_mots($l){$x=array_values(array_unique(array_filter(array_map('ix_net',is_array($l)?$l:explode(' + ',(string)$l)),fn($y)=>strlen($y)>=6)));sort($x);return$x;}
// Numéros des familles que le moteur ne lit pas : [type, motif, groupe]
const IX_M=[
 ['h','/(?<![0-9A-Z])(?:A2C\d{8,11}|A3C\d{10}|5W[SPK]\d{5}[A-Z]?)(?![0-9A-Z])/',0],   // Siemens, Continental
 ['h','/(?<!\d)820[01]\d{6}(?!\d)/',0],                                                // Renault
 ['h','/(?<!\d)000446\d{4}(?=00\d)/',0],                                               // Mercedes, camions
 ['h','/(?<![0-9A-Z])[A-Z0-9]{4}-18881-[A-Z](?![A-Z])/',0],                            // Mazda
 ['s','/CA[0-9A-Z]{6}[0-9A-Z]{4,6}00(10\d{6}A[A-Z])(?![0-9A-Z])/',1],                   // Siemens, Continental : calibration
 ['s','/X100(4[0-9A-Z]{8}S)[0-9A-Z]{0,3}X100/',1],                                     // BMW MSD8x
 ['s','/([PT]6[0-9A-Z]{6})_DELIV_\d/',1],                                              // Delphi DCM3.x
 ['s','/(?<![0-9A-Z])(?:0[A-Z]{2}|[1-8][0-9A-Z]{2})(?:906|907|997|927|300)\d{3}[A-Z]{0,2}(?![0-9A-Z])/',0], // groupe VAG, moteur et boîte
 ['s','/(?<![0-9A-Z])[0-9A-Z]{4}-12A650-[A-Z]{2,3}(?![A-Z])/',0],                       // Ford
 ['s','/(?<![0-9A-Z])[A-Z0-9]{4}-188K2-[A-Z](?![A-Z])/',0],                            // Mazda
 ['s','/(?<!\d)\d{3}448\d{4}(?=00\d)/',0],                                             // Mercedes, camions
 ['s','/(?<![0-9A-Z])237(?:01|03|10)-?(?=[0-9]{0,4}[A-Z])[0-9A-Z]{5}(?![0-9A-Z])/',0]];// Nissan
// Une calibration Continental seule, ou un numéro GM, quand la forme complète manque
const IX_S=['/(?<!\d)10\d{6}AA(?![0-9A-Z])/','/(?<![0-9A-Z])AA(12\d{6})(?!\d)/'];
function ix_plus($b,$t){$r=[];foreach(IX_M as[$k,$m,$g])if($k===$t&&!$r&&preg_match_all($m,$b,$x))$r=array_slice(array_values(array_unique($x[$g])),0,4);if(!$r&&$t==='s'&&strlen($b)>4096)foreach(IX_S as$m)if(!$r&&preg_match_all($m,$b,$x)&&count($y=array_unique(end($x)))===1)$r=array_values($y);return$r;}
function ix_contenu($b){$i=vr_id($b);$h=$i['hw']?:ix_plus($b,'h');$s=$i['sw']!==''?explode(' + ',$i['sw']):ix_plus($b,'s');return['h'=>ix_mots($h),'s'=>ix_mots($s),'u'=>array_values(array_diff(ix_mots($i['up']),ix_mots($s)))];}
// Dans le nom : les numéros Bosch et constructeur, et les deux références que l’outil de lecture écrit après « maps »
function ix_du_nom($n){$n=(string)$n;$h=$s=$u=[]; // Libellés explicites des outils. Ces valeurs restent des indices de recherche.
 if(preg_match_all('/(?:^|[^A-Z0-9])(HW|SW[ _-]*UPG(?:RADE)?|SW|UPG)[ :=_-]+([A-Z0-9]{6,24})(?![A-Z0-9]|-[A-Z0-9]{1,4}(?:[_. ]|$))/i',$n,$labels,PREG_SET_ORDER)){
  foreach($labels as $label){
   $ref=strtoupper($label[2]);
   if(!preg_match('/[0-9]/',$ref))continue;
   $type=strtoupper($label[1]);
   $n=str_replace($label[0],' ',$n);
   if($type==='HW')$h[]=$ref;
   elseif($type==='SW')$s[]=$ref;
   else $u[]=$ref;
  }
 }
 $t=preg_replace('/_/',' ',$n);
 if(preg_match_all('/(?<!\d)0[ .]?(?:281[ .]?\d{3}[ .]?\d{3}|261[ .]?[A-Z0-9]\d{2}[ .]?\d{3})(?!\d)/i',$t,$m))$h=array_merge($h,$m[0]);
 if(preg_match_all('/(?<![0-9A-Z])(?:1037\d{6}|10SW\d{6})(?!\d)/i',$t,$m))$s=array_merge($s,$m[0]);
 $s=array_merge($s,ix_plus(strtoupper($t),'s'));
 if(preg_match('/(?:maps|intflash|extflash)_(\d{7,10})_(\d{7,10})(?:_|\.|$)/i',$n,$m)&&!preg_match('/^20[12]\d/',$m[1])){if(str_contains(strtolower($n),'bmw'))[$h,$s]=[$h?:[$m[1]],$s?:[$m[2]]];else[$h,$u]=[$h?:[$m[1]],[$m[2]]];}
 return['h'=>ix_mots($h),'s'=>ix_mots($s),'u'=>ix_mots($u)];}
function ix_range($x,$b=null){$b??=b_lit($x);if(!is_string($b)||strlen($b)!==(int)$x['taille']){ix_echec($x['id']);return;}
 $c=ix_contenu($b);$n=ix_du_nom($x['nom']);$m=q('SELECT hm,sm FROM ix WHERE id=?',[$x['id']])->fetch()?:['hm'=>'','sm'=>''];$j=fn($l)=>implode(' + ',$l);
 q('INSERT OR REPLACE INTO ix(id,v,sha,hb,sb,ub,hn,sn,un,hm,sm,k)VALUES(?,?,?,?,?,?,?,?,?,?,?,?)',[$x['id'],IX_V,hash('sha256',$b),$j($c['h']),$j($c['s']),$j($c['u']),$j($n['h']),$j($n['s']),$j($n['u']),$m['hm'],$m['sm'],ix_cle([$c['h'],$c['s'],$c['u'],$n['h'],$n['s'],$n['u'],ix_mots($m['hm']),ix_mots($m['sm'])])]);}
function ix_cle($l){return' '.implode(' ',array_unique(array_merge(...$l))).' ';}
function ix_manque(){return n1('SELECT COUNT(*) FROM b LEFT JOIN ix ON ix.id=b.id WHERE ix.id IS NULL OR ix.v<'.IX_V);}
// Conserver les corrections manuelles et distinguer un échec d’une lecture sans identifiants.
// La version courante évite de relancer le même fichier en boucle. Ré-indexer permet un nouvel essai.
function ix_echec($id){
 q('INSERT INTO ix(id,v,sha,k) VALUES(?,?,?,?) ON CONFLICT(id) DO UPDATE SET
     v=excluded.v,sha=excluded.sha,k=excluded.k,hb=NULL,sb=NULL,ub=NULL,hn=NULL,sn=NULL,un=NULL',
     [(int)$id,IX_V,'','']);
}
function ix_suite($sec=6){$t=microtime(true);$n=0;foreach(q('SELECT b.id FROM b LEFT JOIN ix ON ix.id=b.id WHERE ix.id IS NULL OR ix.v<'.IX_V.' ORDER BY b.id LIMIT 400')->fetchAll()as$i){$x=q('SELECT * FROM b WHERE id=?',[$i['id']])->fetch();try{ix_range($x);}catch(Throwable$e){error_log('OPM index '.$i['id'].' : '.$e->getMessage());ix_echec($i['id']);}$n++;if(microtime(true)-$t>$sec)break;}return$n;}
// La fiche d’un fichier : contenu d’abord, puis ta saisie, puis le nom. o = d’où vient le numéro
function ix_fiche($id){$x=q('SELECT * FROM ix WHERE id=?',[(int)$id])->fetch();return ix_identite($x);}
function ix_identite($x){$v=['h'=>[],'s'=>[],'u'=>[],'oh'=>'','os'=>''];if(!$x)return$v;
 foreach(['h','s']as$k)foreach(['b'=>'fichier','m'=>'toi','n'=>'nom']as$c=>$o)if(($l=ix_mots($x[$k.$c]))&&!$v[$k]){$v[$k]=$l;$v['o'.$k]=$o;}$v['u']=ix_mots($x['ub'])?:ix_mots($x['un']);return$v;}
function ix_corrige($id,$h,$s){$x=q('SELECT * FROM b WHERE id=?',[(int)$id])->fetch();if(!$x)return false;if(!q('SELECT 1 FROM ix WHERE id=?',[$id])->fetch())ix_range($x);$f=fn($t)=>implode(' + ',ix_mots(preg_split('/[,;+]/',mb_substr((string)$t,0,120))));$i=q('SELECT * FROM ix WHERE id=?',[$id])->fetch();$i['hm']=$f($h);$i['sm']=$f($s);
 q('UPDATE ix SET hm=?,sm=?,k=? WHERE id=?',[$i['hm'],$i['sm'],ix_cle(array_map('ix_mots',[$i['hb'],$i['sb'],$i['ub'],$i['hn'],$i['sn'],$i['un'],$i['hm'],$i['sm']])),$id]);return true;}
// Recherche : chaque mot tapé, avec ou sans espaces et tirets
function ix_cherche($m){$k=ix_net($m);return strlen($k)>=4?'%'.$k.'%':'%#%';}
// Comparaison de deux identités. Rend [score sur 100, phrase]
function ix_score($c,$p){
 foreach(['h','s'] as $key){
  $c[$key]=array_values(array_unique($c[$key]));
  $p[$key]=array_values(array_unique($p[$key]));
 }
 $eh=array_intersect($c['h'],$p['h']);$es=array_intersect($c['s'],$p['s']);$ts=$es&&count($es)===count($c['s'])&&count($es)===count($p['s']);$h=!$c['h']||!$p['h']?'vide':($eh?'ok':'ko');$s=!$c['s']||!$p['s']?'vide':($ts?'ok':($es?'part':'ko'));
 $T=['ok|ok'=>[100,'HW + SW exact'],'vide|ok'=>[85,'SW exact, HW non lu'],'ok|part'=>[75,'HW identique, SW en partie'],'vide|part'=>[60,'SW en partie, HW non lu'],'ok|vide'=>[55,'HW identique, SW non lu'],'ok|ko'=>[50,'HW identique, SW différent'],'ko|ok'=>[40,'SW identique, HW différent'],'ko|part'=>[25,'SW en partie, HW différent'],'vide|vide'=>[10,'HW et SW non lus'],'vide|ko'=>[5,'SW différent, HW non lu'],'ko|vide'=>[5,'HW différent, SW non lu'],'ko|ko'=>[0,'HW et SW différents']];if($eh&&(count($eh)!==count($c['h'])||count($eh)!==count($p['h']))){
  return [min(70,$T[$h.'|'.$s][0]),'HW partiel, '.['ok'=>'SW exact','part'=>'SW partiel','ko'=>'SW différent','vide'=>'SW non lu'][$s]];
 }
 return$T[$h.'|'.$s];}
function ix_bilan(){$r=['tous'=>0,'hs'=>0,'s'=>0,'h'=>0,'rien'=>0,'fichier'=>0,'autre'=>0,'up'=>0];foreach(q('SELECT b.id i,ix.* FROM b LEFT JOIN ix ON ix.id=b.id')as$x){$r['tous']++;$h=$x['hb'].$x['hm'].$x['hn'];$s=$x['sb'].$x['sm'].$x['sn'];$r[$h!==''&&$s!==''?'hs':($s!==''?'s':($h!==''?'h':'rien'))]++;if($h.$s!=='')$r[$x['hb'].$x['sb']!==''?'fichier':'autre']++;if($x['ub'].$x['un']!=='')$r['up']++;}
 $r['echecs']= (int)q("SELECT COUNT(*) FROM ix JOIN b ON b.id=ix.id WHERE ix.v=? AND COALESCE(ix.sha,'')=''",[IX_V])->fetchColumn();
 $r['ecarts']= (int)q("SELECT COUNT(*) FROM ix JOIN b ON b.id=ix.id WHERE ix.v=? AND ix.sha<>'' AND ix.sha<>b.sha",[IX_V])->fetchColumn();
 $r['dbl']=(int)q('SELECT COALESCE(SUM(n-1),0) FROM (SELECT COUNT(*) n FROM ix JOIN b ON b.id=ix.id WHERE ix.sha!="" GROUP BY ix.sha HAVING n>1)')->fetchColumn();return$r;}
// Les empreintes de b sont uniques. Réparer les collisions de l’index sans effacer un fichier lié.
function ix_groupes(){
 return q("SELECT ix.sha, GROUP_CONCAT(ix.id) ids FROM ix JOIN b ON b.id=ix.id
  WHERE length(ix.sha)=64 GROUP BY ix.sha HAVING COUNT(*)>1 ORDER BY ix.sha LIMIT 25")->fetchAll();
}
function ix_doublons_admin(){
 $html='';
 foreach(ix_groupes() as $g){
  $html.='<p>SHA-256 <code>'.h(substr($g['sha'],0,16)).'…</code> ';
  foreach(explode(',',$g['ids']) as $id)$html.='<a href="?p=basef&amp;id='.(int)$id.'">#'.(int)$id.'</a> ';
  $html.='</p>';
 }
 if(!$html)return '';
 return '<details><summary>Inspecter les doublons SHA-256</summary>'.$html.
 '<form method="post">'.jeton().'<input type="hidden" name="a" value="ixnettoie"><button class="btn g">Nettoyer les doublons de l’index</button></form><p>Jusqu’à 25 groupes. Les fichiers identiques restent liés à leurs fiches pour vérification. Aucun binaire supprimé.</p></details>';
}
function ix_nettoie(){
 $n=0;
 foreach(ix_groupes() as $g)foreach(explode(',',$g['ids']) as $id){
  $x=q('SELECT * FROM b WHERE id=?',[(int)$id])->fetch();
  if(!$x||$x['sha']===$g['sha'])continue;
  try{
   $b=b_lit($x);
   if(!is_string($b)||strlen($b)!==(int)$x['taille']||hash('sha256',$b)!==$x['sha'])continue;
   ix_range($x,$b);$n++;
  }catch(Throwable $e){error_log('OPM contrôle index '.(int)$id);}
 }
 return $n;
}
function ix_bloc(){$r=ix_bilan();$m=ix_manque();return'<div class="bx" id="index"><h2 class="m">Index HW et SW</h2>'.op_admin().($m?'<p class="ann">'.$m.' fichiers pas encore indexés. Appuie sur « Ré-indexer » plus bas.</p>':'').'<div class="sc"><table class="tc"><tr><th>Fichiers de ta Biblio</th><th>Total</th></tr><tr><td><b>HW et SW trouvés</b></td><td>'.$r['hs'].'</td></tr><tr><td><b>SW trouvé, HW absent du fichier</b></td><td>'.$r['s'].'</td></tr><tr><td><b>HW trouvé, SW absent</b></td><td>'.$r['h'].'</td></tr><tr><td><b>Rien de lisible</b></td><td>'.$r['rien'].'</td></tr><tr><td><b>Version (SW Upg) trouvée</b></td><td>'.$r['up'].'</td></tr><tr><td><b>Doublons stricts (SHA-256)</b></td><td>'.$r['dbl'].ix_doublons_admin().'</td></tr><tr><td>Échecs d’indexation (à réessayer)</td><td>'.$r['echecs'].'</td></tr><tr><td>SHA-256 différent de celui de l’import</td><td>'.$r['ecarts'].'</td></tr></table></div><p class="nt" style="margin-top:14px">'.$r['fichier'].' lus dans le contenu, '.$r['autre'].' seulement dans le nom ou écrits par toi : ceux-là servent à suggérer, jamais à envoyer tout seul.</p>'.($r['rien']+$r['h']?'<a class="btn g" href="?p=sansid">Compléter les '.($r['rien']+$r['h']).' fichiers sans SW</a>':'').'</div>';}
function ix_page(){$L=q('SELECT b.* FROM b LEFT JOIN ix ON ix.id=b.id WHERE COALESCE(ix.sb,"")="" AND COALESCE(ix.sn,"")="" AND COALESCE(ix.sm,"")="" ORDER BY b.genre="modifie" DESC,b.marque,b.nom COLLATE NOCASE')->fetchAll();echo'<p><a href="?p=bilan">Bilan</a></p><h1 class="h">Fichiers sans SW lisible</h1><p class="mut">'.count($L).' fichiers. Écris le numéro collé sur le calculateur ou donné par ton outil. Il sert à retrouver le fichier et à te le suggérer. Il ne déclenche jamais un envoi.</p>';
 foreach($L as$x){$i=ix_fiche($x['id']);echo'<form class="bx" method="post">'.jeton().'<input type="hidden" name="a" value="ixcorrige"><input type="hidden" name="id" value="'.$x['id'].'"><b><a href="?p=basef&amp;id='.$x['id'].'">'.h(b_nom($x)).'</a></b><p class="mut">'.h(implode(', ',array_filter([BG[$x['genre']]??'',$x['marque'],$x['ecu'],taille_m($x['taille'])]))).'</p><div class="gr">'.champ('hw','HW','text','maxlength="60" autocomplete="off"',implode(', ',$i['h'])).champ('sw','SW','text','maxlength="60" autocomplete="off"','').'</div><button class="btn g s">Enregistrer</button></form>';}}
