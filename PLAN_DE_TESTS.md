# Plan de tests 

## 1. Ce que l'on protège

1. États signés 2018-2019 à 2023-2024 : ils font foi (`PROCEDURE_CLOTURE.md`, snapshots, `reference/etat_services_*.csv`).
2. Fichier de paie DRH : lu automatiquement, rejeté en bloc s'il n'est pas conforme (`docs/partenaires/format_export_paie.md`).
3. État provisoire et détail 2024-2025 : prochain état signé (`reference/*_2024-2025_provisoire.csv`).
4. Règles de calcul : livrable 5, D3 à D7.
5. Imports : ils alimentent tous les états.

## 2. La pyramide

| Niveau | Suite PHPUnit | Ce qui est testé | Ce qui ne l'est pas à ce niveau | Nombre de tests | Durée |
|---|---|---|---|---:|---:|
| Unitaire | `unitaires` | règles des deux moteurs de calcul | base, fichiers | 55 | 1,4 s |
| Fonctionnel | `fonctionnels` | import classeur, import CSV, état officiel, clôture | pages web, scripts | 7 | 15,3 s |
| Bout en bout | `bout-en-bout` | saisie et consultation web, import → export en CLI, fichier de paie | détail des règles | 4 | 8,6 s |
| Non-régression | `non-regression` | états de `reference/` reproduits à l'identique, réimport des archives | fichier de paie (défaut connu) | 9 | 7,2 s |
| Régression | `regression` | défauts établis (groupe `defauts-connus`, rouges) | ras | 13 | 6,4 s |

Les 17 tests d'origine sont dans la suite `existants`. `vendor/bin/phpunit` lance tout sauf `defauts-connus` : 92 tests, verts sous PHP 7.4.

Données : chaque test copie `data/serval.sqlite` dans un fichier temporaire (`tests/Support/CopieDeLaBase.php`) et le supprime à la fin. Entrées : `archives/`. Valeurs attendues : `reference/`. Les tests unitaires n'utilisent ni base ni fichier.

## 3. Les tests existants à notre arrivée

| Test | Ce qu'il affirme | Ce qu'il prouve réellement | Décision (gardé, réécrit, supprimé) |
|---|---|---|---|
| `ServiceCalculatorTest::testCoefficients` | coefficients justes | 4 coefficients du moteur web ; fige TP = 0,67 (contraire à D3) | gardé |
| `ServiceCalculatorTest::testDixHeuresDeTpFontSixVirguleSept` | 10 h TP = 6,7 | doublon du précédent | gardé |
| `ServiceCalculatorTest::testGroupesEtPart` | groupes et part pris en compte | part en fraction seulement | gardé |
| `ServiceCalculatorTest::testTypeInconnuNonCompte` | type inconnu = 0 | contraire à la règle de 2016 (TD) | gardé |
| `ServiceCalculatorTest::testHeuresNegativesIgnorees` | heures négatives = 0 | contraire aux classeurs | gardé |
| `ServiceCalculatorTest::testLeCalculRetourneUnResultat` | le calcul renvoie un résultat | rien (`assertNotNull` sur un `float`) | gardé |
| `AcademicYearTest` (3 tests) | années normalisées | `2024-2025` et `2019/2020` seulement | gardé |
| `ReportServiceTest::testTotauxParEnseignant` | totaux justes | nombre d'enseignants, aucune valeur | gardé |
| `ReportServiceTest::testDetailEnseignant` | détail juste | la clé `total` existe | gardé |
| `ReportServiceTest::testEtatOfficielContientLesColonnes` | état officiel juste | deux mots présents dans le CSV | gardé |
| `ReportServiceTest::testExportPaieNonVide` | export paie correct | fichier non vide | gardé |
| `ReportServiceTest::testWebEgalOfficiel` | web = officiel | ignoré depuis 2021 | gardé (repris par `Regression\EcranEgalOfficielTest`) |

## 4. Défauts connus (tests de régression en attente)

