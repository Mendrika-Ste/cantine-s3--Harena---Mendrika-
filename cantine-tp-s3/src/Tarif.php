<?php

declare(strict_types=1);

namespace App;

/**
 * T5 (étudiant B) : calcul du montant, R5 + R6 + R7.
 * Ordre : base -> majoration -> remise -> arrondi. Entiers uniquement (Ariary).
 */
final class Tarif
{
    public static function calculer(int $prixCouvert, int $couverts, int $nbJours, int $ecart): int
    {
        $repas = $couverts * $nbJours;

        // R5 : base, puis +10 % si préparation express (écart de 2 à 4 jours)
        $montant = $repas * $prixCouvert;
        if ($ecart >= 2 && $ecart <= 4) {
            $montant += intdiv($montant * 10, 100);
        }

        // R6 : -10 % pour les gros groupes (100 repas ou plus), sur le montant majoré
        if ($repas >= 100) {
            $montant -= intdiv($montant * 10, 100);
        }

        // R7 : arrondi à la centaine d'Ariary supérieure
        return self::arrondiCentaineSup($montant);
    }

    public static function arrondiCentaineSup(int $montant): int
    {
        return intdiv($montant + 99, 100) * 100;
    }
}
