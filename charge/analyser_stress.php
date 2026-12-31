<?php
/**
 * Résume un test de stress palier par palier, à partir de la sortie CSV de k6.
 * Usage : php charge/analyser_stress.php charge/resultats/stress.csv
 */
$paliers = [10, 25, 50, 100, 150, 200, 300, 400];
$fh = fopen($argv[1], 'r');
$entete = fgetcsv($fh);
$col = array_flip($entete);
$debut = null;
$mesures = [];
$saisies = 0;
while (($l = fgetcsv($fh)) !== false) {
    if ($l[$col['metric_name']] === 'saisies_acceptees') {
        $saisies += (int) $l[$col['metric_value']];
    }
    $t = (int) $l[$col['timestamp']];
    $debut = $debut ?? $t;
    $s = $t - $debut;
    $i = intdiv($s, 60);
    if ($s % 60 < 10) {
        continue; // montée vers le palier : non comptée
    }
    $nom = $i < count($paliers) ? $paliers[$i] . ' utilisateurs' : 'retour au calme (10)';
    $mesures[$nom][$l[$col['metric_name']]][] = (float) $l[$col['metric_value']];
}
printf("%-22s %8s %10s %10s %8s %12s\n", "Palier", "req/s", "médiane", "p95", "erreurs", "contrôles KO");
foreach ($mesures as $nom => $m) {
    $d = $m['http_req_duration'] ?? [0];
    sort($d);
    $p = function ($q) use ($d) { return $d[(int) floor($q * (count($d) - 1))]; };
    $duree = strpos($nom, 'calme') !== false ? 110 : 50;
    $err = $m['http_req_failed'] ?? [0];
    $chk = $m['checks'] ?? [1];
    printf("%-22s %8.1f %8.0f ms %8.0f ms %7.1f %% %7.1f %%\n", $nom, count($d) / $duree, $p(0.5), $p(0.95),
        100 * array_sum($err) / count($err), 100 * (1 - array_sum($chk) / count($chk)));
}
echo "\nSaisies confirmées à l'utilisateur (302) : $saisies\n";
