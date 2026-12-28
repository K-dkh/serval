<?php
declare(strict_types=1);

namespace Serval\Tests\BoutEnBout;

use PHPUnit\Framework\TestCase;
use Serval\Tests\Support\CopieDeLaBase;

/** Chaîne en ligne de commande : import d'un ajustement, puis export de l'état officiel. */
final class ChaineCliTest extends TestCase
{
    use CopieDeLaBase;

    private $fichier;

    protected function setUp(): void
    {
        $this->copierLaBase();
        $this->fichier = tempnam(sys_get_temp_dir(), 'serval_ajust_');
        file_put_contents($this->fichier, "annee;matricule;heures_etd;motif;valide_par;date_validation\n"
            . "2024-2025;E001;5,00;Test de bout en bout;Direction UFR;28/12/2026\n");
    }

    protected function tearDown(): void
    {
        unlink($this->fichier);
        $this->supprimerLaCopie();
    }

    public function testImportDUnAjustementPuisExportDeLEtat(): void
    {
        [$code, $sortie] = $this->lancer('import_ajustements.php', [$this->fichier]);
        $this->assertSame(0, $code);
        $this->assertSame("1 ajustement(s) importe(s)\n", $sortie);

        [$code, $etat] = $this->lancer('export_officiel.php', ['--annee=2024-2025']);
        $this->assertSame(0, $code);
        $this->assertStringContainsString("\n2024-2025;E001;BERNARD;Claire;EC;192,00;0,00;193,00;5,00;198,00;6,00;\n", $etat);
    }
}
