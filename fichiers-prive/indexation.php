<?php // Index de la Biblio : calculateur, HW, SW et version (SW Upg) de chaque fichier, normalisés. Lecture seule : le .bin n’est jamais modifié.
// Règle : ce qui est lu dans le contenu peut appuyer un envoi automatique (verrou.php). Ce qui vient du nom, des familles ajoutées ici ou de ta saisie sert seulement à chercher et à suggérer.
$db->exec('CREATE TABLE IF NOT EXISTS ix(id INTEGER PRIMARY KEY,v INTEGER,sha TEXT,hb TEXT,sb TEXT,ub TEXT,hn TEXT,sn TEXT,un TEXT,hm TEXT DEFAULT "",sm TEXT DEFAULT "",k TEXT)');
const IX_V=1;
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
function ix_du_nom($n){$n=(string)$n;$h=$s=$u=[];$t=preg_replace('/_/',' ',$n);
 if(preg_match_all('/(?<!\d)0[ .]?(?:281[ .]?\d{3}[ .]?\d{3}|261[ .]?[A-Z0-9]\d{2}[ .]?\d{3})(?!\d)/i',$t,$m))$h=$m[0];
 if(preg_match_all('/(?<![0-9A-Z])(?:1037\d{6}|10SW\d{6})(?!\d)/i',$t,$m))$s=$m[0];
 if(!$s)$s=ix_plus(strtoupper($t),'s');
 if(preg_match('/(?:maps|intflash|extflash)_(\d{7,10})_(\d{7,10})(?:_|\.|$)/i',$n,$m)&&!preg_match('/^20[12]\d/',$m[1])){if(str_contains(strtolower($n),'bmw'))[$h,$s]=[$h?:[$m[1]],$s?:[$m[2]]];else[$h,$u]=[$h?:[$m[1]],[$m[2]]];}
 return['h'=>ix_mots($h),'s'=>ix_mots($s),'u'=>ix_mots($u)];}
function ix_range($x,$b=null){$b??=b_lit($x);if(!is_string($b))return;$c=ix_contenu($b);$n=ix_du_nom($x['nom']);$m=q('SELECT hm,sm FROM ix WHERE id=?',[$x['id']])->fetch()?:['hm'=>'','sm'=>''];$j=fn($l)=>implode(' + ',$l);
 q('INSERT OR REPLACE INTO ix(id,v,sha,hb,sb,ub,hn,sn,un,hm,sm,k)VALUES(?,?,?,?,?,?,?,?,?,?,?,?)',[$x['id'],IX_V,hash('sha256',$b),$j($c['h']),$j($c['s']),$j($c['u']),$j($n['h']),$j($n['s']),$j($n['u']),$m['hm'],$m['sm'],ix_cle([$c['h'],$c['s'],$c['u'],$n['h'],$n['s'],$n['u'],ix_mots($m['hm']),ix_mots($m['sm'])])]);}
function ix_cle($l){return' '.implode(' ',array_unique(array_merge(...$l))).' ';}
function ix_manque(){return n1('SELECT COUNT(*) FROM b LEFT JOIN ix ON ix.id=b.id WHERE ix.id IS NULL OR ix.v<'.IX_V);}
function ix_suite($sec=6){$t=microtime(true);$n=0;foreach(q('SELECT b.id FROM b LEFT JOIN ix ON ix.id=b.id WHERE ix.id IS NULL OR ix.v<'.IX_V.' ORDER BY b.id LIMIT 400')->fetchAll()as$i){$x=q('SELECT * FROM b WHERE id=?',[$i['id']])->fetch();try{ix_range($x);}catch(Throwable$e){error_log('OPM index '.$i['id'].' : '.$e->getMessage());q('INSERT OR REPLACE INTO ix(id,v,sha,k)VALUES(?,?,"","")',[$i['id'],IX_V]);}$n++;if(microtime(true)-$t>$sec)break;}return$n;}
// La fiche d’un fichier : contenu d’abord, puis ta saisie, puis le nom. o = d’où vient le numéro
function ix_fiche($id){$x=q('SELECT * FROM ix WHERE id=?',[(int)$id])->fetch();$v=['h'=>[],'s'=>[],'u'=>[],'oh'=>'','os'=>''];if(!$x)return$v;
 foreach(['h','s']as$k)foreach(['b'=>'fichier','m'=>'toi','n'=>'nom']as$c=>$o)if(($l=ix_mots($x[$k.$c]))&&!$v[$k]){$v[$k]=$l;$v['o'.$k]=$o;}$v['u']=ix_mots($x['ub'])?:ix_mots($x['un']);return$v;}
function ix_corrige($id,$h,$s){$x=q('SELECT * FROM b WHERE id=?',[(int)$id])->fetch();if(!$x)return false;if(!q('SELECT 1 FROM ix WHERE id=?',[$id])->fetch())ix_range($x);$f=fn($t)=>implode(' + ',ix_mots(preg_split('/[,;+]/',mb_substr((string)$t,0,120))));$i=q('SELECT * FROM ix WHERE id=?',[$id])->fetch();$i['hm']=$f($h);$i['sm']=$f($s);
 q('UPDATE ix SET hm=?,sm=?,k=? WHERE id=?',[$i['hm'],$i['sm'],ix_cle(array_map('ix_mots',[$i['hb'],$i['sb'],$i['ub'],$i['hn'],$i['sn'],$i['un'],$i['hm'],$i['sm']])),$id]);return true;}
