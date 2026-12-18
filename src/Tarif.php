<?php

declare(strict_types=1);

namespace App;

final class Tarif
{
    public static function calculer(int $prixCouvert, int $couverts, int $nbJours, int $ecart): int
    {
        $repas = $couverts * $nbJours;
        $montant = $repas * $prixCouvert;                  // R5 : prix de base

        if ($ecart >= 2 && $ecart <= 4) {                  // R5 : préparation express
            $montant += intdiv($montant * 10, 100);
        }
        if ($repas >= 100) {                               // R6 : remise grand groupe
            $montant -= intdiv($montant * 10, 100);
        }

        return intdiv($montant + 99, 100) * 100;           // R7 : centaine supérieure
    }
}