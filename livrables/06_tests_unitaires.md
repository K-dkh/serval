# Étape 6 - Tests unitaires et tests de caractérisation

## 1- La suite unitaire

Création de deux fichiers dans `tests/Unit/`, un par moteur de calcul.

- `LegacyServiceCalculatorTest.php`, pour le moteur officiel (état, paie, clôture) et
- `ServiceCalculatorCaracterisationTest.php` pour le moteur web.

Chaque test construit une ligne en mémoire et appelle directement le calculateur. Ce sont des tests de caractérisation. Ils décrivent ce que fait le code aujourd'hui, même quand il contredit les règles du livrable 5 (ex. TP à 0,67 côté web).

Lancement, dans le conteneur PHP 7.4:

```bash
vendor/bin/phpunit tests/Unit
```

Résultat sur le legacy: **55 tests, 56 assertions, tous verts**.

**Dépend de la version de PHP** : la part vide `''` et la part `'0,5'` du moteur officiel. Ces deux tests sont verts sous PHP 7.4, où `'' == 0` et `'0,5' == 0` sont vrais. Sous PHP 8, ces comparaisons sont fausses, la part vide donne 0 et `'0,5'` donne 50 %. Ils échoueront donc sous PHP 8.3, et c'est voulu. Ils décrivent le comportement actuel.

## 2- Évaluation des tests existants

17 tests, 20 assertions, 1 avertissement, 1 test ignoré (livrable 1).

| Test | Ce qu'il vérifie vraiment | Ce qu'il ne prouve pas |
|---|---|---|
| `ServiceCalculatorTest` (9 tests) | | |
| `testCoefficients` | CM 15, TD 10, TP 6,7, PROJET 5 pour 10 h | Seul le moteur web est testé; le moteur officiel, qui produit l'état et la paie, n'a aucun test. Le cas TP fige 0,67, contraire à la règle (D3). |
| `testDixHeuresDeTpFontSixVirguleSept` | 10 h de TP = 6,7 | Doublon du cas TP précédent. |
| `testGroupesEtPart` | 20 h × 3 groupes × 0,5 = 30 | La part n'est testée qu'en fraction; ni part vide, ni pourcentage, ni virgule. |
| `testTypeInconnuNonCompte` | `SEMINAIRE` = 0 | Son nom présente comme voulu un comportement contraire à la règle de 2016 (TD). |
| `testHeuresNegativesIgnorees` | -4 h = 0 | Même remarque : les classeurs déduisent les heures négatives. |
| `testLeCalculRetourneUnResultat` | `assertNotNull` sur `total()` | Rien : `total()` renvoie toujours un `float`, le test ne peut pas échouer. |
| `AcademicYearTest` (3 tests) | | |
| `testFormeCanonique`, `testBarreOblique` | `2024-2025` et `2019/2020` sont normalisés | Ni `20242025` ni `24-25`, présents dans les données ; ni les années invalides. |
| `testAnneeCourante` | le format `AAAA-AAAA` | Ni la bascule au 1er septembre; utilise `assertRegExp`, obsolète (l'avertissement). |
| `ReportServiceTest` (5 tests) | | Il utilise une base : ce sont des tests fonctionnels, pas unitaires. Leur base est construite depuis `db/schema.sql`, sans le trigger, le cache ni la vue de la vraie base (livrable 3). |
| `testTotauxParEnseignant` | 2 enseignants dans le résultat | Aucune valeur de total. |
| `testDetailEnseignant` | la clé `total` existe | Sa valeur. |
| `testEtatOfficielContientLesColonnes` | le CSV contient « matricule » et « DURAND » | Aucun chiffre de l'état. |
| `testExportPaieNonVide` | 1 ligne écrite, fichier non vide | Le contenu de la ligne. |
| `testWebEgalOfficiel` | ignoré (`markTestSkipped`) depuis 2021 | C'est le seul test qui aurait détecté le ticket n° 1. |

**Conclusion**: les tests existants prouvent que le code s'exécute, pas qu'il calcule juste. Aucun ne vérifie un total de l'état officiel ou de la paie, et le moteur officiel n'était pas testé du tout.