<?php
namespace Serval\Calculator;

/**
 * Le principe du calcul HETD, en un seul endroit : heures × groupes × coefficient × part.
 * Chaque moteur garde, pour l'instant, sa propre lecture d'une ligne (livrable 5) ; ils ne diffèrent plus
 * que par cette lecture. Les coefficients officiels (classeurs, moteur officiel) sont ici, alias compris.
 */
final class RegleHetd
{
    const COEFFICIENTS_OFFICIELS = array(
        'CM'      => 1.5,
        'COURS'   => 1.5,
        'TD'      => 1,
        'TP'      => 2 / 3,
        'LAB'     => 2 / 3,
        'PROJET'  => 0.5,
        'PRJ'     => 0.5,
        'PROJECT' => 0.5,
    );

    /** Coefficient officiel d'un type déjà normalisé; un type inconnu compte comme du TD. */
    public static function coefficientOfficiel($type)
    {
        return isset(self::COEFFICIENTS_OFFICIELS[$type]) ? self::COEFFICIENTS_OFFICIELS[$type] : self::COEFFICIENTS_OFFICIELS['TD'];
    }

    /** HETD d'une ligne, non arrondi. */
    public static function ligne($heures, $groupes, $coefficient, $part)
    {
        return $heures * $groupes * $coefficient * $part;
    }
}
