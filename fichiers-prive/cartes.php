<?php // Cartographe : reconnaît les cartes modifiées dans une paire, les retrouve dans une autre version du même calculateur et y refait le réglage.
// Carte Bosch 16 bits : nombre de colonnes, nombre de lignes, axe X, axe Y, valeurs.
function c_lit($b,$p,$n,$f){return array_values(unpack($f.$n,substr($b,$p,2*$n)));}
function c_sg($v){return$v>32767?$v-65536:$v;}
function c_monte($t){for($i=1;$i<count($t);$i++)if(c_sg($t[$i])<=c_sg($t[$i-1]))return false;return true;}
function c_trouve($o,$a,$z,$f){$a&=~1;for($p=$a-24;$p>=max(0,$a-2200);$p-=2){$h=$f==='v'?[ord($o[$p])|ord($o[$p+1])<<8,ord($o[$p+2])|ord($o[$p+3])<<8]:[ord($o[$p])<<8|ord($o[$p+1]),ord($o[$p+2])<<8|ord($o[$p+3])];[$x,$y]=$h;
  if($x<4||$y<4||$x>32||$y>32)continue;$s=$p+4+2*($x+$y);if($s>$a||$s+2*$x*$y<$z)continue;if(c_monte(c_lit($o,$p+4,$x,$f))&&c_monte(c_lit($o,$p+4+2*$x,$y,$f)))return[$p,$x,$y,$s];}return null;}
function c_zones($o,$m){$x=$o^$m;$L=strlen($x);$z=[];$p=0;while($p<$L){$p+=strspn($x,"\0",$p);if($p>=$L)break;$f=$p+strcspn($x,"\0",$p);if($z&&$p-end($z)[1]<=2)$z[count($z)-1][1]=$f;else$z[]=[$p,$f];$p=$f;}return$z;}
// Blocs mis à zéro ou au maximum : fonction coupée (codes défaut, dépollution…), jamais reprise
function c_coupe($o,$m){$n=0;foreach(c_zones($o,$m)as[$a,$f]){if($f-$a<4)continue;$v=substr($m,$a,$f-$a);if(trim($v,"\0")===''||trim($v,"\xFF")==='')$n++;}return$n;}
// Cartes propres d'une paire. Rend [format, cartes, zones hors cartes]
function c_cartes($o,$m){$meil=['v',[],0];if(strlen($o)!==strlen($m))return$meil;$z=c_zones($o,$m);if(count($z)>4000)return$meil;
 foreach(['v','n']as$f){$c=[];$h=0;foreach($z as[$a,$e]){if($c){$d=end($c);if($a>=$d[3]&&$e<=$d[3]+2*$d[1]*$d[2])continue;}$k=c_trouve($o,$a,$e,$f);if($k)$c[$k[0]]=$k;else$h++;}
  $c=array_filter($c,function($k)use($o,$m,$f){$n=$k[1]*$k[2];$A=c_lit($o,$k[3],$n,$f);$B=c_lit($m,$k[3],$n,$f);$ch=0;foreach($A as$i=>$v)if($v!==$B[$i]){$ch++;if($B[$i]===65535||($B[$i]===0&&abs(c_sg($v))>20))return false;if((c_sg($v)<0)!==(c_sg($B[$i])<0))return false;}return$ch>=max(3,$n*.03)&&count(array_unique($A))>4;});
  if(count($c)>count($meil[1]))$meil=[$f,array_values($c),$h];}return$meil;}
