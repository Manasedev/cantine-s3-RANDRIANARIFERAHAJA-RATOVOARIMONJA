<?php

declare(strict_types=1);

namespace App;

use DateTime;
use PDO;

final class Disponibilite
{
    public const COUVERTS_MAX_PAR_JOUR = 120;

    public static function ecartJours(string $de, string $a): int
    {
        return (int) (new DateTime($de))->diff(new DateTime($a))->format('%r%a');
    }

    public static function verifierDelai(string $jour, string $debut): ?string
    {
        if (self::ecartJours($jour, $debut) < 2) {
            return 'R3 : la réservation doit commencer au moins 2 jours après la date du jour.';
        }

        return null;
    }

    public static function verifierDisponibilite(PDO $pdo, string $debut, string $fin, int $couverts): ?string
    {
        $stmt = $pdo->prepare(
            "SELECT COALESCE(SUM(couverts), 0) FROM reservations
             WHERE statut = 'confirmee' AND date_debut <= :jour1 AND date_fin >= :jour2"
        );

        $jour = new DateTime($debut);
        $dernier = new DateTime($fin);
        while ($jour <= $dernier) {
            $texte = $jour->format('Y-m-d');
            $stmt->execute([':jour1' => $texte, ':jour2' => $texte]);
            $deja = (int) $stmt->fetchColumn();
            if ($deja + $couverts > self::COUVERTS_MAX_PAR_JOUR) {
                return "R4 : le $texte, $deja couverts sont déjà réservés ; il reste "
                    . (self::COUVERTS_MAX_PAR_JOUR - $deja) . ' places.';
            }
            $jour->modify('+1 day');
        }

        return null;
    }
}