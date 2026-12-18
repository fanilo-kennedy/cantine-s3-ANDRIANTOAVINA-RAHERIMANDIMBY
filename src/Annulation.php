<?php

declare(strict_types=1);

namespace App;

use DateTime;
use PDO;

final class Annulation
{
    /**
     * Applique R8. Renvoie [type, message] : type = 'succes' ou 'erreur'.
     */
    public static function appliquer(PDO $pdo, string $id, string $dateJour): array
    {
        // Numéro : uniquement des chiffres, et la ligne doit exister
        $reservation = false;
        if (preg_match('/^[0-9]+$/', $id)) {
            $stmt = $pdo->prepare('SELECT * FROM reservations WHERE id = :id');
            $stmt->execute([':id' => (int) $id]);
            $reservation = $stmt->fetch();
        }
        if ($reservation === false) {
            return ['erreur', 'R8 : cette réservation n\'existe pas.'];
        }

        if ($reservation['statut'] === 'annulee') {
            return ['erreur', 'R8 : cette réservation est déjà annulée.'];
        }

        // La date du jour doit être une vraie date AAAA-MM-JJ
        $jour = DateTime::createFromFormat('!Y-m-d', $dateJour);
        if ($jour === false || $jour->format('Y-m-d') !== $dateJour) {
            return ['erreur', 'R8 : la date du jour est invalide (format AAAA-MM-JJ).'];
        }

        // Écart signé : négatif si la réservation a déjà commencé
        $debut = new DateTime($reservation['date_debut']);
        $ecart = (int) $jour->diff($debut)->format('%r%a');

        if ($ecart < 0) {
            return ['erreur', 'R8 : la réservation a déjà commencé, annulation impossible.'];
        }

        if ($ecart >= 7) {
            $pourcentage = 100;
        } elseif ($ecart >= 3) {
            $pourcentage = 50;
        } else {
            $pourcentage = 0;
        }

        $remboursement = intdiv((int) $reservation['montant'] * $pourcentage, 100);

        $stmt = $pdo->prepare(
            "UPDATE reservations
             SET statut = 'annulee', date_annulation = :jour, remboursement = :remb
             WHERE id = :id"
        );
        $stmt->execute([
            ':jour' => $dateJour,
            ':remb' => $remboursement,
            ':id'   => (int) $id,
        ]);

        return ['succes', "Réservation n° $id annulée. Remboursement : $remboursement Ar ($pourcentage %)."];
    }
}