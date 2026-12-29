<?php
declare(strict_types=1);

namespace Serval\Tests\NonRegression;

use PHPUnit\Framework\TestCase;
use Serval\Report\OfficialReportService;
use Serval\Tests\Support\CopieDeLaBase;

/**
 * Golden masters: les sorties du système comparées, octet par octet, aux états archivés de reference/.
 * Le fichier de paie, qui ne passe pas, est dans tests/Regression (le défaut est connu, ticket n° 7).
 */
final class GoldenMasterTest extends TestCase
{
    use CopieDeLaBase;

    private OfficialReportService $etat;

    protected function setUp(): void
    {
        $this->etat = new OfficialReportService($this->copierLaBase());
    }

    protected function tearDown(): void
    {
        $this->supprimerLaCopie();
    }

    private static function reference(string $fichier): string
    {
        return file_get_contents(self::racine() . '/reference/' . $fichier);
    }

    /**
     * @dataProvider anneesSignees
     */
    public function testEtatSigneReproduitALIdentique(string $annee): void
    {
        $this->assertSame(self::reference('etat_services_' . $annee . '.csv'), $this->etat->toCsv($annee));
    }

    public function anneesSignees(): array
    {
        $annees = [];
        foreach (['2018-2019', '2019-2020', '2020-2021', '2021-2022', '2022-2023', '2023-2024'] as $a) {
            $annees[$a] = [$a];
        }
        return $annees;
    }

    public function testEtatProvisoire20242025ReproduitALIdentique(): void
    {
        $this->assertSame(self::reference('etat_services_2024-2025_provisoire.csv'), $this->etat->toCsv('2024-2025'));
    }

    public function testDetailDesLignes20242025ReproduitALIdentique(): void
    {
        $this->assertSame(self::reference('detail_lignes_2024-2025_provisoire.csv'), $this->etat->detailCsv('2024-2025'));
    }
}
