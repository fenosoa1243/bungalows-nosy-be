<?php
declare(strict_types=1);

namespace Bungalows;

use PDO;

/** Partie B : remises (R8 longue durée, R9 fidélité, R10 non-cumul). Entiers seulement. */
final class Remises
{
    /** Pourcentage de la remise de longue durée (R8) : 0, 10 (à partir de 7 nuits) ou 15 (à partir de 14). */
    public static function duree(int $nbNuits): int
    {
        if ($nbNuits >= 14) {
            return 15;
        }
        return $nbNuits >= 7 ? 10 : 0;
    }

    /** Montant de la remise en ariary, arrondi à l'ariary le plus proche (0,5 vers le haut). */
    public static function montant(int $sousTotal, int $pct): int
    {
        return intdiv($sousTotal * $pct + 50, 100);
    }

    /** Nombre de séjours terminés du client (R9) : CONFIRMEE avec départ <= date du jour. Courriel sans casse ni espaces. */
    public static function sejoursTermines(PDO $pdo, string $courriel, string $jour): int
    {
        $requete = $pdo->prepare(
            "SELECT COUNT(*) FROM reservation
              WHERE LOWER(TRIM(email)) = LOWER(TRIM(:courriel))
                AND statut = 'CONFIRMEE'
                AND depart <= :jour"
        );
        $requete->execute([':courriel' => $courriel, ':jour' => $jour]);
        return (int) $requete->fetchColumn();
    }

    /** Pourcentage de la remise de fidélité (R9) : 0 en haute saison, sinon 0, 5 (2 séjours) ou 8 (5 séjours). */
    public static function fidelite(PDO $pdo, string $courriel, string $jour, bool $hauteSaison): int
    {
        if ($hauteSaison) {
            return 0; // non applicable : inutile d'interroger la base
        }
        $sejours = self::sejoursTermines($pdo, $courriel, $jour);
        if ($sejours >= 5) {
            return 8;
        }
        return $sejours >= 2 ? 5 : 0;
    }

    /**
     * Non-cumul (R10) : on garde la remise au pourcentage le plus fort ; à égalité, la longue durée.
     * Retourne ['type' => 'aucune'|'longue durée'|'fidélité', 'pourcentage' => int, 'montant' => int].
     */
    public static function meilleure(int $sousTotal, int $pctDuree, int $pctFidelite): array
    {
        if ($pctDuree === 0 && $pctFidelite === 0) {
            return ['type' => 'aucune', 'pourcentage' => 0, 'montant' => 0];
        }
        if ($pctDuree >= $pctFidelite) {
            return ['type' => 'longue durée', 'pourcentage' => $pctDuree, 'montant' => self::montant($sousTotal, $pctDuree)];
        }
        return ['type' => 'fidélité', 'pourcentage' => $pctFidelite, 'montant' => self::montant($sousTotal, $pctFidelite)];
    }
}