| Test (rouge aujourd'hui) | Défaut décrit | Preuve que c'est un défaut | Ticket | Devenu vert le |
|---|---|---|---|---|
| `CalculWebTest::testTpCompteDeuxTiers` | TP à 0,67 côté web | classeurs, D3 | 1 | |
| `CalculWebTest::testPartVideCompteCentPourCent` | part vide = 0 côté web | classeurs, livrable 5 | 1 | |
| `CalculWebTest::testAliasCompteCommeLeTypeOfficiel` | `LAB` = 0 côté web | classeurs, livrable 5 | 1 | |
| `CalculWebTest::testTypeInconnuCompteCommeDuTd` | type inconnu = 0 côté web | `REGLES_METIER.md` (2016) | 1 | |
| `CalculWebTest::testHeuresNegativesDeduites` | heures négatives ignorées côté web | lignes 594 et 697 | 1 | |
| `CalculWebTest::testHeures999ComptentZero` | ligne 999 comptée côté web | classeurs | 1 | |
| `EcranEgalOfficielTest::testEcranAfficheLeTotalOfficiel` | l'écran n'affiche pas le total officiel | D4 | 1 | |
| `EcranEgalOfficielTest::testCacheJamaisPerime` | cache périmé | livrable 5 | 1 | |
| `CalculOfficielTest::testPartAvecVirguleCompteCinquantePourCent` | part `'0,5'` comptée 100 % (Benali) | Q5, D7 | 1 | |
| `ImportTest::testReimportDuCsvDesVacatairesCompteToutesLesHeuresDeMmeLeboeuf` | 25,83 h de M. Lebœuf perdues à l'import | Q4, D6 | 9 | |
| `ImportTest::testImportNAnnonceQueLesLignesEnregistrees` | 92 lignes annoncées, 91 enregistrées (2019-2020) | journal n° 2, réimport | — | |
| `ImportTest::testImportRefuseTermineSonEntreeDuJournal` | import refusé laissé en `STARTED` | imports n° 4 et 10 | 3 | |
| `FichierPaieTest::testFichierPaieConformeALaConventionDrh` | fichier de paie non conforme | convention DRH, commit `0113d2f` | 7 | |

Commande: `vendor/bin/phpunit --group defauts-connus`.

## 5. Couverture

Couverture des lignes (pcov, PHP 7.4). Rapports: `livrables/08_couverture_existants.txt`, `livrables/08_couverture_notre_suite.txt`.

| Classe | Couverture à notre arrivée | Couverture de notre suite | Seuil retenu | Justification du seuil |
|---|---:|---:|---:|---|
| `LegacyServiceCalculator` | 70 % | 100 % | 100 % | calcule l'état officiel et la paie |
| `ServiceCalculator` | 89 % | 100 % | 100 % | calcule l'écran (ticket 1) |
| `OfficialReportService` | 82 % | 95 % | 95 % | état, détail, fichier de paie |
| `ExcelServiceImporter` | 0 % | 96 % | 95 % | alimente toutes les années |
| `CsvLegacyImporter` | 0 % | 92 % | 90 % | alimente les vacataires |
| `AcademicYear` | 58 % | 91 % | 90 % | normalisation des années (cache) |
| Total | 30 % | 81 % | | |

Seuil = niveau atteint arrondi au multiple de 5 inférieur, pour que la couverture d'une classe critique ne puisse plus baisser. Pas de seuil pour `PayrollExporter` (code mort, livrable 3). `bin/` et les pages web ne sont pas mesurés : les tests de bout en bout les lancent dans un autre processus.

Contrôle automatique (commande, emplacement dans la CI) :

```bash
vendor/bin/phpunit --coverage-clover=/tmp/clover.xml
php outils/verifier_couverture.php /tmp/clover.xml   # code 1 si un seuil n'est pas tenu
```

Ajouté à la CI à l'étape 9.

## 6. Ce que la couverture ne dit pas

| N° | Erreur introduite volontairement (fichier, ligne) | Suite existante | Notre suite | Commentaire |
|---|---|---|---|---|
| 1 | `LegacyServiceCalculator.php:55` : `2 / 3` → `0.67` | non | oui (9 tests) | les états signés ne bougent pas (snapshots) |
| 2 | `OfficialReportService.php:122` : `','` → `'.'` | non | oui (8 tests) | vu par la chaîne CLI et les golden masters |
| 3 | `CsvLegacyImporter.php:68` : `str_replace` retiré | non | oui (1 test) | vu par le réimport des archives seulement |
| 4 | `ServiceCalculator.php:48` : `round(…, 2)` → `round(…, 1)` | non | oui (1 test) | la page web ne le voit pas : elle lit le cache |
| 5 | `ReportService.php:68` : `<` → `>` (alerte) | non | non | ligne exécutée, alerte jamais vérifiée |

Conclusion:
La suite existante ne détecte aucune des cinq erreurs.
La nôtre en détecte quatre, dont deux par un seul test.
Une ligne couverte n'est pas une ligne vérifiée (erreurs 3 et 5).
Les golden masters sont le filet le plus large.
L'alerte de sous-service n'est vérifiée par aucun test.

## 7. Ce qui n'est pas testé, et raison

- Alerte de sous-service: aucune règle client ne la décrit.
- `AdjustmentImporter`: testé seulement par la chaîne CLI, hors mesure de couverture.
- PHP 8.3: en observation dans la CI (étape 9), montée de version à l'étape 16.
- Charge: étapes 10 et 18.
- Tickets 2, 3, 4, 5 et 6: un test sera écrit avant chaque correction.