<?php
declare(strict_types=1);

namespace App;

use DateTimeImmutable;

class CalculMontant
{
    public static function calculer(
        int $couverts,
        string $dateDebut,
        string $dateFin,
        string $dateJour,
        int $prixMenu
    ): int {
        // R5 : calcul du montant de base
        $debut = new DateTimeImmutable($dateDebut);
        $fin = new DateTimeImmutable($dateFin);
        $jour = new DateTimeImmutable($dateJour);

        $nombreJours = $debut->diff($fin)->days + 1;
        $montant = $couverts * $nombreJours * $prixMenu;

        // R5 : majoration de 10 % si réservation dans 2 à 4 jours
        $delai = (int) $jour->diff($debut)->days;

        if ($delai >= 2 && $delai <= 4) {
            $montant += intdiv($montant, 10);
        }

        // R6 : réduction de 10 % à partir de 100 repas
        $nombreRepas = $couverts * $nombreJours;

        if ($nombreRepas >= 100) {
            $montant -= intdiv($montant, 10);
        }

        // R7 : arrondi supérieur à la centaine
        $montant = intdiv($montant + 99, 100) * 100;

        return $montant;
    }
}