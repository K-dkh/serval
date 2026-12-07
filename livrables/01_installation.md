# Étape 1 Installation du legacy

## 1. Environnement reconstitué

| Élément | Production (d'après la doc) | Mon environnement |
|---|---|---|
| Système | Debian 10 (serveur dinfo-app0) | Windows + Docker Desktop, image `php:7.4-cli` (Debian 11) |
| PHP | 7.3 (INSTALL.txt) / ^7.4 (composer.json) | PHP 7.4.33 |
| Extensions | sqlite3, xml, zip, mbstring, gd | sqlite3, pdo_sqlite, xml, zip, mbstring, gd, pcov (pour la couverture) |
| Composer | non précisé | 2.11.3 |
| Fuseau horaire | « serveur à l'heure de Paris » | Europe/Paris, réglé explicitement |
| Configuration PHP | `docs/exploitation/php.ini.prod` (dinfo-app1, 12/09/2024): erreurs non affichées, notices ignorées, mémoire 256M | Mêmes réglages, recopiés dans `docker/php74/Dockerfile` |
| Serveur web | Apache, DocumentRoot `public/` | serveur intégré `php -S 0.0.0.0:8080 -t public` |

Fichier d'environnement versionné : `docker/php74/Dockerfile`.

La base originale n'est jamais utilisée directement : l'application travaille toujours sur une copie (`SERVAL_DB=/tmp/serval.sqlite`). Son empreinte SHA-256 est identique avant et après l'étape:
`938c8d88d1547068b0662e2071ac46b3d1e5311b2702e4b53423bd3aaefc46b7`

## 2. Procédure réellement suivie

```bash
docker build -t serval-php74 docker/php74
MSYS_NO_PATHCONV=1 docker run --rm -it -v "$(pwd -W):/app" -p 8080:8080 serval-php74 bash
# dans le conteneur
COMPOSER_NO_SECURITY_BLOCKING=1 composer install
cp data/serval.sqlite /tmp/serval.sqlite && export SERVAL_DB=/tmp/serval.sqlite
vendor/bin/phpunit --testdox -v
php -S 0.0.0.0:8080 -t public
```

## 3. Ce qui a été lancé

- **Tests existants** : 17 tests, 20 assertions. 15 réussis, 1 avertissement, 1 ignoré.
  - Avertissement : `AcademicYearTest::testAnneeCourante` utilise `assertRegExp()`, obsolète.
  - Ignoré : `ReportServiceTest::testWebEgalOfficiel` (ligne 60), motif « Instable depuis la reprise des archives (2021) - a revoir ».
- **Interface web** : accessible sur http://localhost:8080. Quelques captures dans `livrables/captures`
- **Export officiel** (`php bin/export_officiel.php --annee=2024-2025`) : fonctionne, 16 lignes + en-tête.
- **Export paie** (`php bin/export_paie.php --annee=2024-2025 --arrete=2025-06-30`) : fonctionne, 4 vacataires.

## 4. Écarts entre la procédure fournie et la réalité

|   | Ce que dit la doc | Ce qui se passe réellement | Ce que j'ai fait |
|---|---|---|---|
| 1 | Installer PHP 7.3 | `composer.json` exige `php ^7.4` | PHP 7.4 |
| 2 | `composer install --no-dev` | Sans les dépendances de dev (`require-dev`), PHPUnit n'est pas installé et les tests ne peuvent pas tourner. Le README indique `composer install`, sans option | `composer install` sans `--no-dev`, pour installer aussi PHPUnit |
| 3 | Extensions sqlite3, xml, zip, mbstring, gd | `composer.json` ne déclare que mbstring, pdo et pdo_sqlite, alors que phpspreadsheet a besoin de zip, xml et gd | Installation de zip et gd dans l'image |
| 4 | `php bin/init_db.php` crée `data/serval.sqlite` | Risque d'écraser la copie de production ; inutile puisque la base est fournie | Script non exécuté |
| 5 | Fuseau horaire : « rien à faire » | Un conteneur est en UTC par défaut | `TZ=Europe/Paris` et `date.timezone=Europe/Paris` |
| 6 | Cloner depuis `forge.univ-rochebrune.example` | Forge inaccessible | Dépôt récupéré depuis l'archive fournie, historique conservé (25 commits) |
| 7 | Versions des dépendances non précisées | Pas de `composer.lock` (il était exclu par `.gitignore`), les versions n'étaient donc pas figées | `composer.lock` généré, retiré de `.gitignore` et versionné (décision D2) |
| 8 | (rien) | L'image `php:7.4-cli` (Debian 11) ne s'installe plus: erreurs 404, support de Debian 11 terminé | Dépôts remplacés par `archive.debian.org` |
| 9 | `composer install` | Refusé par Composer 2.11: phpspreadsheet 1.12.0, version imposée, fait l'objet de 32 avis de sécurité | Blocage désactivé pour cette installation, sans modifier `composer.json` (décision D1) |
| 10 | `php -S localhost:8080 -t public` | Dans un conteneur, `localhost` n'est pas accessible depuis le navigateur de la machine hôte | `php -S 0.0.0.0:8080 -t public` et port 8080 publié |
| 11 | Serveur dinfo-app0 (INSTALL.txt, 2021) | La crontab (relevé du 12/09/2024) concerne dinfo-app1 : la doc d'installation ne décrit plus le serveur réel | La crontab sert de référence pour les tâches planifiées |
| 12 | Tâches planifiées: « voir crontab.txt » | Aucune n'est reproduite en local, le cache des totaux n'est pas recalculé la nuit, l'export paie n'est pas lancé automatiquement | Scripts lancés à la main. `recalculer_cache.php` à lancer avant de comparer le web et les exports |
| 13 | INSTALL.txt ne mentionne aucune configuration PHP | La configuration de production est dans `docs/exploitation/php.ini.prod` (mémoire 256M au lieu de 128M par défaut). `src/bootstrap.php` redéfinit lui-même `display_errors` et `error_reporting`, donc l'affichage des erreurs ne dépend pas du php.ini |  Réglages de production appliqués dans l'image, tests et exports relancés -> résultats identiques |