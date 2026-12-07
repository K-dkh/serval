# Étape 2 Cartographie de l'architecture


## 1. La carte du système

[Carte du système SERVAL](captures/02_CarteSystemeServal.png)

Source modifiable: `livrables/CarteSystemeServal.excalidraw`.

Il faut retenir que SERVAL ne calcule pas les heures à un seul endroit, mais à **03**:
- l'interface web utilise `ServiceCalculator`;
- l'état officiel, l'export paie et la clôture utilisent `LegacyServiceCalculator`, pourtant présenté comme abandonné (`OfficialReportService.php:64`, `:107`, `:148`);
- la page « par UE » calcule en SQL, dans la vue `v_etd_par_ue`.

## 2. Points d'entrée

### Interface web (`public/index.php`)

| Page | Rôle | Passe par | Preuve |
|---|---|---|---|
| accueil | liste des années | `YearRepository` | `index.php:82` |
| `services` | total d'heures par enseignant | `ReportService::totalsForYear()`, avec cache | `index.php:26` |
| `enseignant` | détail d'un enseignant et saisie d'une ligne | `ReportService::detailForTeacher()`, sans cache | `index.php:43` |
| `ue` | heures par UE | requête directe sur la vue `v_etd_par_ue` | `index.php:49` |
| `imports` | journal des imports | `ImportLogRepository` | `index.php:56` |
| `ajouter` | enregistre la ligne saisie | `INSERT` direct dans `services` | `index.php:63` |
| `cloturer` | ancienne clôture depuis le web | code commenté depuis le 04/07/2024 | `index.php:73-79` |

### Scripts (`bin/`)

| Script | Rôle | Passe par |
|---|---|---|
| `import_excel.php` | importe un classeur du secrétariat | `ExcelServiceImporter` |
| `import_csv.php` | importe un CSV d'une autre composante | `CsvLegacyImporter` |
| `import_ajustements.php` | importe les corrections validées par la direction | `AdjustmentImporter` |
| `export_officiel.php` | produit l'état de service | `OfficialReportService` |
| `export_paie.php` | produit le fichier de paie des vacataires | `OfficialReportService` |
| `cloturer_annee.php` | fige l'état de l'année | `OfficialReportService`, `SnapshotRepository` |
| `recalculer_cache.php` | remplit le cache des totaux | `ReportService` |
| `init_db.php` | crée une base vide | `db/schema.sql`, `db/migrations/` |

### Tâches planifiées (`docs/exploitation/crontab.txt`)

- chaque nuit: `recalculer_cache.php`
- le 1er du mois: `export_paie.php`, déposé pour la DRH 
- chaque dimanche: copie de la base vers les sauvegardes

## 3. Classes

| Classe | Rôle | Est appelée par |
|---|---|---|
| `AcademicYear` | met les années au format `AAAA-AAAA`, donne l'année en cours | presque tout |
| `Database` | ouvre la base (`SERVAL_DB`, sinon `config.php`) | tous les points d'entrée |
| `ServiceCalculator` | calcul des heures pour le web | `ReportService` |
| `LegacyServiceCalculator` | calcul des heures pour les documents officiels | `OfficialReportService` |
| `ReportService` | totaux et détail affichés sur le web | `index.php`, `recalculer_cache.php` |
| `OfficialReportService` | état officiel, export paie, clôture | `export_officiel`, `export_paie`, `cloturer_annee` |
| `ExcelServiceImporter`, `CsvLegacyImporter`, `AdjustmentImporter` | imports | scripts `import_*` |
| `PayrollExporter` | ancien export de paie | **personne** (aucun appel dans le code) |
| 8 classes `Repository` | une par table | services et importeurs |

## 4. Base de données

| Objet | Rôle |
|---|---|
| tables `teachers`, `services` | enseignants et lignes de service |
| tables `adjustments`, `decharges` | corrections validées, décharges de service |
| tables `annees`, `snapshots` | années (ouverte / clôturée) et états figés à la clôture |
| table `cache_totaux` | totaux déjà calculés pour le web |
| table `import_log` | journal des imports |
| vue `v_etd_par_ue` | heures par UE, avec son propre calcul |
| trigger `trg_services_ai_cache` | à chaque ajout dans `services`, efface le total en cache de l'enseignant pour cette année |
| triggers `trg_snapshots_bu`, `trg_snapshots_bd` | interdisent de modifier ou de supprimer un état figé |
| index `idx_services_annee_enseignant` | accélère la recherche par année et enseignant |

## 5. Fichiers échangés et partenaires

