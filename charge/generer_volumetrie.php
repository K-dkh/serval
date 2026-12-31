<?php
/**
 * Fabrique une base de volumétrie à partir d'une copie de la base SERVAL : chaque enseignant est
 * dupliqué (matricule et nom suffixés), avec ses lignes de service, ses corrections manuelles, ses
 * décharges et ses états signés.
 *
 * Usage : php generer_volumetrie.php <base source> <base cible> [facteur]
 *         facteur 100 (défaut) : 1 600 enseignants, environ 44 000 lignes de service
 *
 * La base source n'est pas modifiée.
 */
if ($argc < 3) {
    fwrite(STDERR, "Usage : php generer_volumetrie.php <base source> <base cible> [facteur]\n");
    exit(2);
}
$facteur = isset($argv[3]) ? (int) $argv[3] : 100;
if (!copy($argv[1], $argv[2])) {
    fwrite(STDERR, "Copie impossible vers " . $argv[2] . "\n");
    exit(1);
}
$pdo = new PDO('sqlite:' . $argv[2]);
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$pdo->beginTransaction();
$requetes = array(
    "INSERT INTO teachers (id, nom, prenom, statut, service_du, email, actif)
     SELECT id || :s, nom || :s, prenom, statut, service_du, email, actif FROM teachers WHERE id NOT LIKE '%-%'",
    "INSERT INTO services (annee, teacher_id, teacher_nom_source, ue, libelle, type, heures, groupes, part, etd_impose, commentaire, source, created_at)
     SELECT annee, teacher_id || :s, teacher_nom_source, ue, libelle, type, heures, groupes, part, etd_impose, commentaire, 'volumetrie', created_at
     FROM services WHERE teacher_id IS NOT NULL AND teacher_id NOT LIKE '%-%'",
    "INSERT INTO adjustments (annee, teacher_id, heures_etd, motif, valide_par, date_validation, origine, created_at)
     SELECT annee, teacher_id || :s, heures_etd, motif, valide_par, date_validation, origine, created_at FROM adjustments WHERE teacher_id NOT LIKE '%-%'",
    "INSERT INTO decharges (annee, teacher_id, heures, motif)
     SELECT annee, teacher_id || :s, heures, motif FROM decharges WHERE teacher_id NOT LIKE '%-%'",
    "INSERT INTO snapshots (annee, teacher_id, nom, prenom, statut, service_du, decharges, total_etd, ajustements, total_officiel, solde, observations, created_at)
     SELECT annee, teacher_id || :s, nom || :s, prenom, statut, service_du, decharges, total_etd, ajustements, total_officiel, solde, observations, created_at
     FROM snapshots WHERE teacher_id NOT LIKE '%-%'",
);
for ($k = 1; $k < $facteur; $k++) {
    foreach ($requetes as $sql) {
        $pdo->prepare($sql)->execute(array(':s' => sprintf('-%03d', $k)));
    }
}
$pdo->exec('DELETE FROM cache_totaux');
$pdo->commit();
foreach (array('teachers', 'services', 'snapshots', 'adjustments') as $t) {
    echo str_pad($t, 12) . $pdo->query('SELECT COUNT(*) FROM ' . $t)->fetchColumn() . "\n";
}
