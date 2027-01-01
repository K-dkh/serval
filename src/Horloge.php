<?php
namespace Serval;

/**
 * Source de l'heure courante. Permet de tester ce qui dépend de la date du jour.
 */
interface Horloge
{
    public function maintenant(): \DateTimeImmutable;
}
