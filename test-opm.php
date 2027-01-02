<?php
if(PHP_SAPI!=='cli')exit;
$tmp=sys_get_temp_dir().'/opm-ci-'.bin2hex(random_bytes(10));
if(!mkdir($tmp,0700))throw new RuntimeException('fixture');
putenv('FS_DONNEES='.$tmp);
require __DIR__.'/fichiers-prive/lib.php';
if($C['donnees']!==$tmp||fx_actif())throw new RuntimeException('Configuration de test incorrecte');
function n1($s,$a=[]){return(int)(q($s,$a)->fetch(PDO::FETCH_NUM)[0]??0);}
function check_opm($v,$msg){if(!$v)throw new RuntimeException($msg);}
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
q("INSERT INTO u(id,mail,admin,credits) VALUES(55,'test@example.invalid',1,200)");
function op_fixture($id,$b,$price=80){
 q('INSERT INTO d(id,u,prix,etat,presta,origine,sha,remarque,voiture,sw,flux,ref,hw,ecu,cree) VALUES(?,55,?,"atelier","s1",?,?,"","test","","auto","","","",?)',[$id,$price,f_ecrit($b),hash('sha256',$b),time()]);
 if($price)q("INSERT INTO c(d,u,n,etat,motif) VALUES(?,55,?,'r','Réservé')",[$id,-$price]);
 return q('SELECT * FROM d WHERE id=?',[$id])->fetch();
}
$bad=op_fixture(7,'abc');
check_opm(ap_traite2($bad,'abc')[0]==='manuel','lecture courte');
check_opm(q("SELECT etat FROM c WHERE d=7")->fetchColumn()==='r','réservation en attente');
$doc=op_fixture(8,$original);
check_opm(ap_traite2($doc,$modified)[0]==='manuel','empreinte du dépôt');
check_opm(livre($doc,$modified,'Atelier','Essai',0),'première livraison');
check_opm(!livre($doc,$modified,'Atelier','Essai',0),'pas de double livraison');
check_opm((int)q("SELECT COUNT(*) FROM c WHERE d=8 AND etat='d' AND n=-80")->fetchColumn()===1,'débit unique');
check_opm((int)q('SELECT COUNT(*) FROM v WHERE d=8')->fetchColumn()===1,'version unique');
$wrong=op_fixture(9,$original);
q('UPDATE c SET n=-60 WHERE d=9');
check_opm(!livre($wrong,$modified,'Atelier','Essai',0),'montant incorrect');
check_opm(q('SELECT etat FROM d WHERE id=9')->fetchColumn()==='atelier','blocage du rendu');
$bin=str_pad(' ECU EDC17C46 HW 0281018288 SW 1037123456 ',262144,'ABCD');
$mod=substr_replace($bin,str_repeat('XY',60),8192,120);
b_range($bin,'ci-ecu-original.bin','origine','CI');
b_range($mod,'ci-ecu-stage1.bin','modifie','CI');
$ori=q('SELECT * FROM b WHERE sha=?',[hash('sha256',$bin)])->fetch();
$cal=q('SELECT * FROM b WHERE sha=?',[hash('sha256',$mod)])->fetch();
check_opm($ori&&$cal,'paire importée');
q("UPDATE b SET droit=1,dem='s1',tags='',pause=0 WHERE id=?",[$cal['id']]);
$ticket=op_fixture(10,$bin);
$ticket['sw']=m_ident($bin)['sw'];
$ticket['hw']=m_ident($bin)['hw'];
$ticket['ecu']=m_ident($bin)['ecu'];
$match=ap_cherche($ticket,$bin);
check_opm(($match['out']??null)===$mod,'résultat local '.($match['non']??''));
check_opm(b_lit($ori)===$bin&&b_lit($cal)===$mod,'bibliothèque intacte');
$ticket['presta']='s1,e85';
check_opm(!isset(ap_cherche($ticket,$bin)['out']),'Stage seul ne couvre pas E85');
$ticket['presta']='s1';
ap_regle(['s1']);
$result=ap_traite2($ticket,$bin);
$log=ap_lu(q('SELECT * FROM d WHERE id=10')->fetch());
check_opm(($log['match']??'')==='Match exact SHA-256','preuve '.json_encode($log));
check_opm($result[0]==='livre'&&$result[1]===$mod,'livraison auto '.json_encode($log));
check_opm(q("SELECT etat FROM c WHERE d=10")->fetchColumn()==='d','débit après match');

