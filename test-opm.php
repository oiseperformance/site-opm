<?php
if(PHP_SAPI!=='cli')exit;
$db=new PDO('sqlite::memory:');
$db->setAttribute(PDO::ATTR_ERRMODE,PDO::ERRMODE_EXCEPTION);
function q($sql,$args=[]){global $db;$s=$db->prepare($sql);$s->execute($args);return $s;}
function check_opm($v,$msg){if(!$v)throw new RuntimeException($msg);}
$db->exec('CREATE TABLE d(id INTEGER PRIMARY KEY);CREATE TABLE b(id INTEGER PRIMARY KEY,sha TEXT,genre TEXT,sw TEXT,taille INTEGER);CREATE TABLE r(id INTEGER PRIMARY KEY);CREATE TABLE c(id INTEGER PRIMARY KEY)');
require __DIR__.'/fichiers-prive/indexation.php';
require __DIR__.'/fichiers-prive/suggestion.php';
require __DIR__.'/fichiers-prive/autopatch.php';
$x=ix_du_nom('HW_0281018288_SW_1037123456_SW-Upg_12345678.bin');
check_opm($x===['h'=>['0281018288'],'s'=>['1037123456'],'u'=>['12345678']],'identifiants');
check_opm(ix_score($x,$x)[0]===100,'exact');
$y=$x;$y['h'][]='HW222222';
check_opm(ix_score($x,$y)[0]<100,'partiel');
check_opm(!sg_meme_demande('s1','s1,e85')&&sg_meme_demande('e85,s1','s1,e85'),'prestations');
q("INSERT INTO ix(id,v,hm,sm) VALUES(1,1,'HW123456','SW123456')");
ix_echec(1);
check_opm(q("SELECT COUNT(*) FROM ix WHERE id=1 AND hm='HW123456' AND sm='SW123456' AND sha=''")->fetchColumn()==1,'corrections');
$v=['hw'=>['0281018288'],'sw'=>'1037123456','up'=>['12345678']];
check_opm(ap_match_type('abc','abc',[])==='Match exact SHA-256','sha');
check_opm(ap_match_type('abc','abd',['c'=>$v,'s'=>$v])==='Match exact HW+SW','refs');
$w=$v;$w['up']=[];
check_opm(ap_match_type('abc','abd',['c'=>$v,'s'=>$w])==='Suggestion proche','upgrade');
check_opm(ap_match_type('abc','abcd',['c'=>$v,'s'=>$v])==='Suggestion proche','taille');
check_opm(!sg_meme_demande('s1,dg','s1,dg,da'),'option manquante');
check_opm(!sg_meme_demande('s1,dg,da','s1,dg'),'option en trop');
check_opm(op_demande('s1,dg,da')==='da,dg,s1','ordre des prestations');
check_opm(op_demande('s1,dg,dg')===''&&op_demande('s1,s2,dg')==='','demande invalide');
check_opm(op_codes("Codes défaut : P0123, P0001")==='P0001,P0123','codes');
check_opm(op_codes("P0123 autre panne")==='','remarque libre');
check_opm(op_codes("P0123")!==op_codes("P0124"),'code différent');
require __DIR__.'/fichiers-prive/external_api_provider.php';
$original=str_repeat('DATA',65536);
$modified=substr_replace($original,'TEST',100,4);
$meta=['ticket'=>'88','sha256'=>hash('sha256',$original),'options'=>'repair.dpf,repair.egr,repair.scr','codes'=>'P0123','taille'=>(string)strlen($original)];
$reply=$meta+['statut'=>'pret','protections_preservees'=>true,'sha256_resultat'=>hash('sha256',$modified),'fichier_base64'=>base64_encode($modified)];
function simulated_reply($reply,$meta){
 return fx_verifie(fx_lire([200,json_encode($reply),'application/json']),$meta);
}
check_opm(simulated_reply($reply,$meta)['out']===$modified,'API complète');
foreach(['ticket'=>'87','sha256'=>'abc','options'=>'repair.dpf','codes'=>'P0002','protections_preservees'=>false,'sha256_resultat'=>'incorrect','fichier_base64'=>'???']as$key=>$wrong){
 check_opm(isset(simulated_reply([$key=>$wrong]+$reply,$meta)['non']),'API refusée '.$key);
}
check_opm(isset(fx_lire([503,'',''])['non']),'API indisponible');
check_opm(fx_lire([202,'{"statut":"attente","id":"job-1"}','application/json'])['id']==='job-1','suivi');
check_opm(fx_options('da,dg,df',['da'=>'repair.scr','dg'=>'repair.egr','df'=>'repair.dpf'])===explode(',',$meta['options']),'mapping');
check_opm(fx_options('da,dg,df',['da'=>'repair.scr'])===[],'mapping incomplet');
check_opm(hash('sha256',$original)===$meta['sha256'],'original intact');
echo "OK\n";
