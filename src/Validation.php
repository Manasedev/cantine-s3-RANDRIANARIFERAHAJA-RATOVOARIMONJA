<?php

declare(strict_types=1);

namespace App;

use DateTime;
use PDO;

final class Validation
{
    public static function verifierSaisies(PDO $pdo, string $client, string $menu, string $couverts): ?string
    {
        $longueur = mb_strlen(trim($client));
        if ($longueur < 1 || $longueur > 40) {
            return 'R1 : le nom du client doit compter de 1 à 40 caractères.';
        }

        $couverts = trim($couverts);
        if (!preg_match('/^[0-9]{1,2}$/', $couverts) || (int) $couverts < 1 || (int) $couverts > 50) {
            return 'R1 : le nombre de couverts doit être un entier de 1 à 50.';
        }

        $stmt = $pdo->prepare('SELECT COUNT(*) FROM menus WHERE code = :code');
        $stmt->execute([':code' => $menu]);
        if ((int) $stmt->fetchColumn() === 0) {
            return 'R1 : ce menu n\'existe pas.';
        }

        return null;
    }

    public static function lireDate(string $texte): ?DateTime
    {
        $date = DateTime::createFromFormat('!Y-m-d', $texte);

        return ($date !== false && $date->format('Y-m-d') === $texte) ? $date : null;
    }

    public static function verifierDates(string $debut, string $fin, string $jour): ?string
    {
        $d = self::lireDate($debut);
        $f = self::lireDate($fin);
        if ($d === null || $f === null || self::lireDate($jour) === null) {
            return 'R2 : les dates doivent être au format AAAA-MM-JJ et exister vraiment.';
        }
        if ($f < $d) {
            return 'R2 : la date de fin ne peut pas être avant la date de début.';
        }
        if ((int) $d->diff($f)->format('%a') + 1 > 5) {
            return 'R2 : une réservation dure 5 jours au maximum.';
        }

        return null;
    }
}<?php

declare(strict_types=1);

namespace App;

use DateTime;
use PDO;

final class Validation
{
    public static function verifierSaisies(PDO $pdo, string $client, string $menu, string $couverts): ?string
    {
        $longueur = mb_strlen(trim($client));
        if ($longueur < 1 || $longueur > 40) {
            return 'R1 : le nom du client doit compter de 1 à 40 caractères.';
        }

        $couverts = trim($couverts);
        if (!preg_match('/^[0-9]{1,2}$/', $couverts) || (int) $couverts < 1 || (int) $couverts > 50) {
            return 'R1 : le nombre de couverts doit être un entier de 1 à 50.';
        }

        $stmt = $pdo->prepare('SELECT COUNT(*) FROM menus WHERE code = :code');
        $stmt->execute([':code' => $menu]);
        if ((int) $stmt->fetchColumn() === 0) {
            return 'R1 : ce menu n\'existe pas.';
        }

        return null;
    }

    public static function lireDate(string $texte): ?DateTime
    {
        $date = DateTime::createFromFormat('!Y-m-d', $texte);

        return ($date !== false && $date->format('Y-m-d') === $texte) ? $date : null;
    }

    public static function verifierDates(string $debut, string $fin, string $jour): ?string
    {
        $d = self::lireDate($debut);
        $f = self::lireDate($fin);
        if ($d === null || $f === null || self::lireDate($jour) === null) {
            return 'R2 : les dates doivent être au format AAAA-MM-JJ et exister vraiment.';
        }
        if ($f < $d) {
            return 'R2 : la date de fin ne peut pas être avant la date de début.';
        }
        if ((int) $d->diff($f)->format('%a') + 1 > 5) {
            return 'R2 : une réservation dure 5 jours au maximum.';
        }

        return null;
    }
}