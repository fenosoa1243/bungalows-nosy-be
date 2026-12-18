<?php
declare(strict_types=1);

namespace Bungalows;

/** Partie A : prix des nuits (R6). Entiers seulement, arrondi à l'ariary le plus proche (0,5 vers le haut). */
final class Tarif
{
    /** Prix d'une nuit = base × saison% × week-end% / 10 000, arrondi. */
    public static function prixNuit(int $prixBase, string $nuit): int
    {
        $saison = Saison::coefficient($nuit);
        $weekend = self::estWeekend($nuit) ? 120 : 100;
        return intdiv($prixBase * $saison * $weekend + 5000, 10000); // +5000 = la moitié de 10 000
    }

    /** Vrai si la nuit est un vendredi ou un samedi (format « N » : 1 = lundi … 7 = dimanche). */
    private static function estWeekend(string $nuit): bool
    {
        $jourSemaine = (int) Dates::lire($nuit)->format('N');
        return $jourSemaine === 5 || $jourSemaine === 6;
    }

    /** Liste des paires [nuit, prix], dans l'ordre des nuits. */
    public static function detail(int $prixBase, array $nuits): array
    {
        $detail = [];
        foreach ($nuits as $nuit) {
            $detail[] = [$nuit, self::prixNuit($prixBase, $nuit)];
        }
        return $detail;
    }

    /** Somme des prix du détail. */
    public static function sousTotal(array $detail): int
    {
        $total = 0;
        foreach ($detail as [, $prix]) {
            $total += $prix;
        }
        return $total;
    }
}