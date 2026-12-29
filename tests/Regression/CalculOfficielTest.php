<?php
declare(strict_types=1);

namespace Serval\Tests\Regression;

use PHPUnit\Framework\TestCase;
use Serval\Calculator\LegacyServiceCalculator;

/**
 * Défaut connu du moteur officiel: une part écrite « 0,5 » est comptée 100 % (S. Benali, 72 h au lieu de 60 h).
 * Preuves: livrable 5, question Q5 et décision D7.
 *
 * @group defauts-connus
 */
final class CalculOfficielTest extends TestCase
{
    public function testPartAvecVirguleCompteCinquantePourCent(): void
    {
        $ligne = ['type' => 'TD', 'heures' => 24, 'groupes' => 1, 'part' => '0,5', 'etd_impose' => null];

        $this->assertEqualsWithDelta(12.0, (float) (new LegacyServiceCalculator())->calculerLigne($ligne), 1e-9);
    }
}