| Partenaire | Envoie à SERVAL | Reçoit de SERVAL |
|---|---|---|
| Secrétariat pédagogique | classeurs Excel des services | - |
| Autres composantes | fichiers CSV (vacataires, compléments) | - |
| Direction du département | fichier CSV des ajustements validés | état de service à signer |
| DRH | - | état de service signé ; fichier de paie des vacataires le 1er du mois (convention: `docs/partenaires/format_export_paie.md`) |
| DSI | - | sauvegarde hebdomadaire de la base |

Les états signés sont archivés dans `reference/`.

## 6. Flux de données réels

### Flux 1: Affichage d'un total à l'écran

1. L'utilisateur ouvre la page `services` d'une année (`index.php:24-26`). Sans année précisée, c'est l'année en cours selon l'horloge (`index.php:17`).
2. Pour chaque enseignant, `ReportService` cherche d'abord le total dans `cache_totaux` (`ReportService.php:52`). S'il le trouve, il l'affiche tel quel.
3. Sinon, il lit les lignes de `services`, calcule avec `ServiceCalculator` et range le résultat dans le cache (`ReportService.php:54-60`).
4. La page affiche le total et une alerte « sous-service » sous 67 % du service dû (`templates/services.php`).

Le cache n'est vidé que par le trigger, et seulement quand une ligne est **ajoutée**. Aucun code n'appelle `CacheRepository::invalidate()`. La fiche d'un enseignant, elle, recalcule sans cache (`ReportService.php:77-86`).

### Flux 2: Édition de l'état officiel d'une année

1. L'administrateur lance `php bin/export_officiel.php --annee=…` (`export_officiel.php:11-13`)
2. Si l'année est clôturée, l'état est relu dans `snapshots`, sans aucun recalcul (`OfficialReportService.php:44-45`).
3. Sinon, pour chaque enseignant, le script lit ses lignes, ses ajustements et ses décharges, et calcule avec `LegacyServiceCalculator` (`OfficialReportService.php:48-67`).
4. Il calcule le solde (`:83`) et écrit un CSV avec un `;` et une virgule décimale (`:89-100`).

La clôture (`cloturer_annee.php:28-33`) part des mêmes lignes et les copie dans `snapshots`. L'ancien bouton web passait par `ServiceCalculator` (`ReportService.php:100`), ce qui rejoint l'écart signalé au PV du 04/07/2024.

### Flux 3: Import d'un classeur

1. L'administrateur lance `php bin/import_excel.php classeur.xlsx` (`import_excel.php:14-16`).
2. L'import est noté `STARTED` dans `import_log` (`ExcelServiceImporter.php:47`).
3. Le format du classeur est reconnu au nom de sa feuille: `Service`, `SERVICE`, `Interventions` ou `Services` (`:54-61`).
4. L'année est lue dans le classeur. Une année clôturée est refusée, sauf avec `--archive` (`:95-137`).
5. Pour chaque ligne, l'enseignant est cherché par matricule, sinon par nom; s'il n'est pas trouvé, la ligne est quand même enregistrée, sans enseignant (`:139-151`).
6. Les lignes sont ajoutées dans `services` (`:152`), ce qui déclenche le trigger du cache. Rien n'empêche d'importer deux fois le même classeur.
7. L'import passe à `OK` dans le journal (`:75`). En cas d'erreur, il reste à `STARTED`.

## 7. Comparaison avec la documentation d'architecture

| `docs/ARCHITECTURE.md` dit | Ce que j'ai constaté | La preuve |
|---|---|---|
| tous les calculs passent par `ServiceCalculator` | seul le web l'utilise. Les documents officiels utilisent `LegacyServiceCalculator`, et la vue a son propre calcul | `OfficialReportService.php:64, 107, 148` ; `sqlite_master` |
| les scripts passent par `ReportService` | seul `recalculer_cache.php` le fait | `bin/*.php` |
| `LegacyServiceCalculator` est gardé pour comparaison | c'est le moteur de l'état officiel et de la paie | idem |
| `PayrollExporter` sera supprimé | il est toujours là, sans appelant, et lit une table qui n'existe plus | `grep`, `sqlite_master` |
| un dépôt par table | `index.php` lit la vue et écrit dans `services` sans passer par les dépôts | `index.php:49, 63` |
| l'importeur invalide le cache | aucun appel dans le code. C'est un trigger non documenté, limité aux ajouts | `grep -rn "invalidate("` ; `sqlite_master` |
| un traitement nocturne recalcule tout | sans `--tout`, la commande du cron ne recalcule que les totaux absents du cache | `recalculer_cache.php:14-17` |
| le schéma complet est dans `db/` | la vue, les 3 triggers et l'index n'y sont pas; la table `heures_comp` y est décrite mais n'existe plus | `db/` ; `sqlite_master` |

La documentation ne mentionne pas non plus `OfficialReportService` (qui produit l'état signé et la paie), les importeurs, la clôture, les tâches planifiées et les échanges avec la DRH (sections 2 à 5).