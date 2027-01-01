<?php
namespace Serval\Repository;

/** Statistiques par UE (vue SQL `v_etd_par_ue`), pour la page « UE ». */
class StatistiquesUeRepository
{
    private $pdo;

    public function __construct(\PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    /**
     * Requête déplacée telle quelle depuis public/index.php (étape 12) : l'année est toujours concaténée,
     * défaut relevé au registre de dette (n° 15), corrigé à l'étape 15.
     */
    public function parAnnee($annee)
    {
        $res = $this->pdo->query("SELECT * FROM v_etd_par_ue WHERE annee = '" . $annee . "' ORDER BY ue");
        return $res ? $res->fetchAll() : array();
    }
}
