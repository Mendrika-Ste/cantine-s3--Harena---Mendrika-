<?php

declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

use App\Database;

Flight::set('flight.views.path', __DIR__ . '/../views');

// Page d'accueil : formulaire de réservation et liste des réservations.
Flight::route('GET /', function () {
    $pdo = Database::connexion();

    Flight::render('accueil', [
        'reservations' => $pdo->query('SELECT * FROM reservations ORDER BY date_debut, id')->fetchAll(),
        'menus' => $pdo->query('SELECT code, libelle, prix FROM menus ORDER BY prix')->fetchAll(),
        'message' => null,        // texte affiché en haut de page
        'type' => 'succes',       // 'succes' ou 'erreur'
        'saisie' => [],           // valeurs à remettre dans le formulaire
        'dateJour' => '2026-03-02',
    ]);
});

// Vos routes sont à ajouter ici, avant Flight::start() (voir ENONCE.md).


// Route de réservation
Flight::route('POST /reserver', function () {

    // Récupération des données envoyées par le formulaire
    $data = Flight::request()->data;

    $client = $data->client ?? '';
    $menu = $data->menu ?? '';
    $couverts = $data->couverts ?? '';
    $dateDebut = $data->date_debut ?? '';
    $dateFin = $data->date_fin ?? '';
    $dateJour = $data->date_jour ?? '2026-03-02';

    // Regroupement des données saisies
    $saisie = [
        'client' => $client,
        'menu' => $menu,
        'couverts' => $couverts,
        'date_debut' => $dateDebut,
        'date_fin' => $dateFin
    ];

    // Récupération des données nécessaires à l'affichage
    $pdo = Database::connexion();

    Flight::render('accueil', [
        'reservations' => $pdo->query(
            'SELECT * FROM reservations ORDER BY date_debut, id'
        )->fetchAll(),

        'menus' => $pdo->query(
            'SELECT code, libelle, prix FROM menus ORDER BY prix'
        )->fetchAll(),

        'message' => 'Les informations du formulaire ont bien été reçues.',
        'type' => 'succes',
        'saisie' => $saisie,
        'dateJour' => $dateJour
    ]);
});


Flight::start();
