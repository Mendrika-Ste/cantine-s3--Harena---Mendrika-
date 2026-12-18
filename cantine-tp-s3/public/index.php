<?php

declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

use App\Database;
use App\Validation;
use App\ReglesReservation;
use App\CalculMontant;

Flight::set('flight.views.path', __DIR__ . '/../views');

/**
 * Affiche la page d'accueil avec les réservations et un message.
 */
function afficherAccueil(
    ?string $message = null,
    string $type = 'succes',
    array $saisie = [],
    string $dateJour = '2026-03-02'
): void {
    $pdo = Database::connexion();

    Flight::render('accueil', [
        'reservations' => $pdo->query(
            'SELECT * FROM reservations ORDER BY date_debut, id'
        )->fetchAll(),

        'menus' => $pdo->query(
            'SELECT code, libelle, prix FROM menus ORDER BY prix'
        )->fetchAll(),

        'message' => $message,
        'type' => $type,
        'saisie' => $saisie,
        'dateJour' => $dateJour,
    ]);
}

/**
 * GET / : affichage de la page.
 */
Flight::route('GET /', function () {
    afficherAccueil();
});

/**
 * POST /reserver : règles R1 à R7.
 */
Flight::route('POST /reserver', function () {

    $d = Flight::request()->data->getData();

    $saisie = [
        'client' => (string) ($d['client'] ?? ''),
        'menu' => (string) ($d['menu'] ?? ''),
        'couverts' => (string) ($d['couverts'] ?? ''),
        'date_debut' => trim((string) ($d['date_debut'] ?? '')),
        'date_fin' => trim((string) ($d['date_fin'] ?? '')),
    ];

    $dateJour = trim((string) ($d['date_jour'] ?? '2026-03-02'));

    $pdo = Database::connexion();

    // R1 : vérification des saisies (travail de A).
    $erreur = Validation::r1(
        $pdo,
        $saisie['client'],
        $saisie['couverts'],
        $saisie['menu']
    );

    // R2 : vérification des dates (travail de A).
    if ($erreur === null) {
        $erreur = Validation::r2(
            $saisie['date_debut'],
            $saisie['date_fin']
        );
    }

    // Vérification de la date du jour utilisée pour les tests.
    if ($erreur === null && Validation::lireDate($dateJour) === null) {
        $erreur = 'R2 : la date du jour doit être au format AAAA-MM-JJ et exister.';
    }

    // R3 : délai minimum de préparation (travail de B).
    if ($erreur === null) {
        $erreur = ReglesReservation::verifierDelai(
            $saisie['date_debut'],
            $dateJour
        );
    }

    // R4 : disponibilité de 120 couverts maximum (travail de B).
    if ($erreur === null) {
        $erreur = ReglesReservation::verifierDisponibilite(
            $pdo,
            $saisie['date_debut'],
            $saisie['date_fin'],
            (int) trim($saisie['couverts'])
        );
    }

    // En cas d'erreur, aucune réservation n'est enregistrée.
    if ($erreur !== null) {
        afficherAccueil($erreur, 'erreur', $saisie, $dateJour);
        return;
    }

    // R5, R6 et R7 : calcul du montant (travail de B).
    $couverts = (int) trim($saisie['couverts']);

    $stmt = $pdo->prepare(
        'SELECT prix FROM menus WHERE code = :code'
    );

    $stmt->execute([
        ':code' => $saisie['menu']
    ]);

    $prixMenu = (int) $stmt->fetchColumn();

    $montant = CalculMontant::calculer(
        $couverts,
        $saisie['date_debut'],
        $saisie['date_fin'],
        $dateJour,
        $prixMenu
    );

    // Enregistrement de la réservation confirmée.
    $ins = $pdo->prepare(
        "INSERT INTO reservations
        (
            client,
            menu,
            couverts,
            date_debut,
            date_fin,
            montant,
            statut,
            date_reservation,
            date_annulation,
            remboursement
        )
        VALUES
        (
            :client,
            :menu,
            :couverts,
            :debut,
            :fin,
            :montant,
            'confirmee',
            :jour,
            NULL,
            0
        )"
    );

    $ins->execute([
        ':client' => trim($saisie['client']),
        ':menu' => $saisie['menu'],
        ':couverts' => $couverts,
        ':debut' => $saisie['date_debut'],
        ':fin' => $saisie['date_fin'],
        ':montant' => $montant,
        ':jour' => $dateJour,
    ]);

    afficherAccueil(
        'Réservation n° ' . $pdo->lastInsertId()
        . ' enregistrée. Montant : '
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


Flight::start();