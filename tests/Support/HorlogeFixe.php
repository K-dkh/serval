<?php
declare(strict_types=1);

namespace Serval\Tests\Support;

use Serval\Horloge;

/** Horloge arrêtée à une date donnée, pour les tests. */
final class HorlogeFixe implements Horloge
{
    private \DateTimeImmutable $instant;

    public function __construct(string $instant)
    {
        $this->instant = new \DateTimeImmutable($instant);
    }

    public function maintenant(): \DateTimeImmutable
    {
        return $this->instant;
    }
}
