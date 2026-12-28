<?php
declare(strict_types=1);

namespace Serval\Tests\Fonctionnel;

use PHPUnit\Framework\TestCase;
use Serval\Report\OfficialReportService;
use Serval\Tests\Support\CopieDeLaBase;

final class EtatOfficielTest extends TestCase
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

    private function ligneDe(string $matricule, string $annee): array
    {
        foreach ((new OfficialReportService($this->pdo))->lignes($annee) as $l) {
            if ($l['teacher_id'] === $matricule) {
                return $l;
            }
        }
        $this->fail('Aucune ligne pour ' . $matricule);
    }

    public function testAnneeOuverteRecalculeeAvecLesAjustements(): void
    {
        $l = $this->ligneDe('E003', '2024-2025');

        $this->assertEquals(194.83, $l['total_etd']);
        $this->assertEquals(3, $l['ajustements']);
        $this->assertEquals(197.83, $l['total_officiel']);
    }

    public function testAnneeClotureeRelitLEtatSigneSansRecalculer(): void
    {
        $this->pdo->exec("INSERT INTO services (annee, teacher_id, ue, type, heures, groupes, part, source)
                          VALUES ('2023-2024', 'E001', 'UE-TEST', 'TD', 10, 1, 1, 'test')");

        $l = $this->ligneDe('E001', '2023-2024');

        $this->assertEquals(193.08, $l['total_officiel']);
    }
}