// Recherche : chaque mot tapé, avec ou sans espaces et tirets
function ix_cherche($m){$k=ix_net($m);return strlen($k)>=4?'%'.$k.'%':'%#%';}
// Comparaison de deux identités. Rend [score sur 100, phrase]
function ix_score($c,$p){$eh=array_intersect($c['h'],$p['h']);$es=array_intersect($c['s'],$p['s']);$ts=$es&&count($es)===count($c['s'])&&count($es)===count($p['s']);$h=!$c['h']||!$p['h']?'vide':($eh?'ok':'ko');$s=!$c['s']||!$p['s']?'vide':($ts?'ok':($es?'part':'ko'));
 $T=['ok|ok'=>[100,'HW + SW exact'],'vide|ok'=>[85,'SW exact, HW non lu'],'ok|part'=>[75,'HW identique, SW en partie'],'vide|part'=>[60,'SW en partie, HW non lu'],'ok|vide'=>[55,'HW identique, SW non lu'],'ok|ko'=>[50,'HW identique, SW différent'],'ko|ok'=>[40,'SW identique, HW différent'],'ko|part'=>[25,'SW en partie, HW différent'],'vide|vide'=>[10,'HW et SW non lus'],'vide|ko'=>[5,'SW différent, HW non lu'],'ko|vide'=>[5,'HW différent, SW non lu'],'ko|ko'=>[0,'HW et SW différents']];return$T[$h.'|'.$s];}
function ix_bilan(){$r=['tous'=>0,'hs'=>0,'s'=>0,'h'=>0,'rien'=>0,'fichier'=>0,'autre'=>0,'up'=>0];foreach(q('SELECT b.id i,ix.* FROM b LEFT JOIN ix ON ix.id=b.id')as$x){$r['tous']++;$h=$x['hb'].$x['hm'].$x['hn'];$s=$x['sb'].$x['sm'].$x['sn'];$r[$h!==''&&$s!==''?'hs':($s!==''?'s':($h!==''?'h':'rien'))]++;if($h.$s!=='')$r[$x['hb'].$x['sb']!==''?'fichier':'autre']++;if($x['ub'].$x['un']!=='')$r['up']++;}
 $r['dbl']=(int)q('SELECT COALESCE(SUM(n-1),0) FROM (SELECT COUNT(*) n FROM ix JOIN b ON b.id=ix.id WHERE ix.sha!="" GROUP BY ix.sha HAVING n>1)')->fetchColumn();return$r;}
function ix_bloc(){$r=ix_bilan();$m=ix_manque();return'<div class="bx" id="index"><h2 class="m">Index HW et SW</h2>'.($m?'<p class="ann">'.$m.' fichiers pas encore indexés. Appuie sur « Ré-indexer » plus bas.</p>':'').'<div class="sc"><table class="tc"><tr><th>Fichiers de ta Biblio</th><th>Total</th></tr><tr><td><b>HW et SW trouvés</b></td><td>'.$r['hs'].'</td></tr><tr><td><b>SW trouvé, HW absent du fichier</b></td><td>'.$r['s'].'</td></tr><tr><td><b>HW trouvé, SW absent</b></td><td>'.$r['h'].'</td></tr><tr><td><b>Rien de lisible</b></td><td>'.$r['rien'].'</td></tr><tr><td><b>Version (SW Upg) trouvée</b></td><td>'.$r['up'].'</td></tr><tr><td><b>Doublons stricts (SHA-256)</b></td><td>'.$r['dbl'].'</td></tr></table></div><p class="nt" style="margin-top:14px">'.$r['fichier'].' lus dans le contenu, '.$r['autre'].' seulement dans le nom ou écrits par toi : ceux-là servent à suggérer, jamais à envoyer tout seul.</p>'.($r['rien']+$r['h']?'<a class="btn g" href="?p=sansid">Compléter les '.($r['rien']+$r['h']).' fichiers sans SW</a>':'').'</div>';}
function ix_page(){$L=q('SELECT b.* FROM b LEFT JOIN ix ON ix.id=b.id WHERE COALESCE(ix.sb,"")="" AND COALESCE(ix.sn,"")="" AND COALESCE(ix.sm,"")="" ORDER BY b.genre="modifie" DESC,b.marque,b.nom COLLATE NOCASE')->fetchAll();echo'<p><a href="?p=bilan">Bilan</a></p><h1 class="h">Fichiers sans SW lisible</h1><p class="mut">'.count($L).' fichiers. Écris le numéro collé sur le calculateur ou donné par ton outil. Il sert à retrouver le fichier et à te le suggérer. Il ne déclenche jamais un envoi.</p>';
 foreach($L as$x){$i=ix_fiche($x['id']);echo'<form class="bx" method="post">'.jeton().'<input type="hidden" name="a" value="ixcorrige"><input type="hidden" name="id" value="'.$x['id'].'"><b><a href="?p=basef&amp;id='.$x['id'].'">'.h(b_nom($x)).'</a></b><p class="mut">'.h(implode(', ',array_filter([BG[$x['genre']]??'',$x['marque'],$x['ecu'],taille_m($x['taille'])]))).'</p><div class="gr">'.champ('hw','HW','text','maxlength="60" autocomplete="off"',implode(', ',$i['h'])).champ('sw','SW','text','maxlength="60" autocomplete="off"','').'</div><button class="btn g s">Enregistrer</button></form>';}}
