<?php
declare(strict_types=1);

namespace Serval\Tests\Regression;

use PHPUnit\Framework\TestCase;
use Serval\Tests\Support\CopieDeLaBase;

/**
 * Le fichier de paie doit respecter la convention DRH (docs/partenaires/format_export_paie.md), comme le fichier
 * accepté du 30/06/2025 (reference/). Défaut connu depuis le commit 0113d2f du 14/10/2025 (ticket n° 7).
 * On compare le format(pas les heures): celles de S. Benali et M. Lebœuf changeront avec leurs corrections.
 *
 * @group defauts-connus
 */
final class FichierPaieTest extends TestCase
{
    use CopieDeLaBase;

    protected function setUp(): void
    {
        $this->copierLaBase();
    }

    protected function tearDown(): void
    {
        $this->supprimerLaCopie();
    }

    public function testFichierPaieConformeALaConventionDrh(): void
    {
        [, $fichier] = $this->lancer('export_paie.php', ['--annee=2024-2025', '--arrete=2025-06-30']);
        $lignes = explode("\r\n", $fichier);

        $this->assertSame('MATRICULE;NOM;PRENOM;STATUT;ANNEE;HETD;DATE_ARRETE', $lignes[0]);
        $this->assertSame('', array_pop($lignes), 'chaque ligne finit par CR LF');
        foreach (array_slice($lignes, 1) as $ligne) {
            $this->assertMatchesRegularExpression('/^[^;"]+;[^;"]+;[^;"]+;VAC;\d{4}-\d{4};-?\d+,\d{2};\d{2}\/\d{2}\/\d{4}$/', $ligne);
        }
        $this->assertContains('001245;FONTAINE;Hervé;VAC;2024-2025;28,50;30/06/2025', $lignes);
    }
}
