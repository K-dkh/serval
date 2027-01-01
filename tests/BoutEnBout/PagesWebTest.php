<?php
declare(strict_types=1);

namespace Serval\Tests\BoutEnBout;

use PHPUnit\Framework\TestCase;
use Serval\Tests\Support\CopieDeLaBase;

/** Parcours par les pages web : le serveur intégré de PHP sert public/ sur une copie de la base. */
final class PagesWebTest extends TestCase
{
    use CopieDeLaBase;

    private $serveur;
    private $url;

    protected function setUp(): void
    {
        $this->copierLaBase();
        $port = random_int(20000, 40000);
        $this->url = 'http://127.0.0.1:' . $port . '/index.php';
        $this->serveur = proc_open(
            [PHP_BINARY, '-S', '127.0.0.1:' . $port, '-t', self::racine() . '/public'],
            [1 => ['file', '/dev/null', 'w'], 2 => ['file', '/dev/null', 'w']],
            $tubes,
            self::racine(),
            $this->environnement()
        );
        for ($i = 0; $i < 50; $i++) {
            $connexion = @fsockopen('127.0.0.1', $port);
            if ($connexion) {
                fclose($connexion);
                return;
            }
            usleep(100000);
        }
        $this->fail('Le serveur web ne démarre pas');
    }

    protected function tearDown(): void
    {
        proc_terminate($this->serveur);
        proc_close($this->serveur);
        $this->supprimerLaCopie();
    }

    /** Renvoie [première ligne de statut, en-têtes, corps]. */
    private function requete(string $parametres, ?array $formulaire = null): array
    {
        $options = ['follow_location' => 0, 'ignore_errors' => true];
        if ($formulaire !== null) {
            $options += [
                'method'  => 'POST',
                'header'  => 'Content-Type: application/x-www-form-urlencoded',
                'content' => http_build_query($formulaire),
            ];
        }
        $corps = file_get_contents($this->url . '?' . $parametres, false, stream_context_create(['http' => $options]));
        return [$http_response_header[0], implode("\n", $http_response_header), $corps];
    }

    public function testConsultationDesServicesDeLAnnee(): void
    {
        [$statut, , $page] = $this->requete('page=services&annee=2024-2025');

        $this->assertStringContainsString('200', $statut);
        $this->assertStringContainsString('MARTIN Alice', $page);
        $this->assertStringContainsString('195,12', $page);
    }

    public function testSaisieDUneLignePuisAffichageSurLaFiche(): void
    {
        [$statut, $entetes] = $this->requete('page=ajouter', [
            'teacher_id' => 'E001', 'annee' => '2024-2025', 'ue' => 'INFO-E2E-TEST', 'type' => 'td',
            'heures' => '2', 'groupes' => '1', 'part' => '1', 'commentaire' => 'saisie de test',
        ]);
        $this->assertStringContainsString('302', $statut);
        $this->assertStringContainsString('Location: index.php?page=enseignant&id=E001&annee=2024-2025', $entetes);

        [, , $fiche] = $this->requete('page=enseignant&id=E001&annee=2024-2025');

        $this->assertStringContainsString('INFO-E2E-TEST', $fiche);
        $this->assertStringContainsString('saisie de test', $fiche);
    }

    public function testStatistiquesParUe(): void
    {
        [$statut, , $page] = $this->requete('page=ue&annee=2024-2025');

        $this->assertStringContainsString('200', $statut);
        $this->assertStringContainsString('<td>INFO-L1-ALGO</td>', $page);
        $this->assertStringContainsString('395,84', $page);
    }
}
