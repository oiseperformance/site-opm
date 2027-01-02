<?php // Réglages. Les prix sont en crédits : 1 crédit = 1 €.
return [
 'donnees'=>getenv('FS_DONNEES')?:dirname(__DIR__,2).'/opmfs-donnees', // hors du site, jamais accessible par le web
 'cle_installation'=>getenv('FS_CLE')?hash('sha256',getenv('FS_CLE')):'252126836bc078b0a79c83ca5e3e33779c76c3d1d61eaf34a0f71115d0b888be', // empreinte ; ne sert qu'une fois, pour créer le compte atelier
 // accès de secours du patron : empreinte, une seule fois, avant la date
 'cle_secours'=>'fdd03b14c71c541acf47fa1df57b48b1e58c3eee240eaaa25e2d7d12eb4617a2','fin_secours'=>1798973624,
 'mail_atelier'=>'oiseperformance@gmail.com','mail_site'=>'site@oiseperformancemotorsport.fr','url'=>getenv('FS_URL')?:'https://www.oiseperformancemotorsport.fr/fichiers/',
 'max'=>17*1048576,'tel'=>'06 22 13 25 61','horaires'=>[1=>['09:00','18:30'],2=>['09:00','18:30'],3=>['09:00','18:30'],4=>['09:00','18:30'],5=>['09:00','18:30'],6=>['10:00','17:00']],
 'pj'=>['jpg'=>'image/jpeg','jpeg'=>'image/jpeg','png'=>'image/png','webp'=>'image/webp','pdf'=>'application/pdf','csv'=>'text/csv','txt'=>'text/plain','log'=>'text/plain','bin'=>'application/octet-stream','ori'=>'application/octet-stream','eep'=>'application/octet-stream','hex'=>'application/octet-stream','s19'=>'application/octet-stream','dat'=>'application/octet-stream'],
 'outils'=>['Flex','Autotuner','KESS3','K-TAG','CMDflash','DFox','New Genius','New Trasdata','bFlash','PCMflash','FoxFlash','x17','MPPS','HP Tuners'],
 'reponses'=>[ // bouton => [texte, attend une réponse du client]
  'En cours'=>['Votre fichier est en cours de traitement. Vous recevez un mail dès qu’il est prêt.',0],
  'Demander les codes'=>['Merci de m’envoyer un relevé de diagnostic avec les codes défaut, et un log si vous en avez un.',1],
  'Relire le calculateur'=>['Il me faut une lecture complète. Pouvez-vous relire le calculateur et joindre le fichier ici ?',1],
  'Prêt, checksum à faire'=>['Votre fichier est prêt. Le checksum est à faire avec votre outil, au moment de l’écriture.',0],
  'Retouche faite'=>['La retouche est faite, la nouvelle version est dans votre dossier. Merci de tester et de me dire ce que ça donne.',0]],
 'prestations'=>[ // code => nom, précision, crédits, catégorie, automatique possible
  's1'=>['Stage 1','Moteur d’origine',80,'Puissance',1],'s2'=>['Stage 2','Pièces changées',120,'Puissance',1],'ec'=>['Éco / Conso','Diesel',70,'Puissance',1],
  'e85'=>['Éthanol E85 / Flexfuel','Essence',100,'Carburant',1],'bv'=>['Boîte auto','DSG, convertisseur',80,'Transmission',1],
  'ck'=>['Checksum','Fichier déjà modifié',20,'Contrôle',0],'or'=>['Retour origine','Vous n’avez plus l’original',40,'Contrôle',0],
  'ss'=>['Start & Stop','Arrêt au démarrage',20,'Options',1],'hs'=>['Démarrage à chaud','Moteur long à repartir',20,'Options',1],'lc'=>['Launch Control','Départ arrêté, circuit',45,'Options',1],
  'af'=>['Affichage sport','Puissance et couple au tableau',40,'Options',1],'cy'=>['Cylindres actifs','Plus de coupure de cylindres',20,'Options',1],'vm'=>['Vmax','Voiture, sur circuit',30,'Options',1],
  'fl'=>['Mode flotte','Vitesse ou puissance bridée',20,'Options',0],
  'pb'=>['Pop & Bang / Crackle / Hardcut','Circuit',30,'Options',1],'fd'=>['Démarrage à froid','Long à démarrer le matin',20,'Options',0],
  'au'=>['Autre demande spécifique','Traitement manuel, prix confirmé par message',0,'Autre',0],
  // Problèmes signalés par le client : pour information, l’atelier s’en occupe
  'da'=>['Problème AdBlue / SCR','Autonomie, dosage, urée',50,'Panne',0],'dn'=>['Problème NOx','Capteur avant ou arrière',30,'Panne',0],'df'=>['Problème FAP / DPF','Colmaté, régénération',30,'Panne',0],'dg'=>['Problème EGR','Vanne, encrassement',30,'Panne',0],'dl'=>['Problème Sonde Lambda / O2','Mesure, richesse',30,'Panne',0],'dk'=>['Problème Catalyseur','Efficacité, P0420',30,'Panne',0],'dv'=>['Problème Volets d’admission (Swirl)','Collecteur, grippés',30,'Panne',0],'dm'=>['Problème Débitmètre','Mesure d’air',20,'Panne',0],'dt'=>['Problème Turbo','Pression, géométrie',20,'Panne',0],'dr'=>['Problème Injecteurs / Capteur pression','Rampe, débit',20,'Panne',0],'im'=>['Problème IMMO','Antidémarrage, clé non reconnue',30,'Panne',0],'dd'=>['Problème Démarrage','Ne démarre pas, cale',20,'Panne',0],'dp'=>['Problème Mode dégradé','Manque de puissance',20,'Panne',0],'di'=>['DTC (Codes défaut)','Écrivez-les juste en dessous',30,'Panne',0]],
 'options'=>['ss','hs','lc','af','cy','vm','fl','pb','fd'],'isolees'=>['or','ck'],'retirees'=>['dt','dd','dp','dr'], // plus proposées ; gardées pour afficher les anciens dossiers
 'pannes'=>['da','dn','df','dg','dl','dk','dv','dm','dt','dr','im','dd','dp','di'],
 'types'=>['auto'=>['Voiture ou utilitaire',0],'pl'=>['Poids lourd',180],'tp'=>['Agricole ou TP',180],'mo'=>['Moto ou quad',110],'ba'=>['Bateau ou jet-ski',110]], // prix du stage 1 ; stage 2 : 40 de plus
 'remise_e85'=>30,'remise_panne'=>0,'urgent'=>15,'delai'=>[60,30], // priorité, et attente visée en minutes : normale, prioritaire
  // stage 1 + éthanol ensemble
 'bonus'=>[200=>10,300=>20,500=>50,1000=>120], // crédits offerts à partir de ce montant
 'formules'=>['Starter'=>[100,'Pour démarrer'],'Atelier'=>[300,'Pour un garage actif'],'Pro'=>[1000,'Le meilleur prix par fichier']],
 'societe'=>['Oise Performance Motorsport (OPM)','SAS au capital de 1 000 €','7 rue de Roye, 60280 Clairoix','SIREN 953 163 433','TVA FR54953163433'],'tva'=>20,
 'mini'=>5,'maxi'=>1000, // recharge libre, en euros
 'packs'=>[20,50,80,100,200,300,500], // crédits proposés à la recharge
 'ia_modele'=>'claude-opus-5-6',
 'liens_carte'=>[0=>'https://buy.stripe.com/eVq4gz78H4ii5vI63JbMQ08',10=>'https://buy.stripe.com/14A3cv8cL9CC5vI0JpbMQ04',20=>'https://buy.stripe.com/8x2cN5eB9eWWbU68bRbMQ05',50=>'https://buy.stripe.com/3cIeVd2Sr4ii8HUbo3bMQ06',80=>'https://buy.stripe.com/eVq14n1On9CCf6i9fVbMQ07',100=>'https://buy.stripe.com/5kQ14n50zbKKaQ28bRbMQ00',200=>'https://buy.stripe.com/cNi00jeB9022f6ieAfbMQ01',300=>'https://buy.stripe.com/28EaEX1On9CC0bo9fVbMQ02',500=>'https://buy.stripe.com/aFaeVddx50223nAfEjbMQ03'], // 0 : montant libre. Pages Stripe, utilisées tant que la clé n’est pas posée
 'place'=>81920, // Mo de l’hébergement
 'seules'=>['s1','s2','ec','ck','or'],
];
