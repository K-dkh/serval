<?php
declare(strict_types=1);

namespace Serval\Tests\Regression;

use PHPUnit\Framework\TestCase;
use Serval\Calculator\ServiceCalculator;

/**
 * Défauts connus du moteur web (ticket n° 1): il doit calculer comme le moteur officiel et les classeurs.
 * Preuves: livrable 5 (section 3.3), décision D3.
 *
 * @group defauts-connus
 */
final class CalculWebTest extends TestCase
{
    private function calcul(array $champs): float
    {
        return (new ServiceCalculator())->etdLigne(array_merge(
            ['type' => 'TD', 'heures' => 10, 'groupes' => 1, 'part' => 1, 'etd_impose' => null],
            $champs
        ));
    }

    public function testTpCompteDeuxTiers(): void
    {
        $this->assertEqualsWithDelta(2.0, $this->calcul(['type' => 'TP', 'heures' => 3]), 0.005);
    }

    public function testPartVideCompteCentPourCent(): void
    {
        $this->assertEqualsWithDelta(10.0, $this->calcul(['part' => null]), 0.005);
    }

    public function testAliasCompteCommeLeTypeOfficiel(): void
    {
        $this->assertEqualsWithDelta(2.0, $this->calcul(['type' => 'LAB', 'heures' => 3]), 0.005);
    }

    public function testTypeInconnuCompteCommeDuTd(): void
    {
        $this->assertEqualsWithDelta(10.0, $this->calcul(['type' => 'SOUTIEN']), 0.005);
    }

    public function testHeuresNegativesDeduites(): void
    {
        $this->assertEqualsWithDelta(-4.0, $this->calcul(['heures' => -4]), 0.005);
    }

    public function testHeures999ComptentZero(): void
    {
        $this->assertEqualsWithDelta(0.0, $this->calcul(['heures' => 999]), 0.005);
    }
}
