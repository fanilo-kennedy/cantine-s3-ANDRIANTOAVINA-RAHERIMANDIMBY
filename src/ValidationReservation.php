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
}