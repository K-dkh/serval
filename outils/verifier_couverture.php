<?php
/**
 * Contrôle automatique de la couverture (étape 8): échoue si une classe critique passe sous son seuil.
 *
 * Usage:
 *   vendor/bin/phpunit --coverage-clover=/tmp/clover.xml
 *   php outils/verifier_couverture.php /tmp/clover.xml
 *
 * Code de sortie: 0 si tous les seuils sont tenus, 1 sinon. Justification des seuils: PLAN_DE_TESTS.md,section 5.
 */
$seuils = [
    // couverture de lignes minimale, en %
    'Serval\Calculator\LegacyServiceCalculator' => 100,
    'Serval\Calculator\ServiceCalculator'       => 100,
    'Serval\Report\OfficialReportService'       => 95,
    'Serval\Import\ExcelServiceImporter'        => 95,
    'Serval\Import\CsvLegacyImporter'           => 90,
    'Serval\AcademicYear'                       => 90,
];

if ($argc < 2 || !is_file($argv[1])) {
    fwrite(STDERR, "Usage : php outils/verifier_couverture.php <rapport clover.xml>\n");
    exit(2);
}

$mesures = [];
foreach (simplexml_load_file($argv[1])->xpath('//class') as $classe) {
    // selon la version de PHPUnit, le nom est complet, ou l'espace de noms est à part (« global » s'il n'y en a pas)
    $nom = (string) $classe['name'];
    $espace = (string) $classe['namespace'];
    if (strpos($nom, '\\') === false && $espace !== '' && $espace !== 'global') {
        $nom = $espace . '\\' . $nom;
    }
    $lignes = (int) $classe->metrics['statements'];
    $couvertes = (int) $classe->metrics['coveredstatements'];
    $mesures[$nom] = $lignes > 0 ? 100 * $couvertes / $lignes : 100;
}

$echecs = 0;
foreach ($seuils as $classe => $seuil) {
    $mesure = $mesures[$classe] ?? 0;
    $ok = $mesure >= $seuil;
    $echecs += $ok ? 0 : 1;
    printf("%-45s %6.2f %%  (seuil %3d %%)  %s\n", $classe, $mesure, $seuil, $ok ? 'OK' : 'SOUS LE SEUIL');
}
exit($echecs === 0 ? 0 : 1);