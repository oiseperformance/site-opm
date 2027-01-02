<?php // Tâche planifiée OVH, toutes les heures : complète le passage fait à chaque visite. Jamais par le web.
if(PHP_SAPI!=='cli'&&isset($_SERVER['REQUEST_METHOD'])){http_response_code(404);exit;}
ini_set('memory_limit','256M');set_time_limit(0);require __DIR__.'/lib.php';if(!function_exists('n1')){function n1($s,$a=[]){return(int)(q($s,$a)->fetch(PDO::FETCH_NUM)[0]??0);}}
// OVH ne lance qu’une fois par heure : cinq passages espacés de 11 minutes
$n=0;for($i=0;$i<(getenv('FS_IMAP')?1:5);$i++){if($i)sleep(660);try{carte_suivi();$n+=ml_tour(60);}catch(Throwable$e){echo$e->getMessage(),"\n";}}echo$n," fichiers\n";
