<?php

declare(strict_types=1);

namespace App;

use PDO;

final class Annulation
{
    /** Renvoie [true, message de succès] ou [false, message de refus]. */
    public static function annuler(PDO $pdo, string $id, string $jour): array
    {
        if (Validation::lireDate($jour) === null) {
            return [false, 'R8 : la date du jour doit être au format AAAA-MM-JJ.'];
        }

        $stmt = $pdo->prepare('SELECT * FROM reservations WHERE id = :id');
        $stmt->execute([':id' => $id]);
        $r = $stmt->fetch();

        if ($r === false) {
            return [false, "R8 : la réservation n° $id n'existe pas."];
        }
        if ($r['statut'] === 'annulee') {
            return [false, "R8 : la réservation n° $id est déjà annulée."];
        }

        $ecart = Disponibilite::ecartJours($jour, $r['date_debut']);
        if ($ecart < 0) {
            return [false, "R8 : la réservation n° $id a déjà commencé, annulation refusée."];
        }

        $pourcent = $ecart >= 7 ? 100 : ($ecart >= 3 ? 50 : 0);
        $remboursement = intdiv((int) $r['montant'] * $pourcent, 100);

        $stmt = $pdo->prepare(
            "UPDATE reservations SET statut = 'annulee', date_annulation = :jour, remboursement = :remb WHERE id = :id"
        );
        $stmt->execute([':jour' => $jour, ':remb' => $remboursement, ':id' => $r['id']]);

        return [true, "Réservation n° $id annulée : remboursement de "
            . number_format($remboursement, 0, '', ' ') . " Ar ($pourcent %)."];
    }
}