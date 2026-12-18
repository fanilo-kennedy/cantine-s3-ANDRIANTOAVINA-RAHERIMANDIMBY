<?php

declare(strict_types=1);

namespace App;

use DateTime;
use PDO;
final class Validation 
{
    public static function r1(PDO $pdo, string $client, string $menu, string $couverts): ?string
    {
        // Nom : 1 à 40 caractères après trim
        $longueur = mb_strlen(trim($client));
        if ($longueur < 1 || $longueur > 40) {
            return 'R1 : le nom du client doit compter de 1 à 40 caractères.';
        }

        // Couverts : uniquement des chiffres, puis entre 1 et 50
        if (!preg_match('/^[0-9]+$/', $couverts) || (int) $couverts < 1 || (int) $couverts > 50) {
            return 'R1 : le nombre de couverts doit être un entier de 1 à 50.';
        }

        // Menu : doit exister dans la table menus
        $stmt = $pdo->prepare('SELECT COUNT(*) FROM menus WHERE code = :code');
        $stmt->execute([':code' => $menu]);
        if ((int) $stmt->fetchColumn() === 0) {
            return 'R1 : ce menu n\'existe pas.';
        }

        return null;
    }


    public static function r2(string $debut, string $fin): ?string
    {
        $dDebut = self::lireDate($debut);
        $dFin = self::lireDate($fin);

        if ($dDebut === null || $dFin === null) {
            return 'R2 : les dates doivent être au format AAAA-MM-JJ et exister vraiment.';
        }

        if ($dFin < $dDebut) {
            return 'R2 : la date de fin ne peut pas être avant la date de début.';
        }

        $duree = (int) $dDebut->diff($dFin)->days + 1;   // premier et dernier jour compris
        if ($duree > 5) {
            return 'R2 : la durée est de 5 jours au maximum.';
        }

        return null;
    }

    private static function lireDate(string $texte): ?DateTime
    {
        $d = DateTime::createFromFormat('!Y-m-d', $texte);

        return ($d !== false && $d->format('Y-m-d') === $texte) ? $d : null;
    }
}
?>