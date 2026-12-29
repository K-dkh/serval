<?php
declare(strict_types=1);

namespace Serval\Tests\Regression;

use PHPUnit\Framework\TestCase;
use Serval\Report\OfficialReportService;
use Serval\Report\ReportService;
use Serval\Tests\Support\CopieDeLaBase;

/**
 * Défauts connus de l'écran « Services » (ticket n° 1). Preuves: livrable 5, décision D4.
 *
 * @group defauts-connus
 */
final class EcranEgalOfficielTest extends TestCase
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

    private static function parEnseignant(array $totaux): array
    {
        $resultat = [];
        foreach ($totaux as $t) {
            $resultat[(string) $t['teacher']['id']] = round((float) $t['total'], 2);
        }
        return $resultat;
    }

    public function testEcranAfficheLeTotalOfficiel(): void
    {
        $ecran = self::parEnseignant((new ReportService($this->pdo))->totalsForYear('2024-2025'));

        $attendu = [];
        $obtenu = [];
        foreach ((new OfficialReportService($this->pdo))->lignes('2024-2025') as $l) {
            $attendu[$l['teacher_id']] = round((float) $l['total_officiel'], 2);
            $obtenu[$l['teacher_id']] = $ecran[$l['teacher_id']] ?? 0.0;
        }

        $this->assertSame($attendu, $obtenu);
    }

    public function testCacheJamaisPerime(): void
    {
        $service = new ReportService($this->pdo);

        $this->assertSame(
            self::parEnseignant($service->totalsForYear('2024-2025', false)),
            self::parEnseignant($service->totalsForYear('2024-2025', true))
        );
    }
}
