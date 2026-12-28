<?php
declare(strict_types=1);

namespace Serval\Tests\Fonctionnel;

use PHPUnit\Framework\TestCase;
use Serval\Import\CsvLegacyImporter;
use Serval\Tests\Support\CopieDeLaBase;

final class ImportCsvTest extends TestCase
{
    use CopieDeLaBase;

    private \PDO $pdo;
    private $nbImportees;

    protected function setUp(): void
    {
        $this->pdo = $this->copierLaBase();
    }

    protected function tearDown(): void
    {
        $this->supprimerLaCopie();
    }

    private function importerVacataires(): CsvLegacyImporter
    {
        $importer = new CsvLegacyImporter($this->pdo);
        $this->nbImportees = $importer->importer(self::racine() . '/archives/csv/vacataires_2024-2025.csv');
        return $importer;
    }

    public function testImportDesVacatairesNeuvesLignesDontUneSansEnseignant(): void
    {
        // le fichier compte 10 lignes de données
        $importer = $this->importerVacataires();

        $this->assertSame(9, $this->nbImportees);
        $this->assertSame(1, $importer->sansEnseignant);
    }
}
