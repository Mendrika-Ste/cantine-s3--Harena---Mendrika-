<?php

declare(strict_types=1);

namespace App;

use PDO;

/**
 * T6 (étudiant A) : règle R8, annulation avec remboursement.
 */
final class Annulation
{
    /** Pourcentage remboursé selon l'écart ; null = annulation refusée (déjà commencée). */
    public static function pourcentage(int $ecart): ?int
    {
        if ($ecart < 0) {
            return null;
        }
        if ($ecart >= 7) {
            return 100;
        }
        if ($ecart >= 3) {
            return 50;
        }

        return 0;
    }

    /**
     * Annule la réservation $id. Renvoie [type, message].
     * @return array{0:string,1:string}
     */
    public static function annuler(PDO $pdo, string $id, string $dateJour): array
    {
        if (Validation::lireDate($dateJour) === null) {
            return ['erreur', 'R8 : la date du jour doit être au format AAAA-MM-JJ.'];
        }
        if (!preg_match('/^[0-9]+$/', $id)) {
            return ['erreur', 'R8 : réservation inconnue.'];
        }

        $stmt = $pdo->prepare('SELECT * FROM reservations WHERE id = :id');
        $stmt->execute([':id' => (int) $id]);
        $r = $stmt->fetch();

        if ($r === false) {
            return ['erreur', "R8 : la réservation n° $id n'existe pas."];
        }
        if ($r['statut'] === 'annulee') {
            return ['erreur', "R8 : la réservation n° $id est déjà annulée."];
        }

        $pct = self::pourcentage(Dates::ecart($dateJour, $r['date_debut']));
        if ($pct === null) {
            return ['erreur', "R8 : la réservation n° $id a déjà commencé, elle ne peut plus être annulée."];
        }

        $remboursement = intdiv((int) $r['montant'] * $pct, 100);
        $up = $pdo->prepare(
            "UPDATE reservations
             SET statut = 'annulee', date_annulation = :d, remboursement = :rb
             WHERE id = :id"
        );
        $up->execute([':d' => $dateJour, ':rb' => $remboursement, ':id' => (int) $r['id']]);

        return ['succes', "Réservation n° $id annulée. Remboursement : "
            . number_format($remboursement, 0, '', ' ') . " Ar ($pct %)."];
    }
}
