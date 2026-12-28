# Étape 7 - Tests fonctionnels et tests de bout en bout

## 1- Organisation

Les tests sont dans `tests/Fonctionnel/` et `tests/BoutEnBout/`. Chaque test copie `data/serval.sqlite` dans un fichier temporaire (`tests/Support/CopieDeLaBase.php`), travaille sur cette copie, transmise aux scripts et au serveur web par `SERVAL_DB`, puis la supprime. L'original n'est jamais touché, chaque test part de la même base, se rejoue à volonté et ne dépend pas de l'ordre d'exécution.


## 2- Ce qui est testé

| Ce qui est demandé | Test | Ce qu'il vérifie |
|---|---|---|
| Import d'un classeur | `ImportExcelTest` | le classeur 2025-2026 ajoute 53 lignes, journalisées « OK »; un classeur d'une année clôturée (2023-2024) est refusé sans rien ajouter |
| Import d'un CSV | `ImportCsvTest` | le CSV des vacataires 2024-2025 importe 9 lignes, dont 1 sans enseignant |
| État officiel | `EtatOfficielTest` | année ouverte: recalculée avec les ajustements (A. Martin: 194,83 + 3 = 197,83); année clôturée. L'état signé est relu, même si une ligne est ajoutée |
| Clôture | `ClotureTest` | `cloturer_annee.php` fige 16 états pour 2024-2025; une seconde clôture est refusée |
| Consultation et saisie par les pages web | `PagesWebTest` | la page « Services 2024-2025 » affiche 195,12 pour A. Martin; une ligne saisie par le formulaire apparaît sur la fiche de l'enseignant |
| Chaîne en ligne de commande | `ChaineCliTest` | `import_ajustements.php` puis `export_officiel.php`: l'ajustement de 5 h apparaît dans l'état de C. Bernard (198,00) |
| Fichier remis au partenaire | `FichierPaieTest` | `export_paie.php` au 30/06/2025: le fichier produit aujourd'hui, octet par octet |

Comme à l'étape 6, les tests décrivent le comportement actuel, sans le corriger.

## 3- Ce que les tests ont fait apparaître

- **Le fichier de paie produit aujourd'hui ne respecte plus la convention DRH** (`docs/partenaires/format_export_paie.md`). Les heures sont les mêmes que dans le fichier accepté du 30/06/2025 (`reference/`), mais pas le format:

  | | Convention DRH et fichier accepté | Fichier produit aujourd'hui |
  |---|---|---|
  | En-tête | `MATRICULE;NOM;...` | `matricule,nom,...` |
  | Séparateur | `;` | `,` |
  | Décimales | `28,50` | `28.5` |
  | Date d'arrêté | `30/06/2025` | `2025-06-30` |
  | Fin de ligne | CR LF | LF |

  La convention précise que tout fichier non conforme est rejeté en bloc. Le changement vient du commit `0113d2f` du 14/10/2025, « Export paie: simplification du code (fputcsv) ».
  
- **Un import refusé laisse une entrée « STARTED » dans le journal**, jamais terminée. C'est le cas des imports n° 4 et 10 de la base.