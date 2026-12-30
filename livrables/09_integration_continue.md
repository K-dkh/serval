# Étape 9: Intégration continue

Workflow: `.github/workflows/ci.yml`, lancé à chaque `push` et à chaque demande de fusion. Durée : 1 min 02 s.

## 1- Ce qui est vérifié

Sous PHP 7.4 (obligatoire), dans l'image `docker/php74`, chaque étape bloque la fusion si elle échoue :

| Étape | Ce qu'elle vérifie |
|---|---|
| Analyse syntaxique | tout le PHP compile (`php -l`) |
| Suites `existants`, `unitaires`, `fonctionnels`, `bout-en-bout` | une étape par niveau |
| Golden masters (`non-regression`) | états de `reference/` reproduits à l'identique, réimport des archives |
| Couverture | seuils par classe (`outils/verifier_couverture.php`, voir `PLAN_DE_TESTS.md`) |

Rapports (JUnit, couverture) conservés 30 jours en artefacts.

Les tests PHP 7.4 tournent dans l'image du projet : avec le PHP fourni par GitHub, l'import Excel échouait à cause d'une version différente de libxml.

 Branche `master`: protégée. Demande de fusion obligatoire, statut `Tests (PHP 7.4)` requis et branche à jour avant fusion.

## 2- Ce qui ne l'est pas encore

- **Défauts connus** (13 tests, groupe `defauts-connus`) : lancés à titre informatif, rouges jusqu'à leur correction (étape 15).
- **PHP 8.3**, en observation : rouge, 7 échecs et 2 erreurs sur 92 tests. `PayrollExporter.php:33` ne compile plus (`(real)` supprimé), les comparaisons `==` changent des totaux (Benali 60, Fontaine 20,5), et PDO renvoie des entiers et lève des exceptions. À traiter à l'étape 16.
- **Charge** : étapes 10 et 18.
- **Image de production et livraison** : étape 17.