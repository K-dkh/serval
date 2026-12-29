<?php
declare(strict_types=1);

namespace Serval\Tests\NonRegression;

use PHPUnit\Framework\TestCase;
use Serval\Import\CsvLegacyImporter;
use Serval\Import\ExcelServiceImporter;
use Serval\Tests\Support\CopieDeLaBase;

/**
 * Un réimport des archives redonne-t-il la base ? Sur une copie: on retire les lignes venues d'un import,
 * on rouvre les années (sinon l'import les refuse), on réimporte les fichiers de archives/ dans l'ordre
 * du journal, puis on compare les lignes obtenues à celles de la base fournie.
 */
final class ReimportArchivesTest extends TestCase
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

    /** Les lignes venues d'un import, sous forme de texte comparable, avec leur nombre d'occurrences. */
    private function lignesImportees(): array
    {
        $lignes = [];
        $sql = "SELECT annee, teacher_id, ue, type, heures, groupes, part, etd_impose, commentaire
                FROM services WHERE source LIKE 'excel:%' OR source LIKE 'csv:%'";
        foreach ($this->pdo->query($sql) as $l) {
            foreach (['heures', 'part', 'etd_impose'] as $nombre) {
                $l[$nombre] = $l[$nombre] === null ? null : (float) $l[$nombre];
            }
            $l['groupes'] = $l['groupes'] === null ? null : (int) $l['groupes'];
            $lignes[] = serialize(array_values($l));
        }
        return array_count_values($lignes);
    }

    /** Lignes présentes dans $a plus souvent que dans $b. */
    private static function enTrop(array $a, array $b): array
    {
        $diff = [];
        foreach ($a as $ligne => $n) {
            for ($i = $n - ($b[$ligne] ?? 0); $i > 0; $i--) {
                $diff[] = unserialize($ligne);
            }
        }
        return $diff;
    }

    public function testReimportDesArchivesRedonneLaBaseSaufLaCorrectionManuelle(): void
    {
        $base = $this->lignesImportees();

        $this->pdo->exec("DELETE FROM services WHERE source LIKE 'excel:%' OR source LIKE 'csv:%'");
        $this->pdo->exec('UPDATE annees SET cloturee = 0');
        $archives = self::racine() . '/archives/';
        foreach (['excel/Service_2018-2019.xlsx', 'excel/SERVICE_2019-2020.xlsx', 'excel/Interventions_2023-2024.xlsx',
                  'excel/Services_2024-2025.xlsx', 'csv/vacataires_2024-2025.csv', 'excel/services_2025-2026.xlsx',
                  'csv/complements_2025-2026.csv'] as $fichier) {
            $importeur = strpos($fichier, 'excel/') === 0 ? new ExcelServiceImporter($this->pdo) : new CsvLegacyImporter($this->pdo);
            $importeur->importer($archives . $fichier);
        }
        $reimport = $this->lignesImportees();

        $this->assertSame(array_sum($base), array_sum($reimport));
        // seule différence : la ligne 602 (S. Moreau), corrigée à la main dans la base le 12/05/2025
        $this->assertSame(
            [['2024-2025', 'E005', 'INFO-L3-RES', 'TD', 14.0, 2, 1.0, null, 'corrigé à la main le 12/05/2025 (JPR) : 7 séances de 2 h']],
            self::enTrop($base, $reimport)
        );
        $this->assertSame(
            [['2024-2025', 'E005', 'INFO-L3-RES', 'TD', 16.0, 2, 1.0, null, null]],
            self::enTrop($reimport, $base)
        );
    }
}
