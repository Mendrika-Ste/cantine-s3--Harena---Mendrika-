<?php

declare(strict_types=1);

namespace App;

use PDO;
use DateTimeImmutable;

class ReglesReservation
{
    public static function verifierDelai(
        string $dateDebut,
        string $dateJour
    ): ?string {

        $dateMinimum = (new DateTimeImmutable($dateJour))
            ->modify('+2 days');

        $debut = new DateTimeImmutable($dateDebut);

        if ($debut < $dateMinimum) {
            return "R3 : Le début de réservation doit être au moins 2 jours après la date du jour.";
        }

        return null;
    }

    public static function verifierDisponibilite(
        PDO $pdo,
        string $dateDebut,
        string $dateFin,
        int $couverts
    ): ?string {

        $requete = $pdo->prepare(
            "SELECT COALESCE(SUM(couverts), 0)
             FROM reservations
             WHERE statut = 'confirmee'
             AND date_debut <= :jour
             AND date_fin >= :jour"
        );

        $jour = new DateTimeImmutable($dateDebut);
        $dernierJour = new DateTimeImmutable($dateFin);

        while ($jour <= $dernierJour) {

            $date = $jour->format('Y-m-d');

            $requete->execute([
                ':jour' => $date
            ]);

            $dejaReserves = (int) $requete->fetchColumn();

            if ($dejaReserves + $couverts > 120) {
                return "R4 : Capacité maximale de 120 couverts dépassée le $date.";
            }

            $jour = $jour->modify('+1 day');
        }

        return null;
    }
}