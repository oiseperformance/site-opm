<?php // Moteur : apprend une modification et la refait sur un fichier du même logiciel
// Numéros de logiciel hors Bosch : [calculateur si on ne le lit pas ailleurs, numéro principal, compléments]. La même liste sert dans la page du client.
const M_ID=[
 ['CRD','CRD[23][A-Z]?-[0-9A-Z]{3}-[0-9A-Z]{5,12}',['(?<!\\d)6519\\d00\\d{3}(?!\\d)']],
 ['DCM PSA','\\d[A-Z]PSA[A-Z]{3}_[A-Z]\\d{3}[A-Z]\\d{2}',['(?<!\\d)9[678]\\d{6}80(?!\\d)']],
 ['SID321','REB\\d{5}(?!\\d)',['(?<!\\d)237[01]\\d{5}[A-Z](?![0-9A-Z])']],
 ['','(?<!\\d)237[01]\\d{5}[A-Z](?![0-9A-Z])',['ZRF[A-Z]\\d{3}[A-Z]\\d{6}']],
 ['','(?:0[1-9][A-Z]|(?<![0-9A-Z])(?:1K|3G|4[FGL]|5[GQ]|7N|8[KREUVW])[0-9])(?:906|907|997)\\d{3}[A-Z]{0,2}(?![0-9A-Z])',['CAS[A-Z][0-9A-Z]{4}']],
 ['','[0-9A-Z]{4}-12A650-[A-Z]{2}(?![A-Z])',[]],
 ['DENSO','(?<!\\d)89663-[0-9A-Z]{5}(?![0-9A-Z])',[]]];
const M_CAS=['CASM2'=>'PCR2.1','CASN'=>'PPD1','CASA'=>'SIMOS10','CASC'=>'SIMOS18','ZRF'=>'SID310'];
function m_ident(string $b): array {
  $u=function($r)use($b){preg_match_all($r,$b,$m);$x=array_values(array_unique($m[0]));sort($x);return $x;};
  $e=$u('/(?:EDC1[5-7][A-Z_]*\d*(?:CP\d+)?|MEV?D17[._]?\d*(?:\.\d+)*|M[DG]1C[SP]\d{3}|SIMOS ?\d+|SID\d{3}|DCM\d\.\d\w?)/');usort($e,fn($x,$y)=>strlen($y)-strlen($x));
  $ecu=str_replace('_','',$e[0]??'');$sw=$u('/(?:1037|10SW)\d{6}/');
  if(!$sw)foreach(M_ID as[$n,$r,$plus]){if(!($sw=array_slice($u('/'.$r.'/'),0,4)))continue;foreach($plus as$p)$sw=array_merge($sw,array_slice($u('/'.$p.'/'),0,4));if($ecu==='')$ecu=$n==='CRD'?substr($sw[0],0,4):$n;foreach(M_CAS as$k=>$v)if($ecu===''&&preg_grep('/^'.$k.'/',$sw))$ecu=$v;break;}
  return ['ecu'=>$ecu,'hw'=>$u('/028[01]\d{6}|0261[A-Z0-9]\d{5}/')[0]??'','sw'=>implode(' + ',$sw)];
}
function m_apprendre(string $o,string $m): array {
  if(strlen($o)!==strlen($m))return['err'=>'Les deux fichiers n’ont pas la même taille.'];
  $x=$o^$m;$L=strlen($x);$n=$L-substr_count($x,"\0");
  if(!$n)return['err'=>'Les deux fichiers sont identiques.'];if($n>$L*.15)return['err'=>'Plus de 15 % du fichier change : ce ne sont pas deux versions de la même lecture.'];
  $z=[];$p=0;while($p<$L){$p+=strspn($x,"\0",$p);if($p>=$L)break;$f=$p+strcspn($x,"\0",$p);if($z&&$p-end($z)[1]<=16)$z[count($z)-1][1]=$f;else $z[]=[$p,$f];$p=$f;}
  return m_ident($o)+['n'=>$n,'z'=>$z];
}
function m_appliquer(string $o,string $m,array $z,string $sw,string $b): array {
  if(strlen($b)!==strlen($o))return['non'=>'taille différente'];
  $x=$b^$o;$n=strlen($x)-substr_count($x,"\0");
  if($n){$i=m_ident($b);$h=m_ident($o)['hw'];if($h!==''&&$i['hw']!==''&&$h!==$i['hw'])return['non'=>'autre référence hardware'];if($i['sw']!==$sw)return['non'=>$sw===''||$i['sw']===''?'version du logiciel non lisible':'autre version du logiciel'];
    // Numéro illisible des deux côtés : le reste du fichier doit être presque identique et le patch assez grand pour être sûr
    if($sw===''&&($n>strlen($b)*.005||array_sum(array_map(fn($q)=>$q[1]-$q[0],$z))<200))return['non'=>'version du logiciel non lisible'];
    foreach($z as[$i,$f])if(trim(substr($x,max(0,$i-32),$f-$i+32+min(32,$i)),"\0")!=='')return['non'=>'les réglages à modifier sont déjà différents'];
    if($n>strlen($b)*.01)return['non'=>'trop de différences avec le fichier appris'];}
  foreach($z as[$i,$f])$b=substr_replace($b,substr($m,$i,$f-$i),$i,$f-$i);return['out'=>$b,'ecart'=>$n];
}
