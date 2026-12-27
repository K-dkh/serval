<?php
declare(strict_types=1);

namespace Serval\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Serval\Calculator\ServiceCalculator;

/**
 * Tests de caractérisation du moteur web (pages « Services »).
 * Ils décrivent ce que fait le code aujourd'hui, sans le juger.
 */
final class ServiceCalculatorCaracterisationTest extends TestCase
{
    private function ligne(array $champs = []): array
    {
        return array_merge(
            ['type' => 'TD', 'heures' => 10, 'groupes' => 1, 'part' => 1, 'etd_impose' => null],
            $champs
        );
    }

    private function calcul(array $champs): float
    {
        return (new ServiceCalculator())->etdLigne($this->ligne($champs));
    }

    public function testCmCompteUnVirguleCinq(): void
    {
        $this->assertSame(15.0, $this->calcul(['type' => 'CM']));
    }

    public function testTdCompteUn(): void
    {
        $this->assertSame(10.0, $this->calcul(['type' => 'TD']));
    }

    public function testTpCompteZeroVirguleSoixanteSept(): void
    {
        $this->assertSame(6.7, $this->calcul(['type' => 'TP']));
    }

    public function testProjetCompteUnDemi(): void
    {
        $this->assertSame(5.0, $this->calcul(['type' => 'PROJET']));
    }

    /**
     * @dataProvider typesNonReconnus
     */
    public function testAliasEtTypesInconnusComptentZero(string $type): void
    {
        $this->assertSame(0.0, $this->calcul(['type' => $type]));
    }

    public function typesNonReconnus(): array
    {
        return [
            'COURS' => ['COURS'], 'LAB' => ['LAB'], 'PRJ' => ['PRJ'], 'PROJECT' => ['PROJECT'],
            'SOUTIEN' => ['SOUTIEN'], 'vide' => [''], '#TD' => ['#TD'],
        ];
    }

    public function testTypeEnMinusculesEtEspacesReconnu(): void
    {
        $this->assertSame(6.7, $this->calcul(['type' => ' tp ']));
    }

    public function testValeurImposeePrioritaireEtArrondie(): void
    {
        $this->assertSame(7.33, $this->calcul(['type' => 'CM', 'etd_impose' => '7.333']));
    }

    public function testValeurImposeePasseAvantLeDiese(): void
    {
        $this->assertSame(5.0, $this->calcul(['type' => '#RESP', 'etd_impose' => '5']));
    }

    public function testValeurImposeeVideIgnoree(): void
    {
        $this->assertSame(15.0, $this->calcul(['type' => 'CM', 'etd_impose' => '']));
    }

    public function testHeuresNegativesComptentZero(): void
    {
        $this->assertSame(0.0, $this->calcul(['heures' => -4]));
    }

    public function testHeures999Comptees(): void
    {
        $this->assertSame(999.0, $this->calcul(['heures' => 999]));
    }

    public function testGroupesMultiplient(): void
    {
        $this->assertSame(30.0, $this->calcul(['groupes' => 3]));
    }

    /**
     * @dataProvider groupesAbsents
     */
    public function testGroupesNulOuVideCompteUnGroupe($groupes): void
    {
        $this->assertSame(10.0, $this->calcul(['groupes' => $groupes]));
    }

    public function groupesAbsents(): array
    {
        return ['0' => [0], 'NULL' => [null]];
    }

    /**
     * @dataProvider partsAbsentes
     */
    public function testPartAbsenteCompteZero($part): void
    {
        $this->assertSame(0.0, $this->calcul(['part' => $part]));
    }

    public function partsAbsentes(): array
    {
        return ['NULL' => [null], '0' => [0], 'chaine vide' => ['']];
    }

    public function testPartEnPourcentage(): void
    {
        $this->assertSame(5.0, $this->calcul(['part' => 50]));
    }

    public function testPartEnFraction(): void
    {
        $this->assertSame(5.0, $this->calcul(['part' => 0.5]));
    }

    public function testPartAvecVirguleEnTexteCompteZero(): void
    {
        $this->assertSame(0.0, $this->calcul(['heures' => 24, 'part' => '0,5']));
    }

    public function testChaqueLigneArrondieAvantLeTotal(): void
    {
        $calc = new ServiceCalculator();
        $total = $calc->total([$this->ligne(['type' => 'TP', 'heures' => 1]), $this->ligne(['type' => 'TP', 'heures' => 1])]);
        $this->assertSame(1.34, $total);
    }
}
