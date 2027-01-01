<?php // Codes défaut génériques (norme OBD). code|français|anglais|famille. Les codes propres à un constructeur ne sont pas ici.
function codes_base(){static $C;if($C)return$C;$C=[];
$F=['egr'=>['EGR','Encrassement de la vanne, du conduit et du refroidisseur, commande et connecteur, débitmètre.','dg'],'fap'=>['FAP','Taux de suies et de cendres, tuyaux et capteur de pression différentielle, sondes de température, fin de régénération.','df'],'scr'=>['AdBlue','Niveau et qualité de l’AdBlue, cristaux sur l’injecteur, pression de la pompe, chauffage du réservoir.','da'],'nox'=>['NOx','Sonde NOx et son faisceau, fuite d’échappement, dosage AdBlue.','dn'],'lam'=>['Lambda','Fuite d’admission ou d’échappement avant la sonde, chauffage et faisceau de la sonde, pression d’essence.','dl'],'cat'=>['Catalyseur','Fuite d’échappement, ratés d’allumage, comparaison des sondes avant et après.','dk'],'vol'=>['Volets','Tringlerie et axe des volets, encrassement du collecteur, actionneur et capteur de position.','dv'],'air'=>['Air et pression','Filtre, durites et fuites, connecteur du capteur, valeur lue contact mis puis moteur tournant.','dm'],'tur'=>['Turbo','Durites et échangeur, dépression, géométrie ou wastegate, pression demandée et mesurée.','dt'],'inj'=>['Injection','Filtre à carburant, pression de rampe demandée et mesurée, retours d’injecteurs, régulateur.','dr'],'pre'=>['Préchauffage','Résistance de chaque bougie, boîtier et faisceau de préchauffage.','dd'],'all'=>['Allumage','Bougies, bobines (essai en croisant), injecteurs, compression.','dd'],'tps'=>['Papillon et pédale','Propreté du boîtier papillon, connecteurs, valeurs des deux pistes, apprentissage.','di'],'dis'=>['Distribution','Calage, niveau et pression d’huile, électrovanne de déphaseur, capteurs d’arbre à cames et de vilebrequin.','di'],'tem'=>['Température','Niveau de liquide, thermostat, sonde comparée à la température réelle.','di'],'cap'=>['Capteurs moteur','Connecteur, alimentation 5 V, masse, signal à l’oscilloscope.','di'],'ele'=>['Électrique et calculateur','Batterie, alternateur, masses, relais principal, puis alimentation du calculateur.','di'],'evp'=>['Vapeurs d’essence','Bouchon de réservoir, électrovanne de purge, tuyaux du canister.','di'],'bva'=>['Boîte de vitesses','Niveau et état d’huile, mécatronique, capteurs de vitesse, embrayage.','di'],'bus'=>['Réseau CAN','Batterie, fusibles, connecteurs et masses du module absent, résistance de ligne de 60 ohms.','di'],'imm'=>['Antidémarrage','Clé d’origine, antenne de lecture, batterie, clé apprise dans le calculateur.','im'],'abs'=>['ABS et roues','Capteur de roue, couronne, jeu de roulement, faisceau.','di'],'hyb'=>['Hybride','Intervention réservée à une personne habilitée haute tension.','di'],'div'=>['Divers','Connecteur, faisceau et actionneur concernés.','di']];
$L=<<<'T'
P0001|Régulateur de débit de carburant, circuit ouvert|Fuel volume regulator control circuit open|inj
P0002|Régulateur de débit de carburant, fonctionnement hors plage|Fuel volume regulator control range/performance|inj
P0003|Régulateur de débit de carburant, tension trop basse|Fuel volume regulator control circuit low|inj
P0004|Régulateur de débit de carburant, tension trop haute|Fuel volume regulator control circuit high|inj
P0010|Commande d’arbre à cames admission, circuit, banc 1|Intake camshaft actuator circuit, bank 1|dis
P0011|Arbre à cames admission trop avancé, banc 1|Intake camshaft timing over-advanced, bank 1|dis
P0012|Arbre à cames admission trop retardé, banc 1|Intake camshaft timing over-retarded, bank 1|dis
P0013|Commande d’arbre à cames échappement, circuit, banc 1|Exhaust camshaft actuator circuit, bank 1|dis
P0014|Arbre à cames échappement trop avancé, banc 1|Exhaust camshaft timing over-advanced, bank 1|dis
P0015|Arbre à cames échappement trop retardé, banc 1|Exhaust camshaft timing over-retarded, bank 1|dis
P0016|Vilebrequin et arbre à cames désaccordés, banc 1 capteur A|Crankshaft/camshaft correlation, bank 1 sensor A|dis
P0017|Vilebrequin et arbre à cames désaccordés, banc 1 capteur B|Crankshaft/camshaft correlation, bank 1 sensor B|dis
P0018|Vilebrequin et arbre à cames désaccordés, banc 2 capteur A|Crankshaft/camshaft correlation, bank 2 sensor A|dis
P0019|Vilebrequin et arbre à cames désaccordés, banc 2 capteur B|Crankshaft/camshaft correlation, bank 2 sensor B|dis
P0020|Commande d’arbre à cames admission, circuit, banc 2|Intake camshaft actuator circuit, bank 2|dis
P0021|Arbre à cames admission trop avancé, banc 2|Intake camshaft timing over-advanced, bank 2|dis
P0022|Arbre à cames admission trop retardé, banc 2|Intake camshaft timing over-retarded, bank 2|dis
P0033|Électrovanne de décharge du turbo, circuit|Turbo bypass valve control circuit|tur
P0045|Électrovanne de pression de turbo, circuit ouvert|Turbo boost control solenoid circuit open|tur
P0046|Électrovanne de pression de turbo, fonctionnement hors plage|Turbo boost control solenoid range/performance|tur
P0047|Électrovanne de pression de turbo, tension trop basse|Turbo boost control solenoid circuit low|tur
P0048|Électrovanne de pression de turbo, tension trop haute|Turbo boost control solenoid circuit high|tur
P0068|Papillon et débit d’air incohérents|MAP/MAF and throttle position correlation|air
P0069|Pression d’admission et pression atmosphérique incohérentes|Manifold and barometric pressure correlation|air
P0087|Pression de rampe trop basse|Fuel rail pressure too low|inj
P0088|Pression de rampe trop haute|Fuel rail pressure too high|inj
P0089|Régulateur de pression de carburant, fonctionnement|Fuel pressure regulator performance|inj
P0090|Régulateur de pression de carburant, circuit|Fuel pressure regulator control circuit|inj
P0091|Régulateur de pression de carburant, tension trop basse|Fuel pressure regulator control circuit low|inj
P0092|Régulateur de pression de carburant, tension trop haute|Fuel pressure regulator control circuit high|inj
P0093|Grosse fuite détectée dans le circuit de carburant|Fuel system large leak detected|inj
P0100|Débitmètre d’air, circuit|Mass air flow circuit|air
P0101|Débitmètre d’air, valeur incohérente|Mass air flow range/performance|air
P0102|Débitmètre d’air, signal trop bas|Mass air flow circuit low|air
P0103|Débitmètre d’air, signal trop haut|Mass air flow circuit high|air
P0104|Débitmètre d’air, coupure intermittente|Mass air flow circuit intermittent|air
P0105|Capteur de pression d’admission, circuit|Manifold pressure sensor circuit|air
P0106|Capteur de pression d’admission, valeur incohérente|Manifold pressure sensor range/performance|air
P0107|Capteur de pression d’admission, signal trop bas|Manifold pressure sensor circuit low|air
P0108|Capteur de pression d’admission, signal trop haut|Manifold pressure sensor circuit high|air
P0110|Sonde de température d’air, circuit|Intake air temperature circuit|air
P0111|Sonde de température d’air, valeur incohérente|Intake air temperature range/performance|air
P0112|Sonde de température d’air, signal trop bas|Intake air temperature circuit low|air
P0113|Sonde de température d’air, signal trop haut|Intake air temperature circuit high|air
P0115|Sonde de température moteur, circuit|Engine coolant temperature circuit|tem
P0116|Sonde de température moteur, valeur incohérente|Engine coolant temperature range/performance|tem
P0117|Sonde de température moteur, signal trop bas|Engine coolant temperature circuit low|tem
P0118|Sonde de température moteur, signal trop haut|Engine coolant temperature circuit high|tem
P0125|Moteur trop froid pour la régulation du mélange|Insufficient coolant temperature for closed loop|tem
P0128|Moteur trop froid, thermostat resté ouvert possible|Coolant below thermostat regulating temperature|tem
P0120|Capteur de papillon ou de pédale A, circuit|Throttle/pedal position sensor A circuit|tps
P0121|Capteur de papillon ou de pédale A, valeur incohérente|Throttle/pedal position sensor A range/performance|tps
P0122|Capteur de papillon ou de pédale A, signal trop bas|Throttle/pedal position sensor A circuit low|tps
P0123|Capteur de papillon ou de pédale A, signal trop haut|Throttle/pedal position sensor A circuit high|tps
P0220|Capteur de papillon ou de pédale B, circuit|Throttle/pedal position sensor B circuit|tps
P0221|Capteur de papillon ou de pédale B, valeur incohérente|Throttle/pedal position sensor B range/performance|tps
P0222|Capteur de papillon ou de pédale B, signal trop bas|Throttle/pedal position sensor B circuit low|tps
P0223|Capteur de papillon ou de pédale B, signal trop haut|Throttle/pedal position sensor B circuit high|tps
P0170|Correction de mélange, banc 1|Fuel trim, bank 1|lam
P0171|Mélange trop pauvre, banc 1|System too lean, bank 1|lam
P0172|Mélange trop riche, banc 1|System too rich, bank 1|lam
P0173|Correction de mélange, banc 2|Fuel trim, bank 2|lam
P0174|Mélange trop pauvre, banc 2|System too lean, bank 2|lam
P0175|Mélange trop riche, banc 2|System too rich, bank 2|lam
P0180|Sonde de température de carburant A, circuit|Fuel temperature sensor A circuit|inj
P0181|Sonde de température de carburant A, valeur incohérente|Fuel temperature sensor A range/performance|inj
P0182|Sonde de température de carburant A, signal trop bas|Fuel temperature sensor A circuit low|inj
P0183|Sonde de température de carburant A, signal trop haut|Fuel temperature sensor A circuit high|inj
P0190|Capteur de pression de rampe, circuit|Fuel rail pressure sensor circuit|inj
P0191|Capteur de pression de rampe, valeur incohérente|Fuel rail pressure sensor range/performance|inj
P0192|Capteur de pression de rampe, signal trop bas|Fuel rail pressure sensor circuit low|inj
P0193|Capteur de pression de rampe, signal trop haut|Fuel rail pressure sensor circuit high|inj
P0194|Capteur de pression de rampe, coupure intermittente|Fuel rail pressure sensor circuit intermittent|inj
P0200|Circuit des injecteurs|Injector circuit|inj
P0216|Commande d’avance à l’injection|Injection timing control circuit|inj
P0217|Surchauffe du moteur|Engine coolant over temperature|tem
P0219|Surrégime du moteur|Engine overspeed|cap
P0230|Pompe à carburant, circuit de commande|Fuel pump primary circuit|inj
P0234|Pression de turbo trop haute|Turbo overboost|tur
P0235|Capteur de pression de turbo A, circuit|Turbo boost sensor A circuit|tur
P0236|Capteur de pression de turbo A, valeur incohérente|Turbo boost sensor A range/performance|tur
P0237|Capteur de pression de turbo A, signal trop bas|Turbo boost sensor A circuit low|tur
P0238|Capteur de pression de turbo A, signal trop haut|Turbo boost sensor A circuit high|tur
P0243|Électrovanne de wastegate A, circuit|Turbo wastegate solenoid A circuit|tur
P0244|Électrovanne de wastegate A, fonctionnement hors plage|Turbo wastegate solenoid A range/performance|tur
P0245|Électrovanne de wastegate A, signal trop bas|Turbo wastegate solenoid A low|tur
P0246|Électrovanne de wastegate A, signal trop haut|Turbo wastegate solenoid A high|tur
P0251|Pompe d’injection, commande de débit A|Injection pump metering control A|inj
P0299|Pression de turbo insuffisante|Turbo underboost|tur
P2262|Pression de turbo absente, cause mécanique|Turbo boost pressure not detected, mechanical|tur
P2263|Performance du système de turbo|Turbo boost system performance|tur
P2562|Capteur de position du turbo, circuit|Turbo boost control position sensor circuit|tur
P2563|Capteur de position du turbo, valeur incohérente|Turbo boost control position sensor range/performance|tur
P2564|Capteur de position du turbo, signal trop bas|Turbo boost control position sensor circuit low|tur
P2565|Capteur de position du turbo, signal trop haut|Turbo boost control position sensor circuit high|tur
P0300|Ratés d’allumage sur plusieurs cylindres|Random/multiple cylinder misfire|all
P0313|Ratés d’allumage, niveau de carburant bas|Misfire detected with low fuel|all
P0325|Capteur de cliquetis 1, circuit|Knock sensor 1 circuit|cap
P0326|Capteur de cliquetis 1, valeur incohérente|Knock sensor 1 range/performance|cap
P0327|Capteur de cliquetis 1, signal trop bas|Knock sensor 1 circuit low|cap
P0328|Capteur de cliquetis 1, signal trop haut|Knock sensor 1 circuit high|cap
P0330|Capteur de cliquetis 2, circuit|Knock sensor 2 circuit|cap
P0335|Capteur de vilebrequin A, circuit|Crankshaft position sensor A circuit|cap
P0336|Capteur de vilebrequin A, valeur incohérente|Crankshaft position sensor A range/performance|cap
P0337|Capteur de vilebrequin A, signal trop bas|Crankshaft position sensor A circuit low|cap
P0338|Capteur de vilebrequin A, signal trop haut|Crankshaft position sensor A circuit high|cap
P0339|Capteur de vilebrequin A, coupure intermittente|Crankshaft position sensor A circuit intermittent|cap
P0340|Capteur d’arbre à cames A, circuit, banc 1|Camshaft position sensor A circuit, bank 1|cap
P0341|Capteur d’arbre à cames A, valeur incohérente, banc 1|Camshaft position sensor A range/performance, bank 1|cap
P0342|Capteur d’arbre à cames A, signal trop bas, banc 1|Camshaft position sensor A circuit low, bank 1|cap
P0343|Capteur d’arbre à cames A, signal trop haut, banc 1|Camshaft position sensor A circuit high, bank 1|cap
P0344|Capteur d’arbre à cames A, coupure intermittente, banc 1|Camshaft position sensor A circuit intermittent, bank 1|cap
P0350|Bobine d’allumage, circuit primaire ou secondaire|Ignition coil primary/secondary circuit|all
P0380|Préchauffage, circuit A|Glow plug/heater circuit A|pre
P0381|Témoin de préchauffage, circuit|Glow plug/heater indicator circuit|pre
P0670|Boîtier de préchauffage, circuit de commande|Glow plug control module circuit|pre
P0683|Boîtier de préchauffage, communication avec le calculateur|Glow plug control module to PCM communication|pre
P0684|Boîtier de préchauffage, communication incohérente|Glow plug control module communication range/performance|pre
P0400|Débit EGR|EGR flow|egr
P0401|Débit EGR insuffisant|EGR flow insufficient|egr
P0402|Débit EGR trop important|EGR flow excessive|egr
P0403|Vanne EGR, circuit de commande|EGR control circuit|egr
P0404|Vanne EGR, fonctionnement hors plage|EGR control range/performance|egr
P0405|Capteur EGR A, signal trop bas|EGR sensor A circuit low|egr
P0406|Capteur EGR A, signal trop haut|EGR sensor A circuit high|egr
P0407|Capteur EGR B, signal trop bas|EGR sensor B circuit low|egr
P0408|Capteur EGR B, signal trop haut|EGR sensor B circuit high|egr
P0409|Capteur EGR A, circuit|EGR sensor A circuit|egr
P042E|Vanne EGR A bloquée ouverte|EGR control A stuck open|egr
P042F|Vanne EGR A bloquée fermée|EGR control A stuck closed|egr
P0486|Capteur EGR B, circuit|EGR sensor B circuit|egr
P0487|Papillon EGR, circuit de commande|EGR throttle control circuit|egr
P0488|Papillon EGR, fonctionnement hors plage|EGR throttle control range/performance|egr
P0489|Vanne EGR, tension de commande trop basse|EGR control circuit low|egr
P0490|Vanne EGR, tension de commande trop haute|EGR control circuit high|egr
P2413|Performance du système EGR|EGR system performance|egr
P2425|Vanne de refroidissement EGR, circuit ouvert|EGR cooling valve control circuit open|egr
P2457|Performance du refroidisseur EGR|EGR cooling system performance|egr
P0410|Injection d’air secondaire, système|Secondary air injection system|cat
P0411|Injection d’air secondaire, débit incorrect|Secondary air injection incorrect flow|cat
P0412|Injection d’air secondaire, vanne A, circuit|Secondary air injection valve A circuit|cat
P0418|Injection d’air secondaire, commande A, circuit|Secondary air injection control A circuit|cat
P0420|Efficacité du catalyseur trop faible, banc 1|Catalyst efficiency below threshold, bank 1|cat
P0421|Efficacité du précatalyseur trop faible, banc 1|Warm-up catalyst efficiency below threshold, bank 1|cat
P0430|Efficacité du catalyseur trop faible, banc 2|Catalyst efficiency below threshold, bank 2|cat
P0440|Système de vapeurs d’essence|Evaporative emission system|evp
P0441|Vapeurs d’essence, débit de purge incorrect|Evaporative emission incorrect purge flow|evp
P0442|Vapeurs d’essence, petite fuite|Evaporative emission small leak|evp
P0443|Électrovanne de purge, circuit|Evaporative emission purge valve circuit|evp
P0444|Électrovanne de purge, circuit ouvert|Evaporative emission purge valve circuit open|evp
P0445|Électrovanne de purge, court-circuit|Evaporative emission purge valve circuit shorted|evp
P0446|Aération du canister, circuit|Evaporative emission vent control circuit|evp
P0455|Vapeurs d’essence, grosse fuite|Evaporative emission large leak|evp
P0456|Vapeurs d’essence, très petite fuite|Evaporative emission very small leak|evp
P0457|Vapeurs d’essence, bouchon de réservoir desserré ou absent|Evaporative emission leak, fuel cap loose/off|evp
P0460|Jauge de carburant, circuit|Fuel level sensor circuit|cap
P0471|Capteur de pression d’échappement, valeur incohérente|Exhaust pressure sensor range/performance|fap
P0480|Ventilateur de refroidissement 1, circuit|Cooling fan 1 control circuit|tem
P0481|Ventilateur de refroidissement 2, circuit|Cooling fan 2 control circuit|tem
P0500|Capteur de vitesse du véhicule|Vehicle speed sensor|cap
P0501|Capteur de vitesse du véhicule, valeur incohérente|Vehicle speed sensor range/performance|cap
P0504|Contacteurs de frein incohérents|Brake switch A/B correlation|cap
P0505|Régulation de ralenti|Idle control system|tps
P0506|Ralenti trop bas|Idle speed lower than expected|tps
P0507|Ralenti trop haut|Idle speed higher than expected|tps
P0513|Clé d’antidémarrage incorrecte|Incorrect immobilizer key|imm
P0520|Capteur de pression d’huile, circuit|Engine oil pressure sensor circuit|cap
P0521|Capteur de pression d’huile, valeur incohérente|Engine oil pressure sensor range/performance|cap
P0522|Pression d’huile, signal trop bas|Engine oil pressure sensor low|cap
P0523|Pression d’huile, signal trop haut|Engine oil pressure sensor high|cap
P0524|Pression d’huile trop basse : arrêtez le moteur|Engine oil pressure too low: stop the engine|cap
P0544|Sonde de température d’échappement, circuit, banc 1 sonde 1|Exhaust gas temperature sensor circuit, bank 1 sensor 1|fap
P0545|Sonde de température d’échappement, signal trop bas, banc 1 sonde 1|Exhaust gas temperature sensor low, bank 1 sensor 1|fap
P0546|Sonde de température d’échappement, signal trop haut, banc 1 sonde 1|Exhaust gas temperature sensor high, bank 1 sensor 1|fap
P0560|Tension de batterie|System voltage|ele
P0561|Tension de batterie instable|System voltage unstable|ele
P0562|Tension de batterie trop basse|System voltage low|ele
P0563|Tension de batterie trop haute|System voltage high|ele
P0571|Contacteur de frein A, circuit|Brake switch A circuit|cap
P0600|Liaison de communication série|Serial communication link|ele
P0601|Calculateur, erreur de checksum en mémoire|Control module memory checksum error|ele
P0602|Calculateur, erreur de programmation|Control module programming error|ele
P0603|Calculateur, mémoire sauvegardée|Control module keep alive memory error|ele
P0604|Calculateur, mémoire vive|Control module RAM error|ele
P0605|Calculateur, mémoire morte|Control module ROM error|ele
P0606|Calculateur, processeur|Control module processor|ele
P0607|Calculateur, performance|Control module performance|ele
P0610|Calculateur, erreur de configuration du véhicule|Control module vehicle options error|ele
P0615|Relais de démarreur, circuit|Starter relay circuit|ele
P0616|Relais de démarreur, signal trop bas|Starter relay circuit low|ele
P0617|Relais de démarreur, signal trop haut|Starter relay circuit high|ele
P0620|Alternateur, circuit de commande|Generator control circuit|ele
P0627|Pompe à carburant, circuit de commande ouvert|Fuel pump control circuit open|inj
P0633|Clé d’antidémarrage non programmée dans le calculateur|Immobilizer key not programmed, ECM/PCM|imm
P0641|Alimentation 5 V des capteurs A, circuit ouvert|Sensor reference voltage A circuit open|ele
P0642|Alimentation 5 V des capteurs A trop basse|Sensor reference voltage A circuit low|ele
P0643|Alimentation 5 V des capteurs A trop haute|Sensor reference voltage A circuit high|ele
P0651|Alimentation 5 V des capteurs B, circuit ouvert|Sensor reference voltage B circuit open|ele
P0685|Relais principal du calculateur, circuit ouvert|ECM/PCM power relay control circuit open|ele
P0686|Relais principal du calculateur, signal trop bas|ECM/PCM power relay control circuit low|ele
P0687|Relais principal du calculateur, signal trop haut|ECM/PCM power relay control circuit high|ele
P0700|Défaut signalé par la boîte de vitesses|Transmission control system malfunction|bva
P0705|Sélecteur de vitesse, circuit|Transmission range sensor circuit|bva
P0715|Capteur de vitesse d’entrée de boîte A, circuit|Input/turbine speed sensor A circuit|bva
P0716|Capteur de vitesse d’entrée de boîte A, valeur incohérente|Input/turbine speed sensor A range/performance|bva
P0720|Capteur de vitesse de sortie de boîte, circuit|Output speed sensor circuit|bva
P0730|Rapport de vitesse incorrect|Incorrect gear ratio|bva
P0740|Embrayage de convertisseur, circuit|Torque converter clutch circuit|bva
P0741|Embrayage de convertisseur bloqué ouvert ou inefficace|Torque converter clutch stuck off|bva
P0744|Embrayage de convertisseur, coupure intermittente|Torque converter clutch circuit intermittent|bva
P0750|Électrovanne de boîte A|Shift solenoid A|bva
P0755|Électrovanne de boîte B|Shift solenoid B|bva
P0760|Électrovanne de boîte C|Shift solenoid C|bva
P0765|Électrovanne de boîte D|Shift solenoid D|bva
P0811|Patinage excessif de l’embrayage A|Excessive clutch A slippage|bva
P0868|Pression d’huile de boîte trop basse|Transmission fluid pressure low|bva
P0894|Glissement d’un élément de boîte|Transmission component slipping|bva
P0A80|Batterie hybride à remplacer|Replace hybrid battery pack|hyb
P2002|Efficacité du FAP trop faible, banc 1|DPF efficiency below threshold, bank 1|fap
P2003|Efficacité du FAP trop faible, banc 2|DPF efficiency below threshold, bank 2|fap
P2031|Sonde de température d’échappement, circuit, banc 1 sonde 2|Exhaust gas temperature sensor circuit, bank 1 sensor 2|fap
P2032|Sonde de température d’échappement, signal trop bas, banc 1 sonde 2|Exhaust gas temperature sensor low, bank 1 sensor 2|fap
P2033|Sonde de température d’échappement, signal trop haut, banc 1 sonde 2|Exhaust gas temperature sensor high, bank 1 sensor 2|fap
P2080|Sonde de température d’échappement, valeur incohérente, banc 1 sonde 1|Exhaust gas temperature sensor range/performance, bank 1 sensor 1|fap
P2084|Sonde de température d’échappement, valeur incohérente, banc 1 sonde 2|Exhaust gas temperature sensor range/performance, bank 1 sensor 2|fap
P242F|FAP chargé en cendres|DPF restriction, ash accumulation|fap
P2428|Température d’échappement trop haute, banc 1|Exhaust gas temperature too high, bank 1|fap
P244A|Pression différentielle du FAP trop basse|DPF differential pressure too low|fap
P244B|Pression différentielle du FAP trop haute|DPF differential pressure too high|fap
P2452|Capteur de pression différentielle du FAP, circuit|DPF pressure sensor A circuit|fap
P2453|Capteur de pression différentielle du FAP, valeur incohérente|DPF pressure sensor A range/performance|fap
P2454|Capteur de pression différentielle du FAP, signal trop bas|DPF pressure sensor A circuit low|fap
P2455|Capteur de pression différentielle du FAP, signal trop haut|DPF pressure sensor A circuit high|fap
P2458|Durée de régénération du FAP|DPF regeneration duration|fap
P2459|Fréquence de régénération du FAP|DPF regeneration frequency|fap
P2463|FAP chargé en suies|DPF restriction, soot accumulation|fap
P2004|Volets d’admission bloqués ouverts, banc 1|Intake manifold runner control stuck open, bank 1|vol
P2006|Volets d’admission bloqués fermés, banc 1|Intake manifold runner control stuck closed, bank 1|vol
P2008|Volets d’admission, circuit ouvert, banc 1|Intake manifold runner control circuit open, bank 1|vol
P2009|Volets d’admission, signal trop bas, banc 1|Intake manifold runner control circuit low, bank 1|vol
P2010|Volets d’admission, signal trop haut, banc 1|Intake manifold runner control circuit high, bank 1|vol
P2014|Capteur de position des volets, circuit, banc 1|Intake manifold runner position sensor circuit, bank 1|vol
P2015|Capteur de position des volets, valeur incohérente, banc 1|Intake manifold runner position sensor range/performance, bank 1|vol
P2016|Capteur de position des volets, signal trop bas, banc 1|Intake manifold runner position sensor low, bank 1|vol
P2017|Capteur de position des volets, signal trop haut, banc 1|Intake manifold runner position sensor high, bank 1|vol
P202A|Chauffage du réservoir AdBlue, circuit ouvert|Reductant tank heater control circuit open|scr
P203A|Capteur de niveau AdBlue, circuit|Reductant level sensor circuit|scr
P203B|Capteur de niveau AdBlue, valeur incohérente|Reductant level sensor range/performance|scr
P203C|Capteur de niveau AdBlue, signal trop bas|Reductant level sensor circuit low|scr
P203D|Capteur de niveau AdBlue, signal trop haut|Reductant level sensor circuit high|scr
P203F|Niveau d’AdBlue trop bas|Reductant level too low|scr
P2047|Injecteur AdBlue, circuit ouvert, banc 1|Reductant injection valve circuit open, bank 1|scr
P2048|Injecteur AdBlue, signal trop bas, banc 1|Reductant injection valve circuit low, bank 1|scr
P2049|Injecteur AdBlue, signal trop haut, banc 1|Reductant injection valve circuit high, bank 1|scr
P204A|Capteur de pression AdBlue, circuit|Reductant pressure sensor circuit|scr
P204B|Capteur de pression AdBlue, valeur incohérente|Reductant pressure sensor range/performance|scr
P204C|Capteur de pression AdBlue, signal trop bas|Reductant pressure sensor circuit low|scr
P204D|Capteur de pression AdBlue, signal trop haut|Reductant pressure sensor circuit high|scr
P204F|Performance du système AdBlue, banc 1|Reductant system performance, bank 1|scr
P205A|Sonde de température du réservoir AdBlue, circuit|Reductant tank temperature sensor circuit|scr
P205B|Sonde de température du réservoir AdBlue, valeur incohérente|Reductant tank temperature sensor range/performance|scr
P207F|Qualité de l’AdBlue insuffisante|Reductant quality performance|scr
P208A|Pompe AdBlue, circuit ouvert|Reductant pump control circuit open|scr
P208B|Pompe AdBlue, fonctionnement hors plage|Reductant pump control range/performance|scr
P20E8|Pression d’AdBlue trop basse|Reductant pressure too low|scr
P20E9|Pression d’AdBlue trop haute|Reductant pressure too high|scr
P20EE|Efficacité du catalyseur NOx trop faible, banc 1|SCR NOx catalyst efficiency below threshold, bank 1|nox
P2200|Sonde NOx, circuit, banc 1 sonde 1|NOx sensor circuit, bank 1 sensor 1|nox
P2201|Sonde NOx, valeur incohérente, banc 1 sonde 1|NOx sensor range/performance, bank 1 sensor 1|nox
P2202|Sonde NOx, signal trop bas, banc 1 sonde 1|NOx sensor circuit low, bank 1 sensor 1|nox
P2203|Sonde NOx, signal trop haut, banc 1 sonde 1|NOx sensor circuit high, bank 1 sensor 1|nox
P229E|Sonde NOx, circuit, banc 1 sonde 2|NOx sensor circuit, bank 1 sensor 2|nox
P229F|Sonde NOx, valeur incohérente, banc 1 sonde 2|NOx sensor range/performance, bank 1 sensor 2|nox
P2BAD|Dépassement de NOx, cause inconnue|NOx exceedance, root cause unknown|nox
P2100|Moteur de papillon, circuit ouvert|Throttle actuator motor circuit open|tps
P2101|Moteur de papillon, fonctionnement hors plage|Throttle actuator motor range/performance|tps
P2111|Papillon bloqué ouvert|Throttle actuator stuck open|tps
P2112|Papillon bloqué fermé|Throttle actuator stuck closed|tps
P2122|Capteur de pédale D, signal trop bas|Pedal position sensor D circuit low|tps
P2123|Capteur de pédale D, signal trop haut|Pedal position sensor D circuit high|tps
P2127|Capteur de pédale E, signal trop bas|Pedal position sensor E circuit low|tps
P2128|Capteur de pédale E, signal trop haut|Pedal position sensor E circuit high|tps
P2135|Capteurs de papillon A et B incohérents|Throttle position sensor A/B correlation|tps
P2138|Capteurs de pédale D et E incohérents|Pedal position sensor D/E correlation|tps
P2146|Alimentation des injecteurs, groupe A, circuit ouvert|Fuel injector group A supply circuit open|inj
P2147|Alimentation des injecteurs, groupe A, trop basse|Fuel injector group A supply circuit low|inj
P2148|Alimentation des injecteurs, groupe A, trop haute|Fuel injector group A supply circuit high|inj
P2149|Alimentation des injecteurs, groupe B, circuit ouvert|Fuel injector group B supply circuit open|inj
P2181|Performance du circuit de refroidissement|Cooling system performance|tem
P2187|Mélange trop pauvre au ralenti, banc 1|System too lean at idle, bank 1|lam
P2188|Mélange trop riche au ralenti, banc 1|System too rich at idle, bank 1|lam
P2195|Sonde lambda bloquée sur pauvre, banc 1 sonde 1|O2 sensor signal stuck lean, bank 1 sensor 1|lam
P2196|Sonde lambda bloquée sur riche, banc 1 sonde 1|O2 sensor signal stuck rich, bank 1 sensor 1|lam
P2270|Sonde lambda bloquée sur pauvre, banc 1 sonde 2|O2 sensor signal stuck lean, bank 1 sensor 2|lam
P2271|Sonde lambda bloquée sur riche, banc 1 sonde 2|O2 sensor signal stuck rich, bank 1 sensor 2|lam
P2291|Pression d’injection trop basse au démarrage|Injector control pressure too low, engine cranking|inj
P2293|Régulateur de pression de carburant 2, fonctionnement|Fuel pressure regulator 2 performance|inj
P2294|Régulateur de pression de carburant 2, circuit|Fuel pressure regulator 2 control circuit|inj
C0035|Capteur de roue avant gauche|Left front wheel speed sensor|abs
C0040|Capteur de roue avant droite|Right front wheel speed sensor|abs
C0045|Capteur de roue arrière gauche|Left rear wheel speed sensor|abs
C0050|Capteur de roue arrière droite|Right rear wheel speed sensor|abs
U0001|Réseau CAN haute vitesse|High speed CAN communication bus|bus
U0073|Réseau de communication A coupé|Control module communication bus A off|bus
U0100|Plus de communication avec le calculateur moteur|Lost communication with ECM/PCM|bus
U0101|Plus de communication avec la boîte de vitesses|Lost communication with TCM|bus
U0121|Plus de communication avec l’ABS|Lost communication with ABS module|bus
U0131|Plus de communication avec la direction assistée|Lost communication with power steering module|bus
U0140|Plus de communication avec le boîtier d’habitacle|Lost communication with body control module|bus
U0151|Plus de communication avec le calculateur d’airbag|Lost communication with restraints module|bus
U0155|Plus de communication avec le compteur|Lost communication with instrument cluster|bus
U0164|Plus de communication avec la climatisation|Lost communication with HVAC module|bus
U0167|Plus de communication avec l’antidémarrage|Lost communication with immobilizer module|imm
U0401|Données incorrectes reçues du calculateur moteur|Invalid data received from ECM/PCM|bus
T;
foreach(explode("\n",$L)as$l){[$c,$f,$e,$k]=explode('|',$l);$C[$c]=[$f,$e,$k];}
for($i=1;$i<=12;$i++){$C['P'.sprintf('%04d',200+$i)]=['Injecteur du cylindre '.$i.', circuit','Injector circuit, cylinder '.$i,'inj'];$C['P'.sprintf('%04d',300+$i)]=['Ratés d’allumage, cylindre '.$i,'Cylinder '.$i.' misfire detected','all'];$C['P'.sprintf('%04d',258+3*$i)]=['Injecteur du cylindre '.$i.', signal trop bas','Cylinder '.$i.' injector circuit low','inj'];$C['P'.sprintf('%04d',259+3*$i)]=['Injecteur du cylindre '.$i.', signal trop haut','Cylinder '.$i.' injector circuit high','inj'];}
for($i=1;$i<=8;$i++){$C['P'.sprintf('%04d',350+$i)]=['Bobine d’allumage '.chr(64+$i).', circuit','Ignition coil '.chr(64+$i).' circuit','all'];$C['P'.sprintf('%04d',670+$i)]=['Bougie de préchauffage du cylindre '.$i.', circuit','Cylinder '.$i.' glow plug circuit','pre'];}
for($i=1;$i<=5;$i++)$C['P'.sprintf('%04d',730+$i)]=['Rapport incorrect en '.($i===1?'1re':$i.'e'),'Gear '.$i.' incorrect ratio','bva'];
foreach([130=>[1,1],136=>[1,2],142=>[1,3],150=>[2,1],156=>[2,2],162=>[2,3]]as$n=>[$b,$s])foreach([['circuit','circuit'],['tension trop basse','circuit low voltage'],['tension trop haute','circuit high voltage'],['réponse lente','circuit slow response'],['aucune activité','no activity detected'],['chauffage de sonde','heater circuit']]as$i=>[$f,$e])$C['P'.sprintf('%04d',$n+$i)]=["Sonde lambda, $f, banc $b sonde $s","O2 sensor $e, bank $b sensor $s",'lam'];
foreach([30=>[1,1],36=>[1,2],50=>[2,1],56=>[2,2]]as$n=>[$b,$s])foreach([['circuit','circuit'],['signal trop bas','circuit low'],['signal trop haut','circuit high']]as$i=>[$f,$e])$C['P'.sprintf('%04d',$n+$i)]=["Chauffage de sonde lambda, $f, banc $b sonde $s","O2 sensor heater control $e, bank $b sensor $s",'lam'];
ksort($C,SORT_STRING);foreach($C as$c=>$x)$C[$c]=['f'=>$x[0],'e'=>$x[1],'k'=>$F[$x[2]][0],'v'=>$F[$x[2]][1],'p'=>$F[$x[2]][2]];return$C;}
// Codes cités dans un texte : connus, ou seulement reconnus comme code constructeur
function codes_dans($t){preg_match_all('/\b[PCBU][0-3][0-9A-F]{3}(?:[0-9A-F]{2})?\b/',mb_strtoupper((string)$t),$m);$r=[];$C=codes_base();foreach(array_slice(array_unique($m[0]),0,30)as$c){$b=substr($c,0,5);$r[$c]=$C[$b]??null;}return$r;}
function codes_liste($t){$x=codes_dans($t);if(!$x)return'';$h='<div class="cds"><h3>Codes défaut cités</h3><dl>';foreach($x as$c=>$d)$h.='<div><dt>'.h($c).'</dt><dd>'.($d?'<span data-en="'.h($d['e']).'">'.h($d['f']).'</span>':($c[1]==='1'||$c[1]==='3'?'Code propre au constructeur':'Code absent de notre liste')).'</dd></div>';return$h.'</dl></div>';}
