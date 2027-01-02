<?php // API facultative, protocole JSON strict. Voir la documentation du portail.
const FX_ATTENTE=10800;
$db->exec('CREATE TABLE IF NOT EXISTS op_api_jobs(ticket INTEGER PRIMARY KEY,cree INTEGER NOT NULL)');
function fx_conf(){global $C;$f=$C['donnees'].'/fournisseur.json';return(is_file($f)?(json_decode((string)file_get_contents($f),true)?:[]):[])+['on'=>false,'url'=>'','garder'=>false];}
// La clé peut venir du serveur (variable OPM_API_CLE), sinon du fichier privé, hors du site et lisible par lui seul
function fx_cle(){global $C;if(($e=trim((string)getenv('OPM_API_CLE')))!=='')return$e;$f=$C['donnees'].'/cle-fournisseur';return is_file($f)?trim((string)file_get_contents($f)):'';}
function fx_actif(){$c=fx_conf();return$c['on']&&$c['url']!==''&&fx_cle()!=='';}
// Adresse publique en https seulement : jamais le serveur lui-même ni un réseau privé
function fx_url_ok($u){$p=parse_url((string)$u);if(!$p||($p['scheme']??'')!=='https'||empty($p['host'])||isset($p['user']))return false;$l=@gethostbynamel($p['host'])?:[];if(!$l)return false;foreach($l as$i)if(!filter_var($i,FILTER_VALIDATE_IP,FILTER_FLAG_NO_PRIV_RANGE|FILTER_FLAG_NO_RES_RANGE))return false;return true;}
function fx_appel($u,$corps=null,$cle=true,$max=25){if(!fx_url_ok($u))return[0,'',''];
 $host=parse_url($u,PHP_URL_HOST);$port=parse_url($u,PHP_URL_PORT)?:443;
 $ip=gethostbyname($host);
 if(!filter_var($ip,FILTER_VALIDATE_IP,FILTER_FLAG_IPV4|FILTER_FLAG_NO_PRIV_RANGE|FILTER_FLAG_NO_RES_RANGE))return[0,'',''];
 $c=curl_init($u);$o=[CURLOPT_RESOLVE=>[$host.':'.$port.':'.$ip],CURLOPT_RETURNTRANSFER=>1,CURLOPT_CONNECTTIMEOUT=>6,CURLOPT_TIMEOUT=>$max,CURLOPT_FOLLOWLOCATION=>0,CURLOPT_MAXFILESIZE=>25*1048576,CURLOPT_PROTOCOLS=>CURLPROTO_HTTPS,CURLOPT_HTTPHEADER=>$cle?['Authorization: Bearer '.fx_cle(),'Accept: application/json, application/octet-stream']:[]];if($corps!==null)$o+=[CURLOPT_POST=>1,CURLOPT_POSTFIELDS=>$corps];curl_setopt_array($c,$o);$r=curl_exec($c);return[(int)curl_getinfo($c,CURLINFO_RESPONSE_CODE),(string)$r,(string)curl_getinfo($c,CURLINFO_CONTENT_TYPE)];}
