<?php
namespace App;

class CalculPrix
{
    public static function calculer(
        int $couverts,
        string $dateDebut,
        string $dateFin,
        string $dateJour,
        int $prixMenu
    ): int {
        $debut = new \DateTimeImmutable($dateDebut);
        $fin = new \DateTimeImmutable($dateFin);
        $jour = new \DateTimeImmutable($dateJour);

        // Nombre de jours, dates de début et de fin incluses
        $nbJours = $debut->diff($fin)->days + 1;

        // R5 : calcul du montant de base
        $nbRepas = $couverts * $nbJours;
        $montant = $nbRepas * $prixMenu;

        // Majoration de 10 % si le délai est de 2 à 4 jours
        $delai = (int) $jour->diff($debut)->days;

        if ($delai >= 2 && $delai <= 4) {
            $montant += intdiv($montant * 10, 100);
        }

        // R6 : réduction de 10 % à partir de 100 repas
        if ($nbRepas >= 100) {
            $montant -= intdiv($montant * 10, 100);
        }

        // R7 : arrondi supérieur à la centaine
        return intdiv($montant + 99, 100) * 100;
    }
}
