<?php // Moteur : apprend une modification et la refait sur un fichier du même logiciel
function m_ident(string $b): array {
  $u=function($r)use($b){preg_match_all($r,$b,$m);$x=array_values(array_unique($m[0]));sort($x);return $x;};
  $e=$u('/(?:EDC1[5-7][A-Z_]*\d*(?:CP\d+)?|MEV?D17[._]?\d*(?:\.\d+)*|M[DG]1C[SP]\d{3}|SIMOS ?\d+|SID\d{3}|DCM\d\.\d\w?)/');usort($e,fn($x,$y)=>strlen($y)-strlen($x));
  return ['ecu'=>str_replace('_','',$e[0]??''),'hw'=>$u('/028[01]\d{6}|0261[A-Z0-9]\d{5}/')[0]??'','sw'=>implode(' + ',$u('/(?:1037|10SW)\d{6}/'))];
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
