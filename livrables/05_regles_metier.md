# Étape 5 - Reconstruction des règles métier

## 1. Règles réellement appliquées

« Officiel » = `LegacyServiceCalculator` (état, paie, clôture), « Web » = `ServiceCalculator`, « Vue » = `v_etd_par_ue`.

| Règle | Depuis quand | Officiel | Web | Vue | Attestée par |
|---|---|---|---|---|---|
| CM = 1,5 ; TD = 1 ; PROJET = 0,5 | 2016 | oui | oui (depuis 2021) | oui | `REGLES_METIER.md`, formules des classeurs, `LegacyServiceCalculator.php:48-65` et `ServiceCalculator.php:13-18` |
| **TP = 2/3** | 2016 (règle), appliquée par les classeurs depuis 2018-2019 | 2/3 | **0,67** (depuis la refonte de 2021, commit `ed6c706`) | 0,67 | `REGLES_METIER.md`, formules des 5 classeurs (2/3 en dur jusqu'en 2024-2025, `=2/3` dans `Parametres` en 2025-2026), états signés et confirmé par le client (Q1) |
| Alias `COURS`, `LAB`, `PRJ`, `PROJECT` | classeur 2018-2019 | oui | **non** (comptés 0) | non (comptés en TD) | formules ; `LegacyServiceCalculator.php:49-61` |
| Type inconnu compté comme du TD | 12/01/2016 (conseil de département) | oui | **non** (0) | oui | `REGLES_METIER.md`, formules (coefficient 1 par défaut), note de l'onglet `Parametres` 2025-2026 |
| Valeur HETD imposée (`RESP`, `etd_impose`) prioritaire | classeur 2023-2024 (note d'en-tête), colonne dédiée en 2024-2025 | oui | oui | oui | en-tête de `Interventions_2023-2024.xlsx`, formules 2024+, `LegacyServiceCalculator.php:28` |
| Ligne dont le type commence par `#` = annulée | classeur 2018-2019 | oui | oui, mais seulement parce que le type est inconnu | non (comptée en TD) | formules, ligne 686 (« reporté au S2 - ne pas compter ») |
| Heures = 999 : ligne à recalculer, comptée 0 | classeur 2018-2019 | oui (+ « A RECALCULER ») | **non** (999 × coefficient) | non | formules, ajustement n° 1 de 2019-2020 (« ligne 999 du classeur »), ligne 711 |
| Part vide = 100 % | classeur 2018-2019 | oui | **non** (0) | oui si NULL, non si chaîne vide | formules (`IF(part="",100,…)`), ligne 651 (« part non renseignée ») |
| Part en pourcentage, puis en fraction | % jusqu'en 2023-2024 ; fraction depuis 2024-2025 | oui (> 1 lu comme %) | oui | oui | `CHANGELOG.md` 2.3 (2024), en-têtes des classeurs |
| Heures négatives = correction de saisie, déduites | formules depuis 2018-2019 ; cas réels en 2024-2025 et 2025-2026 | oui | **non** (0) | oui | lignes 594 et 697 (« correction de saisie ») et `ServiceCalculator.php:40-42` |
| Groupes vide ou 0 = 1 groupe | non daté | oui | oui | non | `LegacyServiceCalculator.php:37`, `ServiceCalculator.php:43` |
| Arrondi | total arrondi au centième (officiel), chaque ligne arrondie (web, depuis 2021) | total | **par ligne** | total | `OfficialReportService.php:67` ; `ServiceCalculator.php:48` |
| Ajustements validés par la direction, ajoutés au total | 2019 (v1.6) | oui | **non** | non | `CHANGELOG.md` 1.6, `OfficialReportService.php:60-67` |
| Décharges déduites du service dû | 2022 (v2.1) | oui | **non** (l'alerte compare au service dû complet) | RAS | `CHANGELOG.md` 2.1, `ReportService.php:68` |
| Année clôturée: l'état figé fait foi | 2019 (v1.6) | oui | non (recalcule) | non | `CHANGELOG.md` 1.6, `PROCEDURE_CLOTURE.md`, `OfficialReportService.php:44-45` |

**Des règles sont annoncées mais appliquées nulle part**. Aucun code n'applique l'arrondi « au quart d'heure supérieur » et la suppression des doublons à l'import (`REGLES_METIER.md`, 2016). Et les états signés ne sont pas arrondis au quart d'heure (ex. 197,83).

## 2. Contradictions entre les sources

Questions envoyées au client le 10/12/2026, réponses reçues le 12/12/2026 (`QUESTIONS_CLIENT.md`).

| Sujet | Ce que disent les sources | Tranché |
|---|---|---|
| Coefficient TP | `REGLES_METIER.md` (2016) : 2/3. README (2021) : « TP = 0,67 est la règle officielle (voir l'onglet `Parametres`) ». Onglet `Parametres` 2018-2024 : 0,67 **affiché**, utilisé par aucune formule ; toutes les formules calculent 2/3. | **2/3 partout, écran compris** ; l'état 2023-2024, signé avec 0,67, reste tel quel (Q1, D3). |
| Total affiché à l'écran | Le web affiche un total sans ajustements ni décharges ; l'état officiel les inclut. | **L'écran affiche le total de l'état officiel**, ajustements compris et pour une année clôturée, l'état signé (Q2, D4). |
| Types inconnus | `REGLES_METIER.md` et classeurs : comptés en TD. README : « rejetés ». Web : comptés 0. | TD : la règle du conseil (2016) et les classeurs concordent ; le README les contredit. |
| Heures négatives | README : « Le nombre d'heures est toujours positif ». Classeurs et commentaires des lignes : corrections volontaires, déduites. | Déduites : les classeurs et les données réelles l'emportent. |
| Doublons | `REGLES_METIER.md` : supprimés à l'import. Le classeur 2024-2025 contient deux lignes identiques pour S. Moreau (INFO-L2-BD, TD 18 h). | **Deux groupes réels, les deux comptent** ; un doublon = le même fichier importé deux fois (Q3, D5). |
| Ligne 677 sans enseignant | Nom illisible dans la base (`LEB\x8cUF`). | **Rattachée à M. Lebœuf (E013) sur preuve** : le fichier est en Windows-1252 ; relu ainsi, le nom est exactement « LEBŒUF Maëlle », et l'UE (INFO-L1-WEB) est celle de sa ligne 676 (Q4, D6). |
| Part écrite `0,5` (S. Benali) | Commentaire : « co-animation avec A. Roux ». L'officiel la compte à 100 % (en PHP 7.4, `'0,5' == 0` est vrai). | **12 h, soit 60 h au total** ; correction par la lecture de la part, sans retoucher le chiffre ni le fichier de paie du 30/06/2025 (Q5, D7). |
| « Tous les calculs passent par le nouveau moteur » | `CHANGELOG.md` 2.0 et `ARCHITECTURE.md`. Le code : non (livrable 2). | Faux, la passation du stagiaire (2021) signalait déjà des écarts non expliqués. |

## 3. Ticket n° 1 - diagnostic chiffré

Chiffres produits par `outils/rapprochement_ticket01.php`, exécuté sous PHP 7.4 sur une copie de la base. Il lit le cache sans le modifier et recalcule chaque ligne avec les deux moteurs. Les valeurs officielles sont identiques à `reference/etat_services_2024-2025_provisoire.csv` ; les valeurs affichées sont celles citées par le ticket.

### 3.1 Rapprochement 2024-2025

| Enseignant | Officiel | Affiché | Écart | Causes chiffrées (officiel - affiché) |
|---|---|---|---|---|
| BENALI Sofiane (VAC) | 72,00 | 0,00 | 72,00 | cache périmé 26,80 ; part `0,5` lue 24,00 ; type `LAB` 21,33 ; TP -0,13 |
| BERNARD Claire | 193,00 | 193,08 | -0,08 | TP -0,08 |
| DUBOIS Marc | 381,83 | 397,30 | -15,47 | heures négatives -13,33 ; ajustement -1,50 ; TP -0,63 |
| FONTAINE Hervé (VAC) | 28,50 | 8,04 | 20,46 | cache périmé 12,50 ; part vide 8,00 ; TP -0,04 |
| GARCIA Inès | 161,67 | 161,92 | -0,25 | TP -0,25 |
| LAURENT Nicolas | 191,33 | 191,96 | -0,63 | TP -0,63 |
| LEBŒUF Maëlle (VAC) | 18,00 | 18,00 | 0,00 | - (25,83 h manquent dans les deux, voir 3.3) |
| LEFÈVRE Élodie | 197,00 | 179,30 | 17,70 | part vide 18,00 ; TP -0,30 |
| MARTIN Alice | 197,83 | 195,12 | 2,71 | ajustement 3,00 ; TP -0,29 |
| MARTIN Jean (E007) | 195,67 | 165,84 | 29,83 | type `PRJ` 30,00 ; TP -0,17 |
| MARTIN Jean (E008) | 388,33 | 378,78 | 9,55 | type `SOUTIEN` 10,00 ; TP -0,45 |
| MOREAU Sophie | 204,33 | 208,52 | -4,19 | cache périmé -4,00 ; TP -0,19 |
| N'DIAYE Awa (VAC) | 45,67 | 45,76 | -0,09 | TP -0,09 |
| NGUYEN Minh | 97,50 | 97,62 | -0,12 | TP -0,12 |
| PETIT Thomas | 191,33 | 191,52 | -0,19 | TP -0,19 |
| ROUX Antoine | 90,67 | 90,88 | -0,21 | TP -0,21 |

« TP » regroupe le coefficient (0,67 au lieu de 2/3) et l'arrondi de chaque ligne.

### 3.2 Rapprochement 2025-2026 (écarts constatés aussi)

| Enseignant | Officiel | Affiché | Écart | Causes |
|---|---|---|---|---|
| MARTIN Jean (E007) | 159,67 | 659,30 | -499,63 | ligne 999 comptée par le web -499,50 ; TP -0,13 |
| DUBOIS Marc | 240,00 | 264,48 | -24,48 | heures négatives -24,00 ; TP -0,48 |
| BENALI Sofiane | 34,67 | 13,40 | 21,27 | type `LAB` 21,33 ; TP -0,07 |
| LEBŒUF Maëlle | 30,00 | 18,00 | 12,00 | type `TUTORAT` 12,00 |
| MARTIN Jean (E008) | 193,00 | 183,00 | 10,00 | type `SOUTIEN` 10,00 |
| ROUX Antoine | 84,67 | 74,80 | 9,87 | type `TUTORAT` 10,00 ; TP -0,13 |
| GARCIA Inès | 67,00 | 59,00 | 8,00 | type `TUTORAT` 8,00 |
| 8 autres enseignants | | | de -0,20 à 0,00 | TP uniquement |

### 3.3 Nature de chaque cause

| Cause | Anomalie du web, de l'officiel, ou écart normal ? | Preuve |
|---|---|---|
| TP 0,67 et arrondi par ligne | anomalie du web (confirmé : Q1, D3) | formules des classeurs (2/3) ; états signés |
| Part vide comptée 0 | anomalie du web | formule `IF(part="",100,…)` ; commentaire « part non renseignée » |
| Types alias et inconnus comptés 0 | anomalie du web | `REGLES_METIER.md` (2016) ; formules ; note `Parametres` 2025-2026 |
| Heures négatives ignorées | anomalie du web | lignes 594 et 697 « correction de saisie » ; formules |
| Ligne 999 comptée | anomalie du web | formules ; `LegacyServiceCalculator.php:32-35` |
| Ajustements absents | anomalie du web : l'écran doit afficher le total officiel (Q2, D4) | `PROCEDURE_CLOTURE.md` : ajustements validés par la direction |
| Cache périmé | anomalie du web : le trigger ne vide le cache qu'à l'insertion, avec l'année écrite telle quelle | Benali et Fontaine : lignes CSV du 10/02/2025 avec l'année `20242025` ou `2024/2025`, cache du 16/10/2024 ; Moreau : ligne 602 corrigée à la main le 12/05/2025 (16 h -> 14 h, classeur : 16), cache du 16/10/2024 |
| Part `0,5` comptée 100 % | **anomalie de l'officiel** (et le web la compte 0) : 24 h au lieu de 12 h, déjà transmises à la paie (`reference/paie_…`, Benali 72,00) | ligne 673, commentaire « co-animation » ; Q5, D7 |
| Ligne Lebœuf sans enseignant | anomalie d'import, commune aux deux : 21,33 h absentes de l'état et de la paie | ligne 677 : le CSV est en Windows-1252, l'import le convertit comme de l'ISO-8859-1, d'où `LEB\x8cUF` ; Q4, D6 |
| Ligne Lebœuf perdue à l'import | anomalie d'import, commune aux deux : 4,50 h (INFO-L2-POO, TD) absentes de l'état et de la paie | le fichier compte 10 lignes, l'import en annonce 9 (`import_log` n° 9) ; la ligne `E013;LEBŒUF;Maëlle;20242025;INFO-L2-POO;TD;4,50;1` n'a que 8 champs et est ignorée sans message (`CsvLegacyImporter.php:45-46`, « ligne incomplète ») |

**Réponse à la question du ticket (« Qui a raison ? »)** : pour tous les cas cités, l'état provisoire applique les règles des classeurs et des états signés et les écarts viennent du web. Deux exceptions, confirmées par le client : S. Benali, compté 12 h de trop par l'état (60 h et non 72 h), et M. Lebœuf, à qui il manque 25,83 h dans l'état comme à l'écran (21,33 h de la ligne 677 et 4,50 h de la ligne perdue à l'import).

### 3.4 Propositions de correction, par priorité (rien n'est corrigé à cette étape)

1. **Avant la signature de l'état 2024-2025** : réparer la lecture de la part (S. Benali : 60 h) et l'import CSV (encodage Windows-1252, lignes incomplètes signalées au lieu d'être ignorées), puis réimporter pour M. Lebœuf (D6, D7).
2. **Un seul calcul, celui des classeurs** : TP à 2/3, alias et types inconnus, part vide, heures négatives, ligne 999, ajustements ; l'écran affiche le total officiel (D3, D4).
3. **Fiabiliser le cache** : l'invalider aussi lors des modifications et sur l'année normalisée, puis le recalculer entièrement (`recalculer_cache.php --tout`).
4. **Faire normaliser l'année par l'import CSV.**
Les tests automatisés qui reproduisent chaque cause seront écrits à l'étape 8, comme le prévoit le sujet.

