<?php // Réglages. Les prix sont en crédits : 1 crédit = 1 €.
return [
 'donnees'=>getenv('FS_DONNEES')?:dirname(__DIR__,2).'/opmfs-donnees', // hors du site, jamais accessible par le web
 'cle_installation'=>getenv('FS_CLE')?hash('sha256',getenv('FS_CLE')):'252126836bc078b0a79c83ca5e3e33779c76c3d1d61eaf34a0f71115d0b888be', // empreinte ; ne sert qu'une fois, pour créer le compte atelier
 'mail_atelier'=>'oiseperformance@gmail.com','mail_site'=>'site@oiseperformancemotorsport.fr','url'=>getenv('FS_URL')?:'https://www.oiseperformancemotorsport.fr/fichiers/',
 'max'=>17*1048576,
 'prestations'=>[ // code => nom, précision, crédits, catégorie, automatique possible
  's1'=>['Stage 1','Moteur d’origine',80,'Puissance',1],'s2'=>['Stage 2','Pièces changées',120,'Puissance',0],'ec'=>['Éco','Diesel',70,'Puissance',1],
  'e85'=>['Éthanol E85','Essence',100,'Carburant',1],'bv'=>['Boîte auto','DSG, convertisseur',80,'Transmission',1],
  'ck'=>['Checksum','Correction seule',20,'Contrôle',0],'or'=>['Retour origine','Vous n’avez plus l’original',40,'Contrôle',0]],
 'packs'=>[100,200,300,500], // crédits proposés à la recharge
 'ia_modele'=>'claude-opus-5-6',
 'place'=>1000, // Mo de l’hébergement
 'seules'=>['s1','s2','ec','ck','or'],
];
