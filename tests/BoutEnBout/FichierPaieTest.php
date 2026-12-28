<?php
declare(strict_types=1);

namespace Serval\Tests\BoutEnBout;

use PHPUnit\Framework\TestCase;
use Serval\Tests\Support\CopieDeLaBase;

/** Le fichier remis au partenaire (outil de paie de la DRH), tel que le produit le code aujourd'hui. */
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

    public function testFichierPaieProduitAujourdhui(): void
    {
        [$code, $fichier, $erreurs] = $this->lancer('export_paie.php', ['--annee=2024-2025', '--arrete=2025-06-30']);

        $this->assertSame(0, $code);
        $this->assertSame(
            "matricule,nom,prenom,statut,annee,hetd,date_arrete\n"
            . "1245,BENALI,Sofiane,VAC,2024-2025,72,2025-06-30\n"
            . "001245,FONTAINE,Hervé,VAC,2024-2025,28.5,2025-06-30\n"
            . "E013,LEBŒUF,Maëlle,VAC,2024-2025,18,2025-06-30\n"
            . "000872,N'DIAYE,Awa,VAC,2024-2025,45.67,2025-06-30\n",
            $fichier
        );
        $this->assertStringContainsString('4 ligne(s)', $erreurs);
    }
}
