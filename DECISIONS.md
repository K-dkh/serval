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