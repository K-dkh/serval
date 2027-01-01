# Étape 12 - Refactoring

Chaque pas est un commit, sans changement de comportement : toutes les suites, golden masters compris, restent vertes sans qu'on y touche.

| N° | Pas | Pourquoi | Fichiers | Preuve que rien ne change | Commit |
|---|---|---|---|---|---|
| 1 | Horloge injectable : `Horloge`, `HorlogeSysteme` ; `AcademicYear::current()` et `dateArreteParDefaut()` acceptent une horloge, l'heure du système par défaut | isoler l'accès à l'horloge ; rendre testable la bascule du 1er septembre et la date d'arrêté (tickets n° 5 et 7) | `src/Horloge.php`, `src/HorlogeSysteme.php`, `src/AcademicYear.php`, `src/Report/OfficialReportService.php` | suite complète verte ; nouveaux tests `Unit\HorlogeCaracterisationTest` | |
