<?php
namespace Serval;

/** L'heure du système, dans le fuseau horaire configuré pour PHP (comportement d'origine). */
class HorlogeSysteme implements Horloge
{
    public function maintenant(): \DateTimeImmutable
    {
        return new \DateTimeImmutable('now');
    }
}
