<?php

declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

use App\Annulation;
use App\Dates;
use App\Database;
use App\Disponibilite;
use App\Tarif;
use App\Validation;

Flight::set('flight.views.path', __DIR__ . '/../views');

/** Réaffiche la page unique avec un message (mêmes variables que GET /). */
function afficherAccueil(?string $message = null, string $type = 'succes', array $saisie = [], string $dateJour = '2026-03-02'): void
{
    $pdo = Database::connexion();

    Flight::render('accueil', [
        'reservations' => $pdo->query('SELECT * FROM reservations ORDER BY date_debut, id')->fetchAll(),
        'menus' => $pdo->query('SELECT code, libelle, prix FROM menus ORDER BY prix')->fetchAll(),
        'message' => $message,
        'type' => $type,
        'saisie' => $saisie,
        'dateJour' => $dateJour,
    ]);
}

// Page d'accueil : formulaire de réservation et liste des réservations.
Flight::route('GET /', function () {
    afficherAccueil();
});

// T1 : réservation (contrôles R1, R2, R3, R4, puis B1 ; prix R5-R7).
Flight::route('POST /reserver', function () {
    $d = Flight::request()->data->getData();
    $saisie = [
        'client' => (string) ($d['client'] ?? ''),
        'menu' => (string) ($d['menu'] ?? ''),
        'couverts' => (string) ($d['couverts'] ?? ''),
        'date_debut' => (string) ($d['date_debut'] ?? ''),
        'date_fin' => (string) ($d['date_fin'] ?? ''),
    ];
    $dateJour = trim((string) ($d['date_jour'] ?? '2026-03-02'));

    $pdo = Database::connexion();

    // La date du jour est un paramètre : on vérifie qu'elle est correcte.
    if (Validation::lireDate($dateJour) === null) {
        afficherAccueil('R2 : la date du jour doit être au format AAAA-MM-JJ.', 'erreur', $saisie, $dateJour);
        return;
    }

    $debut = trim($saisie['date_debut']);
    $fin = trim($saisie['date_fin']);

    // Ordre imposé : R1, R2, R3, R4 (puis B1). Le premier refus s'affiche seul.
    $erreur = Validation::r1($pdo, $saisie['client'], $saisie['couverts'], $saisie['menu'])
        ?? Validation::r2($debut, $fin)
        ?? Disponibilite::r3($dateJour, $debut)
        ?? Disponibilite::r4($pdo, $debut, $fin, (int) trim($saisie['couverts']))
        ?? Disponibilite::b1($pdo, $saisie['client'], $debut, $fin);

    if ($erreur !== null) {
        afficherAccueil($erreur, 'erreur', $saisie, $dateJour);
        return;
    }

    // Tout est correct : calcul du montant (R5, R6, R7) puis enregistrement.
    $couverts = (int) trim($saisie['couverts']);
    $stmt = $pdo->prepare('SELECT prix FROM menus WHERE code = :code');
    $stmt->execute([':code' => $saisie['menu']]);
    $prix = (int) $stmt->fetchColumn();

    $nbJours = Dates::ecart($debut, $fin) + 1;
    $ecart = Dates::ecart($dateJour, $debut);
    $montant = Tarif::calculer($prix, $couverts, $nbJours, $ecart);

    $ins = $pdo->prepare(
        "INSERT INTO reservations
            (client, menu, couverts, date_debut, date_fin, montant, statut, date_reservation, date_annulation, remboursement)
         VALUES (:client, :menu, :couverts, :debut, :fin, :montant, 'confirmee', :jour, NULL, 0)"
    );
    $ins->execute([
        ':client' => trim($saisie['client']),
        ':menu' => $saisie['menu'],
        ':couverts' => $couverts,
        ':debut' => $debut,
        ':fin' => $fin,
        ':montant' => $montant,
        ':jour' => $dateJour,
    ]);

    afficherAccueil(
        'Réservation n° ' . $pdo->lastInsertId() . ' enregistrée. Montant : '
            . number_format($montant, 0, '', ' ') . ' Ar.',
        'succes',
        [],
        $dateJour
    );
});

// T6 : annulation avec remboursement (R8).
Flight::route('POST /annuler/@id', function (string $id) {
    $dateJour = trim((string) (Flight::request()->data->getData()['date_jour'] ?? '2026-03-02'));
    [$type, $message] = Annulation::annuler(Database::connexion(), $id, $dateJour);

    afficherAccueil($message, $type, [], $dateJour);
});

Flight::start();
