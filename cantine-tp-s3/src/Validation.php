<?php

declare(strict_types=1);

namespace App;

use DateTime;
use PDO;

/**
 * T2 (étudiant A) : règles R1 (saisies) et R2 (dates).
 * Chaque méthode renvoie null si tout est correct, sinon le message d'erreur
 * (qui commence par le numéro de la règle).
 */
final class Validation
{
    public const COUVERTS_MAX = 50;
    public const DUREE_MAX = 5;

    /** R1 : nom (1 à 40 caractères), couverts (entier 1 à 50), menu existant. */
    public static function r1(PDO $pdo, string $client, string $couverts, string $menu): ?string
    {
        $client = trim($client);
        $longueur = mb_strlen($client, 'UTF-8');
        if ($longueur < 1 || $longueur > 40) {
            return 'R1 : le nom du client doit compter de 1 à 40 caractères.';
        }

        // Entier strict : que des chiffres (refuse « abc », « 12,5 », « -3 », « 1.5 »).
        $couverts = trim($couverts);
        if (!preg_match('/^[0-9]+$/', $couverts)) {
            return 'R1 : le nombre de couverts doit être un entier.';
        }
        $n = (int) $couverts;
        if ($n < 1 || $n > self::COUVERTS_MAX) {
            return 'R1 : le nombre de couverts par jour doit être compris entre 1 et ' . self::COUVERTS_MAX . '.';
        }

        $stmt = $pdo->prepare('SELECT COUNT(*) FROM menus WHERE code = :code');
        $stmt->execute([':code' => $menu]);
        if ((int) $stmt->fetchColumn() === 0) {
            return 'R1 : ce menu n\'existe pas.';
        }

        return null;
    }

    /** Lit une date AAAA-MM-JJ qui existe vraiment ; null sinon. */
    public static function lireDate(string $texte): ?DateTime
    {
        $d = DateTime::createFromFormat('!Y-m-d', $texte);
        if ($d === false || $d->format('Y-m-d') !== $texte) {
            return null; // « 2026-02-30 » devient le 2 mars : le reformatage le détecte
        }

        return $d;
    }

    /** R2 : dates valides, fin pas avant début, durée de 5 jours maximum. */
    public static function r2(string $debut, string $fin): ?string
    {
        $d = self::lireDate($debut);
        $f = self::lireDate($fin);
        if ($d === null || $f === null) {
            return 'R2 : les dates doivent être au format AAAA-MM-JJ et exister.';
        }

        $ecart = (int) $d->diff($f)->format('%r%a');
        if ($ecart < 0) {
            return 'R2 : la date de fin ne peut pas être avant la date de début.';
        }
        if ($ecart + 1 > self::DUREE_MAX) {
            return 'R2 : la durée est de ' . self::DUREE_MAX . ' jours au plus.';
        }

        return null;
    }
}
