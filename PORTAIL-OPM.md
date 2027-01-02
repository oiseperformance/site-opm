# Portail OPM · exploitation du File Service

## Mise en service sur OVH

1. Sauvegarder la base SQLite et le répertoire privé ensemble. Tester sur une copie isolée sans envoi de courriels ni paiement réel. Utiliser PHP 8.2 ou ultérieur avec PDO SQLite, cURL, mbstring et zlib.
2. Exécuter `php test-opm.php` sur la copie du dépôt. Le test crée un répertoire temporaire, utilise des données fictives et ne contacte aucun fournisseur.
3. Déployer ensemble `fichiers/index.php` et les modules privés `autopatch.php`, `indexation.php`, `suggestion.php`, `lib.php` et `external_api_provider.php`. Conserver les données et la clé hors de la racine publique. Au premier chargement, le portail crée les tables et les index manquants.
4. Dans le bilan Admin, relancer l’analyse de Ma Biblio. L’index v3 conserve les corrections manuelles. Le nettoyage répare les doublons d’index vérifiables. Les fichiers sources et les liens historiques ne sont pas supprimés. Comparer les compteurs d’erreur et d’empreintes avant et après.
5. Conserver l’API inactive jusqu’au test de son contrat sur un bac à sable du fournisseur. En cas de retour arrière, arrêter les traitements, restaurer le code précédent et la sauvegarde cohérente hors trafic. Ne pas rejouer une commande déjà facturée.

## Décisions du moteur

- Une lecture de moins de 256 Kio ou de taille non multiple de 1 Kio passe en contrôle atelier, tout comme une discordance avec l’empreinte initiale. Ces seuils sont des indices. Ils ne certifient pas la complétude d’un protocole OBD spécifique.
- Les noms et les références ajoutées à la main servent à la recherche. L’automatique exige les contrôles binaires, une demande exacte, les droits et un résultat sans ambiguïté. Un même HW et SW ne suffit pas en cas de version ou de zones incompatibles.
- Les stages, l’éco et l’E85 suivent leurs interrupteurs existants. Pour les réparations, ouvrir le bilan, puis « Réparations validées par l’atelier ». Associer le MOD vérifié à sa liste complète de prestations et aux codes relevés. Pour la livraison locale de ces réparations, les prestations et les codes doivent coïncider. Le moteur privilégie le SHA-256 de l’ORI puis recherche une paire unique avec mêmes HW, SW, SW Upg et zones compatibles. Sur une autre lecture, seules les zones validées sont reportées sur une copie. Les remarques libres imposent une lecture humaine. Les suppressions et neutralisations restent exclues.
- Le solde disponible baisse à la réservation. La ligne réservée devient débitée une seule fois pendant la transaction qui ouvre le téléchargement. L’annulation et le refus libèrent la réservation. La révision d’un dossier déjà payé ne facture pas à nouveau.
- Le rendu est une copie. Les originaux et les MOD stockés ne sont pas réécrits. Le ticket indique si le checksum a été contrôlé ou corrigé par le portail, ou reste à traiter par l’outil d’écriture. Une réparation dont le checksum n’est pas confirmé reste en atelier.

## API facultative

Le compte Admin règle l’URL HTTPS et l’activation dans API Fournisseur. Utiliser la variable serveur `OPM_API_CLE` ou le stockage privé existant. Ne jamais inscrire une clé dans GitHub. Autoriser contractuellement le traitement des lectures ECU par le prestataire avant activation, car les octets peuvent contenir un VIN.

Dans le dossier de données privé, `options-api.json` remplace le mapping par défaut. Sans ce fichier, seuls s1, s2, e85 et ec sont mappés. Les valeurs sont des exemples de contrat à convenir avec le prestataire. Pour les réparations, le préfixe `repair.` est obligatoire. Une option absente désactive l’appel pour toute la combinaison.

```json
{
  "s1":"s1", "s2":"s2", "e85":"e85", "ec":"ec",
  "df":"repair.dpf", "dg":"repair.egr", "da":"repair.scr",
  "dn":"repair.nox", "dk":"repair.catalyst", "dl":"repair.lambda",
  "dv":"repair.swirl", "dm":"repair.maf", "im":"repair.immobilizer",
  "di":"repair.dtc"
}
```

Le POST multipart authentifié par Bearer contient fichier, ticket, sha256, options, codes, taille, ecu, hw, sw et sw_upg. Le prestataire doit retourner un JSON. Exemple schématique pour deux prestations, avec empreintes et données à remplacer.

```json
{
  "statut":"pret", "ticket":"88", "sha256":"empreinte originale",
  "options":"repair.dpf,repair.egr", "codes":"P0123",
  "protections_preservees":true, "sha256_resultat":"empreinte du résultat",
  "fichier_base64":"contenu encodé"
}
```

Le fournisseur doit recopier exactement les chaînes ticket, sha256, options et codes, y compris les codes vides. Les empreintes vérifient l’intégrité, elles ne certifient pas la qualité du réglage. Une réponse brute ou un lien de téléchargement ne suffit plus. Le mode différé accepte `{"statut":"attente","id":"job-1"}` puis GET sur l’URL suivie de /job-1. Le suivi existant dépend des consultations du portail. Après trois heures, le prochain contrôle bascule en manuel. Une seule soumission est permise par ticket. Pour toute réponse incertaine, vérifier le ticket et les paires suggérées avant livraison.
