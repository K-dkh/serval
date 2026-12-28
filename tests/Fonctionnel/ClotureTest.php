<?php
declare(strict_types=1);

namespace Serval\Tests\Fonctionnel;

use PHPUnit\Framework\TestCase;
use Serval\Tests\Support\CopieDeLaBase;

/**
 * La clôture n'existe que dans bin/cloturer_annee.php : le test lance le script sur la copie,
 * puis contrôle la base.
 */
final class ClotureTest extends TestCase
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

    public function testClotureFigeLEtatDeChaqueEnseignant(): void
    {
        [$code, $sortie] = $this->lancer('cloturer_annee.php', ['--annee=2024-2025']);

        $this->assertSame(0, $code);
        $this->assertStringContainsString('16 etat(s) fige(s)', $sortie);
        $this->assertSame(1, $this->compter($this->pdo, "SELECT cloturee FROM annees WHERE code = '2024-2025'"));
        $this->assertSame(16, $this->compter($this->pdo, "SELECT COUNT(*) FROM snapshots WHERE annee = '2024-2025'"));
    }

    public function testSecondeClotureRefusee(): void
    {
        $this->lancer('cloturer_annee.php', ['--annee=2024-2025']);

        [$code, , $erreurs] = $this->lancer('cloturer_annee.php', ['--annee=2024-2025']);

        $this->assertSame(1, $code);
        $this->assertStringContainsString('deja cloturee', $erreurs);
    }
}
