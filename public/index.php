<?php

declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

use App\Database;
use App\ValidationReservation;
use App\Validation; 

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
Flight::route('POST /reserver' , function(){
    $pdo = Database::connexion();   // connexion à la base
    $d = Flight::request()->data->getData();    // Phase de lecture du formulaire
    $client   = (string) ($d['client'] ?? '');
    $menu     = (string) ($d['menu'] ?? '');
    $couverts = (string) ($d['couverts'] ?? '');
    $debut    = (string) ($d['date_debut'] ?? '');
    $fin      = (string) ($d['date_fin'] ?? '');
    $dateJour = (string) ($d['date_jour'] ?? '2026-03-02');
    $erreur = null;

    $erreur = Validation::r1($pdo, $client, $menu, $couverts);

    if ($erreur === null) {
        $erreur = Validation::r2($debut, $fin);
    }

    if (!ValidationReservation::verifierDelai($debut, $dateJour)) {
            $erreur = 'R3:La réservation doit commencer au moins 2 jours après la date du jour.';
        }

        if (
        $erreur === null &&
        !ValidationReservation::verifierDisponibilite(
            $pdo,
            $debut,
            $fin,
            (int) $couverts
        )
    ) {
        $erreur = 'R4:La capacité maximale de 120 couverts est dépassée pour au moins un jour.';
    }

    if ($erreur === null) {
        $stmt = $pdo->prepare(
            "INSERT INTO reservations
             (client, menu, couverts, date_debut, date_fin, montant, statut, date_reservation)
             VALUES (:client, :menu, :couverts, :debut, :fin, 0, 'confirmee', :jour)"
        );
        $stmt->execute([
            ':client'   => trim($client),
            ':menu'     => $menu,
            ':couverts' => (int) $couverts,
            ':debut'    => $debut,
            ':fin'      => $fin,
            ':jour'     => $dateJour,
        ]);
        $message = 'Réservation enregistrée. Montant : 0 Ar.';
        $type = 'succes';
        $saisie = [];
    } else {
        $message = $erreur;
        $type = 'erreur';
        $saisie = ['client' => $client, 'menu' => $menu, 'couverts' => $couverts,
                   'date_debut' => $debut, 'date_fin' => $fin];
    }

    Flight::render('accueil', [
        'reservations' => $pdo->query('SELECT * FROM reservations ORDER BY date_debut, id')->fetchAll(),
        'menus'        => $pdo->query('SELECT code, libelle, prix FROM menus ORDER BY prix')->fetchAll(),
        'message'      => $message,
        'type'         => $type,
        'saisie'       => $saisie,
        'dateJour'     => $dateJour,
    ]);



});

Flight::start();
