<?php
declare(strict_types=1);

namespace Serval\Tests\Fonctionnel;

use PHPUnit\Framework\TestCase;
use Serval\Import\ExcelServiceImporter;
use Serval\Tests\Support\CopieDeLaBase;

final class ImportExcelTest extends TestCase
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

    public function testImportAjouteLesLignesAnnonceesEtLesJournalise(): void
    {
        $avant = $this->compter($this->pdo, 'SELECT COUNT(*) FROM services');

        $n = (new ExcelServiceImporter($this->pdo))->importer(self::racine() . '/archives/excel/services_2025-2026.xlsx');

        $this->assertSame(53, $n);
        $this->assertSame($avant + 53, $this->compter($this->pdo, 'SELECT COUNT(*) FROM services'));
        $journal = $this->pdo->query('SELECT statut, nb_lignes FROM import_log ORDER BY id DESC LIMIT 1')->fetch();
        $this->assertSame('OK', $journal['statut']);
        $this->assertEquals(53, $journal['nb_lignes']);
    }

    public function testImportRefuseSurAnneeClotureeSansRienAjouter(): void
    {
        $avant = $this->compter($this->pdo, "SELECT COUNT(*) FROM services WHERE annee = '2023-2024'");

        try {
            (new ExcelServiceImporter($this->pdo))->importer(self::racine() . '/archives/excel/Interventions_2023-2024.xlsx');
            $this->fail("L'import aurait dû être refusé");
        } catch (\RuntimeException $e) {
            $this->assertStringContainsString('cloturee', $e->getMessage());
        }

        $this->assertSame($avant, $this->compter($this->pdo, "SELECT COUNT(*) FROM services WHERE annee = '2023-2024'"));
        // le journal garde une entrée commencée, jamais terminée
        $journal = $this->pdo->query('SELECT statut FROM import_log ORDER BY id DESC LIMIT 1')->fetch();
        $this->assertSame('STARTED', $journal['statut']);
    }
}
