<?php
declare(strict_types=1);

namespace Serval\Tests\Regression;

use PHPUnit\Framework\TestCase;
use Serval\Import\CsvLegacyImporter;
use Serval\Import\ExcelServiceImporter;
use Serval\Report\OfficialReportService;
use Serval\Tests\Support\CopieDeLaBase;

/**
 * Défauts connus des imports.
 *
 * @group defauts-connus
 */
final class ImportTest extends TestCase
{
    use CopieDeLaBase;

    private \PDO $pdo;

    protected function setUp(): void
    {
        $this->pdo = $this->copierLaBase();
    }

    protected function tearDown(): void
    {
        $this->supprimerLaCopie();
    }

    /**
     * Le CSV des vacataires, relu avec son encodage (Windows-1252) et sans perdre la ligne incomplète,
     * donne à M. Lebœuf 18 + 21,33 + 4,50 = 43,83 h. Preuves : livrable 5, Q4, D6, ticket n° 9.
     */
    public function testReimportDuCsvDesVacatairesCompteToutesLesHeuresDeMmeLeboeuf(): void
    {
        $this->pdo->exec("DELETE FROM services WHERE source = 'csv:vacataires_2024-2025.csv'");
        (new CsvLegacyImporter($this->pdo))->importer(self::racine() . '/archives/csv/vacataires_2024-2025.csv');

        $total = null;
        foreach ((new OfficialReportService($this->pdo))->lignes('2024-2025') as $l) {
            if ($l['teacher_id'] === 'E013') {
                $total = (float) $l['total_officiel'];
            }
        }
        $this->assertEqualsWithDelta(43.83, $total, 0.005);
    }

    /**
     * L'import annonce 92 lignes pour 2019-2020, la base n'en contient que 91 : une ligne sans type est refusée
     * par la base sans que l'import le signale. Preuves : journal n° 2, réimport des archives (étape 8).
     */
    public function testImportNAnnonceQueLesLignesEnregistrees(): void
    {
        $this->pdo->exec("DELETE FROM services WHERE source = 'excel:SERVICE_2019-2020.xlsx'");
        $this->pdo->exec("UPDATE annees SET cloturee = 0 WHERE code = '2019-2020'");

        $annoncees = (new ExcelServiceImporter($this->pdo))->importer(self::racine() . '/archives/excel/SERVICE_2019-2020.xlsx');

        $this->assertSame($annoncees, $this->compter($this->pdo, "SELECT COUNT(*) FROM services WHERE source = 'excel:SERVICE_2019-2020.xlsx'"));
    }

    /**
     * Un import refusé reste « STARTED » pour toujours dans le journal. Preuves : étape 7, imports n° 4 et 10, ticket n° 3.
     */
    public function testImportRefuseTermineSonEntreeDuJournal(): void
    {
        try {
            (new ExcelServiceImporter($this->pdo))->importer(self::racine() . '/archives/excel/Interventions_2023-2024.xlsx');
        } catch (\RuntimeException $e) {
            // refus attendu : l'année est clôturée
        }

        $statut = $this->pdo->query('SELECT statut FROM import_log ORDER BY id DESC LIMIT 1')->fetchColumn();
        $this->assertNotSame('STARTED', $statut);
    }
}
