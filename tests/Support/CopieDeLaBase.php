<?php
declare(strict_types=1);

namespace Serval\Tests\Support;

/**
 * Chaque test travaille sur sa propre copie de data/serval.sqlite (jamais sur l'original),
 * supprimée à la fin du test : les tests se rejouent et ne dépendent pas de l'ordre.
 */
trait CopieDeLaBase
{
    private $cheminCopie;

    protected static function racine(): string
    {
        return dirname(__DIR__, 2);
    }

    /** Copie la base fournie et ouvre une connexion configurée comme Database::get(). */
    protected function copierLaBase(): \PDO
    {
        $this->cheminCopie = tempnam(sys_get_temp_dir(), 'serval_test_');
        copy(self::racine() . '/data/serval.sqlite', $this->cheminCopie);
        $pdo = new \PDO('sqlite:' . $this->cheminCopie);
        $pdo->setAttribute(\PDO::ATTR_DEFAULT_FETCH_MODE, \PDO::FETCH_ASSOC);
        return $pdo;
    }

    protected function supprimerLaCopie(): void
    {
        if ($this->cheminCopie !== null && file_exists($this->cheminCopie)) {
            unlink($this->cheminCopie);
        }
    }

    /** Lance un script de bin/ sur la copie. Renvoie [code de sortie, sortie standard, sortie d'erreur]. */
    protected function lancer(string $script, array $arguments = []): array
    {
        $commande = array_merge([PHP_BINARY, self::racine() . '/bin/' . $script], $arguments);
        $processus = proc_open($commande, [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $tubes, self::racine(), $this->environnement());
        $sortie = stream_get_contents($tubes[1]);
        $erreurs = stream_get_contents($tubes[2]);
        fclose($tubes[1]);
        fclose($tubes[2]);
        return [proc_close($processus), $sortie, $erreurs];
    }

    protected function environnement(): array
    {
        return ['SERVAL_DB' => $this->cheminCopie, 'PATH' => (string) getenv('PATH'), 'TZ' => 'Europe/Paris'];
    }

    protected function compter(\PDO $pdo, string $sql): int
    {
        return (int) $pdo->query($sql)->fetchColumn();
    }
}