copy(__DIR__.'/options-api.example.json',$tmp.'/options-api.json');
$mapping=fx_mapping();
$grid=['df','dg','da','dn','dk','dl','dv','dm','im','di','s1','s2','e85'];
check_opm(!array_diff($grid,array_keys($mapping)),'grille incomplète');
$ticket['remarque']='P0420';
$ticket['presta']='df,dg,da,di';
$repair=substr_replace($bin,str_repeat('JK',60),8192,120);
b_range($repair,'ci-correction.bin','modifie','CI');
$rid=q('SELECT id FROM b WHERE sha=?',[hash('sha256',$repair)])->fetchColumn();
q("UPDATE b SET droit=1,dem='',tags='',pause=0,paire=? WHERE id=?",[json_encode(['o'=>$ori['id'],'sur'=>1,'cp'=>0]),$rid]);
foreach(array_merge($grid,['df,dg,da,di','s1,dg,da','s2,e85'])as$choice){
 $ticket['presta']=$choice;
 $ticket['remarque']=op_demande($choice)?'P0420':'';
 $contract=fx_contrat($ticket,$bin);
 check_opm($contract&&$contract['options']===implode(',',fx_options($choice,$mapping)),'API '.$choice);
 if(!op_demande($choice))continue;
 $reg=implode(',',array_diff(explode(',',$choice),array_keys(OP_REP)));
 q('UPDATE b SET dem=? WHERE id=?',[$reg,$rid]);
 $demand=op_demande($choice);
 $ok=op_inscrit($rid,$demand,'P0420');
 check_opm(str_starts_with($ok,'Réparation enregistrée'),'validation '.$choice.' '.$ok);
 $found=op_reparation($ticket,$bin,$demand);
 check_opm(($found['out']??null)===$repair,'paire locale '.$choice.' '.($found['non']??''));
 check_opm(count(op_refs_reparation($demand,'P0420',$bin))===1,'index '.$choice);
 check_opm(!isset(op_reparation($ticket,$bin,'da,df')['out']),'demande différente');
 q('DELETE FROM op_rep');
}
check_opm(!fx_actif(),'aucune connexion externe');
echo "OK grille et combinaisons\n";
foreach(['s2','e85','s2,e85'] as $label){
 q("UPDATE b SET dem=? WHERE id=?",[$label,$cal['id']]);
 $ticket['presta']=$label;
 check_opm((ap_cherche($ticket,$bin)['out']??null)===$mod,'paire locale '.$label);
}
q("UPDATE b SET dem='s1' WHERE id=?",[$cal['id']]);
$ticket['presta']='s1';
$alternate=substr_replace($bin,'Z',200000,1);
$adapted=ap_cherche($ticket,$alternate);
check_opm(($adapted['out']??null)===substr_replace($mod,'Z',200000,1),'zone client préservée');
$initial=(int)q('SELECT COUNT(*) FROM b')->fetchColumn();
for($i=$initial;$i<1610;$i++){
 $bytes=sprintf('EDC17C46 HW 0281018288 SW 1037%06d ', $i).str_repeat('OPM',100);
 $sha=hash('sha256',$bytes);
 q("INSERT INTO b(nom,sha,taille,genre,sw) VALUES(?,?,?,'origine',?)",["ci-$i.bin",$sha,strlen($bytes),sprintf('1037%06d',$i)]);
 $id=$db->lastInsertId();
 ix_range(['id'=>$id,'nom'=>"ci-$i.bin",'taille'=>strlen($bytes)],$bytes);
}
check_opm(ix_bilan()['tous']===1610&&ix_manque()===0,'index complet de 1610 fiches');
echo "OK 1610 fiches synthétiques\n";
