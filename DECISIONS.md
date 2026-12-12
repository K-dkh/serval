# Registre des décisions

## D1 - Installer phpspreadsheet 1.12.0 malgré ses failles connues (01/12/2026)

- **Contexte**: `composer.json` impose phpoffice/phpspreadsheet en version 1.12.0 exactement. Cette version fait l'objet de 32 avis de sécurité, et Composer 2.11 refuse de l'installer.
- **Options** :
  - (a) changer la version de phpspreadsheet dans `composer.json` 
  - (b) désactiver le blocage de Composer pour l'installation locale, sans modifier le projet.
- **Choix**: (b).
- **Raisons**:
  - (a) modifierait le système avant la mise en place des tests, ce que le sujet interdit avant la fin de l'étape 10;
  - une autre version de phpspreadsheet pourrait lire les classeurs Excel différemment et changer les résultats;
  - l'environnement local n'est pas exposé sur un réseau.
- **Suite**: les failles seront inscrites au registre de dette (étape 11) et traitées lors de la montée de version (étape 16).

## D2 - Versionner composer.lock (01/12/2026)

- **Contexte** : le dépôt ne contenait pas de `composer.lock`. Les versions des dépendances n'étaient donc pas figées : deux installations à des dates différentes pouvaient donner des versions différentes.
- **Options** :
  - (a) ne pas versionner le fichier ;
  - (b) versionner le `composer.lock` généré le 01/12/2026.
- **Choix**: (b).
- **Raisons**: le même environnement est reproduit en local et dans l'intégration continue (étape 9). Le fichier ne change pas le comportement de l'application.
- **Remarque** : `composer.lock` était explicitement exclu par `.gitignore` de base. L'absence de fichier de verrouillage était donc un choix de l'ancien mainteneur, pas un oubli. Je l'ai retiré de `.gitignore`.

## D3 - Coefficient TP: 2/3 partout (12/12/2026)

- **Contexte** : 2/3 dans les formules des classeurs, `REGLES_METIER.md` et `LegacyServiceCalculator` ; 0,67 dans le README, `config/config.php`, `ServiceCalculator` et la vue `v_etd_par_ue`.
- **Choix**: 2/3 dans tous les chemins de calcul, écran compris. L'état 2023-2024, signé avec 0,67, reste tel quel (il est figé dans `snapshots`).
- **Preuves** : réponse du client à Q1; formules des 5 classeurs ; livrable 5, section 2.
- **Application**: corrections du ticket n° 1 (étape 15).

## D4 - L'écran affiche le total officiel (12/12/2026)

- **Contexte** : le web affiche un total sans ajustements ni décharges, calculé par un autre moteur.
- **Choix** : l'écran affiche le même total que l'état officiel, ajustements compris ; pour une année clôturée, l'état signé.
- **Preuves** : réponse du client à Q2.
- **Application** : étape 15 (ticket n° 1).

## D5 - Rattachement de la ligne 677 à M. Lebœuf (E013), sur preuve (12/12/2026)

- **Contexte**: la ligne 677 (INFO-L1-WEB, TP 16 h × 2 groupes) est enregistrée sans enseignant.
- **Choix** : la rattacher à E013, uniquement sur preuve. Ne jamais rattacher « au nom le plus proche ».
- **Preuves** : `archives/csv/vacataires_2024-2025.csv` est encodé en Windows-1252 ; relu ainsi, le nom est exactement « LEBŒUF Maëlle », identique à la fiche E013. La ligne porte la même UE (INFO-L1-WEB) que sa ligne 676. Réponse du client à Q4.
- **Vérification demandée par le client** : le fichier compte 10 lignes, l'import en annonce 9. La ligne manquante (E013, INFO-L2-POO, TD 4,50 h) n'a que 8 champs et est ignorée sans message (`CsvLegacyImporter.php:45-46`). Il manque donc 25,83 h à M. Lebœuf (livrable 5, section 4.3).
- **Application** : par la correction de l'import (lecture de l'encodage), pas par une modification à la main de la base (étape 15).

## D6 - Part « 0,5 » de S. Benali : 12 h (12/12/2026)

- **Contexte** : la ligne 673 (TD 24 h, part « 0,5 ») est comptée à 100 % par l'état et la paie (72 h au lieu de 60 h).
- **Choix** : 12 h, soit 60 h au total pour 2024-2025. Correction par la réparation de la lecture de la part, pas en retouchant le chiffre. Le fichier de paie du 30/06/2025 n'est pas modifié.
- **Preuves** : réponse du client à Q5 ; commentaire « co-animation avec A. Roux ».
- **Application** : étape 15 (ticket n° 1).