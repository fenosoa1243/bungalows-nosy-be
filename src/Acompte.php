<?php
declare(strict_types=1);

namespace Bungalows;

/** Partie B : acompte payé en ligne (R12). */
final class Acompte
{
    /**
     * 30 % du net arrondi au millier supérieur, sans dépasser le net.
     * Si l'arrivée est dans moins de 7 jours (par rapport à $jour), le net entier est exigé.
     * Les dates sont déjà validées (Dates::ecartJours ne supporte pas une date invalide).
     */
    public static function calculer(int $net, string $arrivee, string $jour): int
    {
        if (Dates::ecartJours($jour, $arrivee) < 7) {
            return $net;
        }
        $enMilliers = intdiv($net * 30 + 99999, 100000); // plafond de net × 30 / 100 000
        return min($net, $enMilliers * 1000);
    }
}