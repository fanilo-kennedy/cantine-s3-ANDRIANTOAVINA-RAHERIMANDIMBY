<?php

declare(strict_types=1);

namespace App;

final class ValidationReservation
{
    public static function verifierDelai(
        string $dateDebut,
        string $dateJour
    ): bool {
        $jour = \DateTimeImmutable::createFromFormat('!Y-m-d', $dateJour);
        $debut = \DateTimeImmutable::createFromFormat('!Y-m-d', $dateDebut);

        if (!$jour || !$debut) {
            return false;
        }

        if (
            $jour->format('Y-m-d') !== $dateJour ||
            $debut->format('Y-m-d') !== $dateDebut
        ) {
            return false;
        }

        $dateMinimum = $jour->modify('+2 days');

        return $debut >= $dateMinimum;
    }
    public static function verifierDisponibilite(
        \PDO $pdo,
        string $dateDebut,
        string $dateFin,
        int $couverts
    ): bool {
        $debut = \DateTimeImmutable::createFromFormat('!Y-m-d', $dateDebut);
        $fin = \DateTimeImmutable::createFromFormat('!Y-m-d', $dateFin);

        if (
            !$debut || !$fin ||
            $debut->format('Y-m-d') !== $dateDebut ||
            $fin->format('Y-m-d') !== $dateFin ||
            $fin < $debut ||
            $couverts <= 0
        ) {
            return false;
        }

        $stmt = $pdo->prepare(
            "SELECT COALESCE(SUM(couverts), 0)
             FROM reservations
             WHERE statut = 'confirmee'
             AND date_debut <= :jour
             AND date_fin >= :jour"
        );

        for ($jour = $debut; $jour <= $fin; $jour = $jour->modify('+1 day')) {
            $stmt->execute([
                ':jour' => $jour->format('Y-m-d')
            ]);

            $dejaReserves = (int) $stmt->fetchColumn();

            if ($dejaReserves + $couverts > 120) {
                return false;
            }
        }

        return true;
    }
}