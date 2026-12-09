# Étape 3 Analyse du code

Pour chaque classe, j'ai cherché ses appelants avec `grep -rn "NomDeLaMethode(" src bin public tests`, lu les tests qui la concernent et consulté l'historique (`git log`, `git log -S`).

## 1. Classe par classe

| Classe | Rôle | Est appelée par | Appelle | État de test |
|---|---|---|---|---|
| `AcademicYear` | met une année au format `AAAA-AAAA`, liste ses écritures possibles, donne l'année en cours | tout à peu près (`normalize`), `ServiceRepository` (`variants`) | horloge (`date()`) | `normalize` : 2 cas sur 6 écritures acceptées, `current` : seul le format est vérifié et `variants`: non testé |
| `Database` | connexion SQLite unique | tous les points d'entrée | `config/config.php` | non testé (les tests utilisent `TestDatabase`) |
| `ServiceCalculator` | HETD pour le web | `ReportService` | ras | 9 tests sur les coefficients, groupes, part, type inconnu, heures négatives ; `testLeCalculRetourneUnResultat` ne vérifie que « non nul » |
| `LegacyServiceCalculator` | HETD de l'état officiel, de la paie et de la clôture | `OfficialReportService` (l. 64, 107, 148) | ras | **aucun test direct** ; appelé indirectement par 2 tests qui ne vérifient aucune valeur |
| `ReportService` | totaux et détail du web ; `snapshotAnnee()` | `index.php`, `recalculer_cache.php` | `ServiceCalculator`, 6 dépôts | 2 tests: nombre de lignes et présence d'une clé, sans vérifier les montants |
| `OfficialReportService` | état officiel, détail CSV, export paie, lignes de clôture | `export_officiel`, `export_paie`, `cloturer_annee` | `LegacyServiceCalculator`, 6 dépôts | 2 tests: le CSV contient « matricule » et « DURAND ». L'export paie a 1 ligne. Aucun montant vérifié ; lecture des `snapshots`, `detailCsv` et clôture non testés |
| `ExcelServiceImporter` | import des 4 formats de classeur | `import_excel.php` | PhpSpreadsheet, 4 dépôts | non testé |
| `CsvLegacyImporter` | import CSV, conversion d'encodage | `import_csv.php` | 3 dépôts | non testé |
| `AdjustmentImporter` | import des ajustements | `import_ajustements.php` | `AdjustmentRepository` | non testé |
| `PayrollExporter` | ancien export des heures complémentaires | **aucun appelant** | table `heures_comp` | non testé |
| `TeacherRepository` | enseignants, recherche par matricule ou par nom | rapports, importeurs, `index.php` | RAS | indirect seulement ; `findByName` non testé |
| `ServiceRepository` | lignes de service | rapports, importeurs | `AcademicYear::variants` | indirect seulement |
| `CacheRepository` | cache des totaux | `ReportService`, `recalculer_cache.php` | ras | indirect seulement |
| `YearRepository`, `SnapshotRepository`, `AdjustmentRepository`, `DechargeRepository`, `ImportLogRepository` | accès aux tables correspondantes | rapports, importeurs, `cloturer_annee`, `index.php` | ras | indirect, ou non testé |

**Sur les tests existants en général**: `TestDatabase` construit la base à partir de `db/` (`tests/TestDatabase.php:13-18`). Les tests tournent donc sur une base **sans la vue ni les triggers** de la production (cf. livrable 2, §4). Le seul test qui comparait le web et l'état officiel est désactivé (`ReportServiceTest.php:60`).

## 2. Code mort

| Code | Preuve |
|---|---|
| classe `PayrollExporter` | aucun appel (`grep -rn PayrollExporter`), lit `heures_comp`, absente de la base ; commit `d3b0774` (12/03/2020): « L'ancien export n'est plus lancé ». Elle ne compilerait plus en PHP 8 (`$nom{0}`, `(real)`, l. 30 et 33) |
| `ReportService::snapshotAnnee()` | son seul appel est dans le bloc commenté de `index.php:73-79` (bouton désactivé le 04/07/2024, commit `58edcbe`) |
| `CacheRepository::invalidate()` | aucun appel (`grep -rn "invalidate("`) |
| `TeacherRepository::save()` | aucun appel (`grep -rn "save("`) |
| `ServiceRepository::findByYear()`, `AdjustmentRepository::findByYear()` | aucun appel. Le seul `findByYear` utilisé est celui de `SnapshotRepository` |
| `Database::reset()` | commentaire « Utilisé par les tests », mais aucun test ne l'appelle |

À l'inverse, **`LegacyServiceCalculator` semble mort mais ne l'est pas**: il est marqué « deprecated » et « TODO remove » (l. 7-10), mais c'est lui qui calcule l'état signé et la paie.

`git log -S "LegacyServiceCalculator"` montre qu'aucun commit ne l'a supprimé: sa suppression a été annoncée dans la documentation de 2021, puis de nouveau dans le `CHANGELOG.md` en 2022 (`fdb9d37` : « Suppression de LegacyServiceCalculator (prévue) »), sans jamais être faite.

## 3. Code critique

Je classe comme critique le code dont une erreur toucherait un document signé ou une paie, ou qui alimente toutes les données.

| Code | Pourquoi il est critique | Protégé par des tests ? |
|---|---|---|
| `LegacyServiceCalculator` | calcule les heures de l'état signé et de la paie | non |
| `OfficialReportService` | produit l'état signé, la paie, les lignes figées à la clôture | presque pas (aucun montant vérifié) |
| `bin/cloturer_annee.php` + triggers `trg_snapshots_*` | une clôture est définitive (états non modifiables) | non |
| `ExcelServiceImporter`, `CsvLegacyImporter` | toutes les heures entrent par eux ; ligne sans enseignant possible | non |
| `TeacherRepository::findByName()` | rattache une ligne à un enseignant par son nom (premier homonyme trouvé) | non |
| `AcademicYear::normalize()` / `variants()` | toutes les recherches par année en dépendent | partiellement |

## 4. Duplications

| Ce qui est dupliqué | Où | Remarque |
|---|---|---|
| les coefficients HETD | `ServiceCalculator.php:13-18`, `config/config.php:9-14`, `LegacyServiceCalculator.php:48-65`, vue `v_etd_par_ue` | 4 copies, et la valeur du TP n'est pas la même partout (0,67 ou 2/3) |
| le calcul d'une ligne d'état (total officiel, solde) | `OfficialReportService.php:58-86` et `ReportService.php:100-111` | même formule, mais pas le même moteur de calcul |
| la clôture d'une année | `bin/cloturer_annee.php:28-34` et `ReportService::snapshotAnnee()` | deux procédures, deux résultats (PV du 04/07/2024) |
| la recherche de l'enseignant (matricule, puis nom) | `ExcelServiceImporter.php:141-151` et `CsvLegacyImporter.php:54-60` | même logique copiée |
| la recherche d'un enseignant par identifiant | `index.php:33-38` et `TeacherRepository::find()` | `index.php` parcourt tous les enseignants au lieu d'utiliser le dépôt |
| la lecture d'un nombre à virgule (`str_replace(',', '.')`) | `ExcelServiceImporter.php:92`, `CsvLegacyImporter.php:68`, `AdjustmentImporter.php:35`, `index.php:66`, `LegacyServiceCalculator.php:44` | 5 copies |
| l'ouverture et la fermeture du journal d'import | `ExcelServiceImporter.php:47, 75` et `CsvLegacyImporter.php:33, 84` | même schéma copié |