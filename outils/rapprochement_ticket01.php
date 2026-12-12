<?php
// Outil d'analyse (étape 5, ticket n° 1) : rapprochement web / état officiel.
// Ne modifie aucune donnée : lit le cache, recalcule à blanc.
// Usage (dans le conteneur) : SERVAL_DB=/tmp/serval.sqlite php outils/rapprochement_ticket01.php 2024-2025
require __DIR__ . '/../src/bootstrap.php';

use Serval\AcademicYear;
use Serval\Calculator\LegacyServiceCalculator;
use Serval\Calculator\ServiceCalculator;
use Serval\Database;
use Serval\Report\OfficialReportService;
use Serval\Repository\AdjustmentRepository;
use Serval\Repository\ServiceRepository;
use Serval\Repository\TeacherRepository;

$annee = AcademicYear::normalize(isset($argv[1]) ? $argv[1] : '2024-2025');
$pdo = Database::get();
$config = Database::config();

$officiel = array();
foreach ((new OfficialReportService($pdo))->lignes($annee) as $l) {
    $officiel[$l['teacher_id']] = $l;
}
$cache = array();
$st = $pdo->prepare('SELECT teacher_id, total_etd FROM cache_totaux WHERE annee = ?');
$st->execute(array($annee));
foreach ($st->fetchAll() as $r) {
    $cache[$r['teacher_id']] = (float) $r['total_etd'];
}

$web = new ServiceCalculator($config['coefficients']);
$services = new ServiceRepository($pdo);
$ajustements = new AdjustmentRepository($pdo);

function cause(array $l, $legacy, $web)
{
    if (abs($legacy - $web) < 1e-9) {
        return null;
    }
    $type = strtoupper(trim((string) $l['type']));
    if ($l['etd_impose'] !== null && $l['etd_impose'] !== '') {
        return 'arrondi';
    }
    if ($type !== '' && $type[0] === '#') {
        return 'ligne #';
    }
    if (!in_array($type, array('CM', 'TD', 'TP', 'PROJET'), true)) {
        return 'type ' . $type;
    }
    if ((float) $l['heures'] == 999) {
        return 'heures 999';
    }
    if ((float) $l['heures'] < 0) {
        return 'heures negatives';
    }
    if ($l['part'] === null || $l['part'] === '') {
        return 'part vide';
    }
    if (is_string($l['part']) && !is_numeric($l['part'])) {
        return "part texte '" . $l['part'] . "'";
    }
    return $type === 'TP' ? 'coef TP + arrondi' : 'arrondi';
}

printf("%-7s %-18s %9s %9s %9s %8s %8s  %s\n", 'id', 'nom', 'officiel', 'affiche', 'ecart', 'cache', 'ajust', 'causes (officiel - web, par ligne)');
foreach ((new TeacherRepository($pdo))->allByName() as $t) {
    $id = (string) $t['id'];
    $lignes = $services->findByTeacherAndYear($id, $annee);
    if (!isset($officiel[$id]) && count($lignes) === 0) {
        continue;
    }
    $frais = $web->total($lignes);
    $affiche = isset($cache[$id]) ? $cache[$id] : $frais;
    $off = isset($officiel[$id]) ? (float) $officiel[$id]['total_officiel'] : 0.0;
    $causes = array();
    foreach ($lignes as $l) {
        $legacy = new LegacyServiceCalculator();
        $c = cause($l, $legacy->calculerLigne($l), $web->etdLigne($l));
        if ($c !== null) {
            $causes[$c] = (isset($causes[$c]) ? $causes[$c] : 0) + $legacy->calculerLigne($l) - $web->etdLigne($l);
        }
    }
    $txt = array();
    foreach ($causes as $k => $v) {
        $txt[] = $k . ' ' . number_format($v, 2, ',', '');
    }
    printf("%-7s %-18s %9s %9s %9s %8s %8s  %s\n", $id, mb_substr($t['nom'] . ' ' . $t['prenom'], 0, 18),
        number_format($off, 2, ',', ''), number_format($affiche, 2, ',', ''), number_format($off - $affiche, 2, ',', ''),
        number_format($affiche - $frais, 2, ',', ''), number_format($ajustements->totalFor($id, $annee), 2, ',', ''), implode(' ; ', $txt));
}

