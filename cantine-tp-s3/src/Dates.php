<?php

declare(strict_types=1);

namespace App;

use DateTime;

/**
 * Petits outils de dates (jamais l'horloge du serveur : la date du jour vient du formulaire).
 */
final class Dates
{
    /** Nombre de jours entre deux dates AAAA-MM-JJ (négatif si la seconde est avant la première). */
    public static function ecart(string $de, string $a): int
    {
        return (int) (new DateTime($de))->diff(new DateTime($a))->format('%r%a');
    }

    /** Liste des jours d'une période, bornes comprises. @return string[] */
    public static function jours(string $debut, string $fin): array
    {
        $liste = [];
        $jour = new DateTime($debut);
        $dernier = new DateTime($fin);
        while ($jour <= $dernier) {
            $liste[] = $jour->format('Y-m-d');
            $jour->modify('+1 day');
        }

        return $liste;
    }
}
