<?php

declare(strict_types=1);

namespace App;

use PDO;

/**
 * T3 (étudiant B) : règles R3 (délai), R4 (disponibilité) et bonus B1.
 */
final class Disponibilite
{
    public const CAPACITE_JOUR = 120;
    public const DELAI_MIN = 2;

    /** R3 : le premier jour est au moins 2 jours après la date du jour. */
    public static function r3(string $dateJour, string $debut): ?string
    {
        $ecart = Dates::ecart($dateJour, $debut);
        if ($ecart < self::DELAI_MIN) {
            return 'R3 : le premier jour doit être au moins ' . self::DELAI_MIN . ' jours après la date du jour.';
        }

        return null;
    }

    /** Couverts déjà réservés (réservations confirmées) un jour donné. */
    public static function couvertsReserves(PDO $pdo, string $jour): int
    {
        $stmt = $pdo->prepare(
            "SELECT COALESCE(SUM(couverts), 0) FROM reservations
             WHERE statut = 'confirmee' AND date_debut <= :jour AND date_fin >= :jour"
        );
        $stmt->execute([':jour' => $jour]);

        return (int) $stmt->fetchColumn();
    }

    /** R4 : pour chaque jour de la période, déjà réservé + demandé <= 120. */
    public static function r4(PDO $pdo, string $debut, string $fin, int $couverts): ?string
    {
        foreach (Dates::jours($debut, $fin) as $jour) {
            $deja = self::couvertsReserves($pdo, $jour);
            if ($deja + $couverts > self::CAPACITE_JOUR) {
                return "R4 : le $jour, il reste " . max(0, self::CAPACITE_JOUR - $deja)
                    . ' couverts disponibles (capacité ' . self::CAPACITE_JOUR . ' par jour).';
            }
        }

        return null;
    }

    /** B1 (bonus) : un même client n'a pas deux réservations confirmées qui se chevauchent. */
    public static function b1(PDO $pdo, string $client, string $debut, string $fin): ?string
    {
        $stmt = $pdo->prepare(
            "SELECT COUNT(*) FROM reservations
             WHERE statut = 'confirmee'
               AND LOWER(TRIM(client)) = :client
               AND date_debut <= :fin AND date_fin >= :debut"
        );
        $stmt->execute([
            ':client' => mb_strtolower(trim($client), 'UTF-8'),
            ':debut' => $debut,
            ':fin' => $fin,
        ]);
        if ((int) $stmt->fetchColumn() > 0) {
            return 'B1 : ce client a déjà une réservation confirmée qui chevauche cette période.';
        }

        return null;
    }
}
