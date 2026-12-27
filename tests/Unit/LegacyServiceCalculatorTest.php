<?php
declare(strict_types=1);

namespace Serval\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Serval\Calculator\LegacyServiceCalculator;

/**
 * Tests de caractérisation du moteur officiel (état, paie, clôture).
 * Ils décrivent ce que fait le code aujourd'hui, sous PHP 7.4, sans le juger.
 */
final class LegacyServiceCalculatorTest extends TestCase
{
    private const DELTA = 1e-9;

    private function ligne(array $champs = []): array
    {
        return array_merge(
            ['type' => 'TD', 'heures' => 10, 'groupes' => 1, 'part' => 1, 'etd_impose' => null],
            $champs
        );
    }

    private function calcul(array $champs): float
    {
        return (float) (new LegacyServiceCalculator())->calculerLigne($this->ligne($champs));
    }

    public function testCmCompteUnVirguleCinq(): void
    {
        $this->assertEqualsWithDelta(15.0, $this->calcul(['type' => 'CM']), self::DELTA);
    }

    public function testTdCompteUn(): void
    {
        $this->assertEqualsWithDelta(10.0, $this->calcul(['type' => 'TD']), self::DELTA);
    }

    public function testTpCompteDeuxTiersSansArrondi(): void
    {
        $this->assertEqualsWithDelta(20 / 3, $this->calcul(['type' => 'TP']), self::DELTA);
    }

    public function testProjetCompteUnDemi(): void
    {
        $this->assertEqualsWithDelta(5.0, $this->calcul(['type' => 'PROJET']), self::DELTA);
    }

    /**
     * @dataProvider alias
     */
    public function testAliasComptesCommeLeTypeOfficiel(string $alias, float $attendu): void
    {
        $this->assertEqualsWithDelta($attendu, $this->calcul(['type' => $alias]), self::DELTA);
    }

    public function alias(): array
    {
        return [
            'COURS = CM'     => ['COURS', 15.0],
            'LAB = TP'       => ['LAB', 20 / 3],
            'PRJ = PROJET'   => ['PRJ', 5.0],
            'PROJECT = PROJET' => ['PROJECT', 5.0],
        ];
    }

    public function testTypeInconnuCompteCommeDuTd(): void
    {
        $this->assertEqualsWithDelta(10.0, $this->calcul(['type' => 'SOUTIEN']), self::DELTA);
    }

    public function testTypeVideCompteCommeDuTd(): void
    {
        $this->assertEqualsWithDelta(10.0, $this->calcul(['type' => '']), self::DELTA);
    }

    public function testTypeEnMinusculesEtEspacesReconnu(): void
    {
        $this->assertEqualsWithDelta(20 / 3, $this->calcul(['type' => ' tp ']), self::DELTA);
    }

    public function testTypeCommencantParDieseCompteZero(): void
    {
        $this->assertEqualsWithDelta(0.0, $this->calcul(['type' => '#TD']), self::DELTA);
    }

    public function testDiesePasseAvantLaValeurImposee(): void
    {
        $this->assertEqualsWithDelta(0.0, $this->calcul(['type' => '#RESP', 'etd_impose' => '5']), self::DELTA);
    }

    public function testValeurImposeePrioritaire(): void
    {
        $this->assertEqualsWithDelta(7.5, $this->calcul(['type' => 'CM', 'etd_impose' => '7.5']), self::DELTA);
    }

    public function testValeurImposeeVideIgnoree(): void
    {
        $this->assertEqualsWithDelta(15.0, $this->calcul(['type' => 'CM', 'etd_impose' => '']), self::DELTA);
    }

    public function testHeures999CompteZeroEtSignaleLaLigne(): void
    {
        $calc = new LegacyServiceCalculator();
        $this->assertEqualsWithDelta(0.0, (float) $calc->calculerLigne($this->ligne(['heures' => 999])), self::DELTA);
        $this->assertSame(1, $calc->aRecalculer);
    }

    public function testHeuresNegativesDeduites(): void
    {
        $this->assertEqualsWithDelta(-4.0, $this->calcul(['heures' => -4]), self::DELTA);
    }

    public function testGroupesMultiplient(): void
    {
        $this->assertEqualsWithDelta(30.0, $this->calcul(['groupes' => 3]), self::DELTA);
    }

    /**
     * @dataProvider groupesAbsents
     */
    public function testGroupesNulOuVideCompteUnGroupe($groupes): void
    {
        $this->assertEqualsWithDelta(10.0, $this->calcul(['groupes' => $groupes]), self::DELTA);
    }

    public function groupesAbsents(): array
    {
        return ['0' => [0], 'NULL' => [null]];
    }

    /**
     * @dataProvider partsAbsentes
     */
    public function testPartAbsenteCompteCentPourCent($part): void
    {
        $this->assertEqualsWithDelta(10.0, $this->calcul(['part' => $part]), self::DELTA);
    }

    public function partsAbsentes(): array
    {
        return ['NULL' => [null], '0' => [0], 'chaine vide' => ['']];
    }

    public function testPartEnPourcentage(): void
    {
        $this->assertEqualsWithDelta(5.0, $this->calcul(['part' => 50]), self::DELTA);
    }

    public function testPartEnFraction(): void
    {
        $this->assertEqualsWithDelta(5.0, $this->calcul(['part' => 0.5]), self::DELTA);
    }

    public function testPartFractionAvecPointEnTexte(): void
    {
        $this->assertEqualsWithDelta(5.0, $this->calcul(['part' => '0.5']), self::DELTA);
    }

    /**
     * Sous PHP 7.4, '0,5' == 0 est vrai : la part est remplacée par 100 %.
     */
    public function testPartAvecVirguleEnTexteCompteCentPourCent(): void
    {
        $this->assertEqualsWithDelta(24.0, $this->calcul(['heures' => 24, 'part' => '0,5']), self::DELTA);
    }

    public function testTotalSommeLesLignesSansArrondi(): void
    {
        $calc = new LegacyServiceCalculator();
        $total = $calc->total([$this->ligne(['type' => 'TP', 'heures' => 1]), $this->ligne(['type' => 'TP', 'heures' => 1])]);
        $this->assertEqualsWithDelta(4 / 3, $total, self::DELTA);
    }
}