// Traduit la réponse du fournisseur : ['out'=>fichier], ['id'=>numéro à suivre] ou ['non'=>raison]
function fx_lire($r,$id=''){[$n,$b,$t]=$r;if($n===401||$n===403)return['non'=>'clé refusée'];if($n<200||$n>299)return['non'=>$n?'erreur '.$n:'pas de réponse'];if(stripos($t,'json')===false)return ['non'=>'réponse non structurée'];
 $j=json_decode($b,true);if(!is_array($j))return['non'=>'réponse illisible'];$s=$j['statut']??'';if($s==='attente'){$i=(string)($j['id']??$id);return preg_match('/^[\w\-]{1,80}$/',$i)?['id'=>$i]:['non'=>'numéro de suivi illisible'];}
 if($s!=='pret'||!is_string($j['fichier_base64']??null))return ['non'=>'solution indisponible'];
 $out=base64_decode($j['fichier_base64'],true);unset($j['fichier_base64']);
 return is_string($out)&&$out!==''?['out'=>$out,'preuve'=>$j]:['non'=>'contenu illisible'];
}
// Contrat de réparation. Les identifiants fournisseur sont définis dans un fichier privé.
// Les prestations non configurées ne quittent jamais l’atelier.
function fx_mapping(){
 global $C;
 $path=$C['donnees'].'/options-api.json';
 $map=is_file($path)?json_decode((string)file_get_contents($path),true):['s1'=>'s1','s2'=>'s2','e85'=>'e85','ec'=>'ec'];
 if(!is_array($map))return [];
 foreach($map as $code=>$name){
  if(!is_string($name)||!preg_match('/^[a-zA-Z0-9._-]{1,60}$/D',$name))return [];
  if(!in_array($code,['s1','s2','e85','ec'],true)&&(!isset(OP_REP[$code])||!str_starts_with($name,'repair.')))return [];
 }
 return count($map)===count(array_unique($map))?$map:[];
}
function fx_options($presta,$map){
 $keys=explode(',',$presta);
 if(count($keys)!==count(array_unique($keys))||array_diff($keys,array_keys($map)))return [];
 $out=array_map(fn($k)=>$map[$k],$keys);sort($out,SORT_STRING);return $out;
}
function fx_contrat($d,$b){
 $opts=fx_options($d['presta'],fx_mapping());
 $rep=op_demande($d['presta'])!=='';
 $codes=$rep?op_codes($d['remarque']):'';
 if(!$opts||($rep&&$codes==='')||(!$rep&&!isset(AP_DEM[$d['presta']])))return null;
 $i=vr_id($b);
 if(count($i['ecu'])!==1||count($i['hw'])!==1||$i['sw']==='')return null;
 return ['ticket'=>(string)$d['id'],'sha256'=>hash('sha256',$b),'options'=>implode(',',$opts),
  'codes'=>$codes,'taille'=>(string)strlen($b),'ecu'=>$i['ecu'][0],'hw'=>$i['hw'][0],
  'sw'=>$i['sw'],'sw_upg'=>implode(' + ',$i['up'])];
}
function fx_verifie($r,$attendu){
 if(isset($r['non'])||isset($r['id']))return $r;
 $j=$r['preuve']??[];
 foreach(['ticket','sha256','options','codes'] as $k){
  if(!isset($j[$k])||!is_string($j[$k])||$j[$k]!==$attendu[$k])return ['non'=>'référence, options ou codes non confirmés'];
 }
 if(($j['protections_preservees']??false)!==true)return ['non'=>'protections non confirmées'];
 $out=$r['out']??null;
 if(!is_string($out)||strlen($out)!==(int)$attendu['taille']||
    hash('sha256',$out)!==($j['sha256_resultat']??'')||$attendu['sha256']===$j['sha256_resultat'])
  return ['non'=>'empreinte ou taille de la réponse incorrecte'];
 return ['out'=>$out];
}
function fx_demande($d,$b,$attendu){
 $f=tempnam(sys_get_temp_dir(),'opm');
 if(!$f)return ['non'=>'stockage temporaire indisponible'];
 try{
  if(file_put_contents($f,$b,LOCK_EX)!==strlen($b))return ['non'=>'écriture temporaire incomplète'];
  $payload=$attendu+['fichier'=>new CURLFile($f,'application/octet-stream','lecture.bin')];
  return fx_verifie(fx_lire(fx_appel(fx_conf()['url'],$payload)),$attendu);
 }finally{@unlink($f);}
}
// Un fichier reçu passe les mêmes contrôles que les autres. Un doute, et il attend ta validation
function fx_recu($d,$b,$m){global $C;$non=fn($x)=>fx_manuel($d,$x);if(strlen($m)!==strlen($b))return$non('fichier reçu d’une autre taille');if($m===$b)return$non('fichier reçu identique à l’original');$i=m_ident($m);if($d['sw']!==''&&$i['sw']!==$d['sw'])return$non('fichier reçu d’un autre logiciel');$e=ing_controle($b,$m);if($e['stop'])return$non($e['stop']);
 $z=c_zones($b,$m);$n=strlen($b)-substr_count($b^$m,"\0");$cp=c_coupe($b,$m);$v=verrou($b,$b,$m,$d);if($v['stop'])return$non(vr_phrase($v['stop']));$sur=$cp===0&&$n<strlen($b)*.03&&!$v['doute'];[$out,$ck]=livre_ck($d,$m);$rep=op_demande($d['presta'])!=='';
 if($m!==$out||($rep&&$ck!=='Corrigé'))return $non('checksum à vérifier');
 $rap=['match'=>'Réponse API vérifiée','src'=>'Fournisseur','fichier'=>'Reçu de '.(parse_url(fx_conf()['url'],PHP_URL_HOST)?:'l’API fournisseur'),'origine'=>'','n'=>$n,'z'=>count($z),'sur'=>$sur?1:0,'cp'=>$cp,'route'=>0,'ck'=>$ck,'sw'=>$d['sw'],'le'=>time(),'fxe'=>1]+($v['doute']?['vr'=>$v['doute']]:[]);$GLOBALS['VR_OK']=$sur?$d['id'].'|'.hash('sha256',$m):'';
 if($sur&&($rep||ap_mode($d['presta'])==='auto')&&livre($d,$m,'Moteur',ap_message($d),1)){ap_note($d['id'],['e'=>'livre','mode'=>'auto']+$rap);if(!$rep&&fx_conf()['garder'])fx_range($d,$b,$m);return['livre',$out];}
 return $non('contrôle atelier nécessaire');}
