<?php

declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

use App\Database;
use App\ValidationReservation;
use App\Validation;
use App\CalculPrix; 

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
Flight::route('POST /reserver', function () {
    $pdo = Database::connexion();
    $d = Flight::request()->data->getData();

    $client   = (string) ($d['client'] ?? '');
    $menu     = (string) ($d['menu'] ?? '');
    $couverts = (string) ($d['couverts'] ?? '');
    $debut    = (string) ($d['date_debut'] ?? '');
    $fin      = (string) ($d['date_fin'] ?? '');
    $dateJour = (string) ($d['date_jour'] ?? '2026-03-02');

    $erreur = Validation::r1($pdo, $client, $menu, $couverts);

    if ($erreur === null) {
        $erreur = Validation::r2($debut, $fin);
    }

    if ($erreur === null && !ValidationReservation::verifierDelai($debut, $dateJour)) {
        $erreur = 'R3 : le premier jour doit être au moins 2 jours après la date du jour.';
    }

    if (
        $erreur === null
        && !ValidationReservation::verifierDisponibilite($pdo, $debut, $fin, (int) $couverts)
    ) {
        $erreur = 'R4 : la capacité de 120 repas par jour serait dépassée.';
    }

    if ($erreur !== null) {
        $message = $erreur;
        $type = 'erreur';
        $saisie = [
            'client' => $client,
            'menu' => $menu,
            'couverts' => $couverts,
            'date_debut' => $debut,
            'date_fin' => $fin,
        ];
    } else {
        $stmtMenu = $pdo->prepare('SELECT prix FROM menus WHERE code = :menu');
        $stmtMenu->execute([':menu' => $menu]);
        $prixMenu = (int) $stmtMenu->fetchColumn();

        $montant = CalculPrix::calculer(
            (int) $couverts,
            $debut,
            $fin,
            $dateJour,
            $prixMenu
        );

        $stmt = $pdo->prepare(
            "INSERT INTO reservations
             (client, menu, couverts, date_debut, date_fin, montant, statut, date_reservation)
             VALUES (:client, :menu, :couverts, :debut, :fin, :montant, 'confirmee', :jour)"
        );
        $stmt->execute([
            ':client' => trim($client),
            ':menu' => $menu,
            ':couverts' => (int) $couverts,
            ':debut' => $debut,
            ':fin' => $fin,
            ':montant' => $montant,
            ':jour' => $dateJour,
        ]);

        $message = 'Réservation enregistrée. Montant : ' . number_format($montant, 0, ',', ' ') . ' Ar.';
        $type = 'succes';
        $saisie = [];
    }

    Flight::render('accueil', [
        'reservations' => $pdo->query('SELECT * FROM reservations ORDER BY date_debut, id')->fetchAll(),
        'menus' => $pdo->query('SELECT code, libelle, prix FROM menus ORDER BY prix')->fetchAll(),
        'message' => $message,
        'type' => $type,
        'saisie' => $saisie,
        'dateJour' => $dateJour,
    ]);
});

Flight::start();