// Refait le réglage dans $b. Rend ['out','cartes','total','hors'] ou ['non']
function c_transpose($o,$m,$b){[$f,$C,$h]=c_cartes($o,$m);$T=count($C);if($T<3)return['non'=>'pas assez de cartes reconnues dans l’exemple'];$r=[];$dec=null;$pris=[];$out=$b;
 foreach($C as[$p,$x,$y,$s]){$n=$x*$y;$e=substr($o,$p,$s-$p);$A=c_lit($o,$s,$n,$f);$k=[];for($i=strpos($b,$e);$i!==false&&count($k)<400;$i=strpos($b,$e,$i+2)){if(isset($pris[$i])||$i+strlen($e)+2*$n>strlen($b))continue;$V=c_lit($b,$i+strlen($e),$n,$f);$d=0;$q=0;foreach($A as$j=>$v){$d+=abs(c_sg($V[$j])-c_sg($v));$q+=abs(c_sg($v));}$ec=$q?$d/$q:9;if($ec<.3)$k[$i]=[$ec,$V];}
  if(!$k)continue;uksort($k,function($a,$c)use($k,$p,$dec){$g=fn($i)=>$dec===null?$k[$i][0]:abs($i-$p-$dec)/4096+$k[$i][0];return$g($a)<=>$g($c);});$i=array_key_first($k);if($dec===null&&count($k)>1&&abs($k[$i][0]-array_values($k)[1][0])<.005){$r['tard'][]=[$p,$x,$y,$s];continue;}$dec=$i-$p;$pris[$i]=1;$r['ok'][]=[$p,$x,$y,$s,$i,$k[$i][1],$k[$i][0]];}
 if($dec===null)$dec=0;foreach($r['tard']??[]as[$p,$x,$y,$s]){$i=$p+$dec;$e=substr($o,$p,$s-$p);if(!isset($pris[$i])&&substr($b,$i,strlen($e))===$e){$pris[$i]=1;$r['ok'][]=[$p,$x,$y,$s,$i,c_lit($b,$i+strlen($e),$x*$y,$f),0];}}
 $ok=$r['ok']??[];$rap=[];if(count($ok)<max(3,ceil($T*.85)))return['non'=>count($ok).' cartes retrouvées sur '.$T.' : trop peu pour proposer un fichier'];
 foreach($ok as[$p,$x,$y,$s,$i,$V,$ec]){$n=$x*$y;$A=c_lit($o,$s,$n,$f);$B=c_lit($m,$s,$n,$f);$mx=max(array_map('c_sg',$B));$W=$V;$hi=0;$mo=0;$nb=0;foreach($A as$j=>$v){if($v===$B[$j])continue;$a=c_sg($v);$w=c_sg($B[$j]);$t=c_sg($V[$j]);$nv=$a==0?($t==0?$w:$t):(int)round($t*$w/$a);if($w>$a)$nv=max($t,min($nv,(int)round($mx*1.03)));$nv=max(-32768,min(32767,$nv));if($nv!==$t){$nb++;if($t){$hi=max($hi,($nv-$t)/abs($t));$mo+=($nv-$t)/abs($t);}}$W[$j]=$nv&65535;}
  $q=$i+4+2*($x+$y);$out=substr_replace($out,pack($f.'*',...$W),$q,2*$n);$X=array_map('c_sg',c_lit($b,$i+4,$x,$f));$Y=array_map('c_sg',c_lit($b,$i+4+2*$x,$y,$f));$rap[]=['p'=>$i,'x'=>$x,'y'=>$y,'ax'=>[$X[0],end($X)],'ay'=>[$Y[0],end($Y)],'moy'=>$nb?round($mo/$nb*100,1):0,'max'=>round($hi*100,1),'n'=>$nb];}
 return['out'=>$out,'cartes'=>$rap,'total'=>$T,'hors'=>$h];}
// Deuxième méthode, toutes marques : chaque bloc modifié est cherché à l'identique dans l'autre fichier (mêmes valeurs d'origine, même entourage)
function c_blocs($o,$m,$b){$Z=[];foreach(c_zones($o,$m)as[$a,$e]){if($Z&&$a-end($Z)[1]<=24)$Z[count($Z)-1][1]=$e;else$Z[]=[$a,$e];}$T=count($Z);if(!$T||$T>1500)return['non'=>'exemple trop éclaté'];$L=strlen($o);if(strlen($b)===$L){$tt=0;foreach($Z as[$a,$e]){$tt+=$e-$a;if(substr($b,$a,$e-$a)!==substr($o,$a,$e-$a)){$tt=0;break;}}if($tt>=200){$out=$b;foreach($Z as[$a,$e])$out=substr_replace($out,substr($m,$a,$e-$a),$a,$e-$a);return['out'=>$out,'blocs'=>$T,'total'=>$T,'octets'=>$tt];}}$out=$b;$ok=0;$oct=0;$tot=0;$dec=0;$vu=[];
 foreach($Z as[$a,$e]){$tot+=$e-$a;foreach([48,24,12]as$k){$x=max(0,$a-$k);$s=substr($o,$x,min($L,$e+$k)-$x);if(strlen($s)<28||count(array_unique(str_split($s)))<6)continue;$i=null;if($x+$dec>=0&&substr($b,$x+$dec,strlen($s))===$s)$i=$x+$dec;else{$p=strpos($b,$s);if($p!==false&&strpos($b,$s,$p+1)===false)$i=$p;}if($i===null)continue;
   $q=$i+$a-$x;foreach($vu as[$u,$v])if($q<$v&&$q+$e-$a>$u)continue 2;$dec=$i-$x;$vu[]=[$q,$q+$e-$a];$out=substr_replace($out,substr($m,$a,$e-$a),$q,$e-$a);$ok++;$oct+=$e-$a;break;}}
 if($ok<max(3,ceil($T*.9))||$oct<$tot*.9)return['non'=>$ok.' blocs retrouvés sur '.$T.' : trop peu pour proposer un fichier'];return['out'=>$out,'blocs'=>$ok,'total'=>$T,'octets'=>$oct];}