function fx_manuel($d,$x){$t='Contrôle atelier nécessaire';if(!q('UPDATE d SET raison=? WHERE id=? AND etat="atelier"',[$t,$d['id']])->rowCount())return['manuel',null];$t.=' : '.$x;ap_note($d['id'],['e'=>'manuel','non'=>$t,'fxe'=>1,'le'=>time()]);return['manuel',null];}
function fx_range($d,$b,$m){$h=hash('sha256',$m);$k=date('YmdHis');b_range($b,$d['voiture'].' '.$k,'origine','Ticket '.$d['id']);if(!b_range($m,$d['voiture'].' '.$k.' '.ap_nom($d['presta']).', fournisseur','modifie','Ticket '.$d['id']))return;q('UPDATE b SET dem=?,tags="",droit=1,cat=NULL WHERE sha=?',[$d['presta'],$h]);ap_range_cat();}
// Appelé quand la Biblio n'a pas le réglage. Rend null si le fournisseur ne sert pas ici
function fx_essaie($d,$b){if(!fx_actif()||($d['flux']??'')==='manuel'||$d['sw']===''||!empty($d['rev'])||$d['ref']==='ESSAI')return null;$a=json_decode((string)(q('SELECT ap FROM d WHERE id=?',[$d['id']])->fetch()['ap']??''),true)?:[];if(!empty($a['fxe']))return null; // une seule commande par ticket
 $attendu=fx_contrat($d,$b);if(!$attendu)return null;
 if(!q('INSERT OR IGNORE INTO op_api_jobs(ticket,cree) VALUES(?,?)',[$d['id'],time()])->rowCount())return null;
 ap_note($d['id'],['e'=>'manuel','non'=>'traitement en cours','fxe'=>1,'le'=>time()]);
 try{$r=fx_demande($d,$b,$attendu);}catch(Throwable $e){return fx_manuel($d,'service indisponible');}
 if(isset($r['out']))return fx_recu($d,$b,$r['out']);if(isset($r['non']))return fx_manuel($d,$r['non']);
 $t='Traitement en attente';q('UPDATE d SET raison=? WHERE id=?',[$t,$d['id']]);ap_note($d['id'],['e'=>'manuel','non'=>$t,'fxe'=>1,'fx'=>$r['id'],'contrat'=>hash('sha256',json_encode([$attendu,fx_conf()['url']])),'fxt'=>time(),'le'=>time()]);return['manuel',null];}
// Suit les commandes en attente, au plus une fois toutes les 15 secondes
function fx_suivi(){global $C;if(!fx_actif())return;$f=$C['donnees'].'/fx-suivi';if(is_file($f)&&time()-filemtime($f)<(getenv('FS_TEST_API')?1:15))return;@touch($f);
 foreach(q('SELECT * FROM d WHERE etat="atelier" AND ap LIKE \'%"fx":%\' ORDER BY id LIMIT 4')->fetchAll()as$d){$a=ap_lu($d);if(empty($a['fx']))continue;if(time()-$a['fxt']>FX_ATTENTE){fx_manuel($d,'pas de réponse en 3 heures');continue;}$b=f_lit($d['origine']);$attendu=fx_contrat($d,$b);
 if(!$attendu||($a['contrat']??'')!==hash('sha256',json_encode([$attendu,fx_conf()['url']]))||$d['rev']||$d['flux']==='manuel'){fx_manuel($d,'demande modifiée');continue;}
 $r=fx_verifie(fx_lire(fx_appel(rtrim(fx_conf()['url'],'/').'/'.$a['fx'],null,true,8),$a['fx']),$attendu);if(isset($r['out']))fx_recu($d,$b,$r['out']);elseif(isset($r['non'])&&!preg_match('/^(erreur 5|pas de r)/u',$r['non']))fx_manuel($d,$r['non']);}}
function fx_bloc(){$c=fx_conf();return'<div class="bx" id="fournisseur"><h2 class="m">API Fournisseur</h2><p><span class="st'.(fx_actif()?' ec':'').'">'.(fx_actif()?'ON':'OFF').'</span></p><p class="mut">Sans solution locale, seules les prestations configurées sont envoyées. Réponse JSON et empreintes contrôlées avant livraison. En cas d’échec, le ticket passe en manuel.</p><form method="post" autocomplete="off">'.jeton().'<input type="hidden" name="a" value="fournisseur"><label class="ck"><input type="checkbox" name="on"'.($c['on']?' checked':'').'><span>Activer le fournisseur</span></label><label class="fl">Adresse de l’API<input name="url" type="url" maxlength="300" placeholder="https://" value="'.h($c['url']).'"></label><label class="fl">Clé API<input name="cle" type="password" maxlength="500" autocomplete="new-password" placeholder="'.(fx_cle()!==''?'Clé enregistrée, laisse vide pour la garder':'Colle ta clé').'"></label><label class="ck"><input type="checkbox" name="garder"'.($c['garder']?' checked':'').'><span>Ranger les fichiers reçus dans ma Biblio. Mon contrat avec le fournisseur me permet de les réutiliser.</span></label><div class="acts"><button class="btn">Enregistrer</button><button class="btn g" name="essai" value="1">Tester la connexion</button></div></form></div>';}
