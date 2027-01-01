# Étape 12 - Refactoring

Chaque pas est un commit, sans changement de comportement : toutes les suites, golden masters compris, restent vertes sans qu'on y touche.

| N° | Pas | Pourquoi | Fichiers | Preuve que rien ne change | Commit |
|---|---|---|---|---|---|
| 1 | Horloge injectable : `Horloge`, `HorlogeSysteme` ; `AcademicYear::current()` et `dateArreteParDefaut()` acceptent une horloge, l'heure du système par défaut | isoler l'accès à l'horloge ; rendre testable la bascule du 1er septembre et la date d'arrêté (tickets n° 5 et 7) | `src/Horloge.php`, `src/HorlogeSysteme.php`, `src/AcademicYear.php`, `src/Report/OfficialReportService.php` | suite complète verte ; nouveaux tests `Unit\HorlogeCaracterisationTest` | |
| 2 | Le principe du calcul en un seul endroit : `RegleHetd::ligne()` (heures × groupes × coefficient × part) et la table des coefficients officiels, alias compris (remplace le `switch`) | calcul « unique en son principe » : les deux moteurs ne diffèrent plus que par leur lecture d'une ligne ; le nouveau type du ticket n° 2 s'ajoutera à un seul endroit | `src/Calculator/RegleHetd.php`, `LegacyServiceCalculator.php`, `ServiceCalculator.php` | 55 tests unitaires des deux moteurs et golden masters verts, sans modification | |
