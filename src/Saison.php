<?php
declare(strict_types=1);

namespace Bungalows;

/** Partie A : saisons (R5) et séjour minimal (R7). Aucune date du jour ici : tout vient de la nuit. */
final class Saison
{
    /** Coefficient de saison d'une nuit (R5) : 100 (basse), 120 (moyenne) ou 150 (haute). Bornes incluses. */
    public static function coefficient(string $nuit): int
    {
        $md = substr($nuit, 5); // « MM-JJ » : se compare comme du texte
        if (($md >= '07-15' && $md <= '09-15') || $md >= '12-15' || $md <= '01-05') {
            return 150; // haute : 15/07 au 15/09, et 15/12 au 05/01 (à cheval sur le 1er janvier)
        }
        if (($md >= '05-01' && $md <= '07-14') || ($md >= '09-16' && $md <= '11-30')) {
            return 120; // moyenne
        }
        return 100; // basse : 06/01 au 30/04 et 01/12 au 14/12
    }

    /** Vrai si la nuit est de haute saison. */
    public static function estHaute(string $nuit): bool
    {
        return self::coefficient($nuit) === 150;
    }

    /** Séjour minimal (R7) : 5 si une nuit tombe du 24/12 au 01/01, sinon 3 si une nuit est de haute saison, sinon 1. */
    public static function sejourMinimal(array $nuits): int
    {
        $minimum = 1;
        foreach ($nuits as $nuit) {
            $md = substr($nuit, 5);
            if ($md >= '12-24' || $md <= '01-01') {
                return 5; // la plus forte exigence : inutile de continuer
            }
            if (self::estHaute($nuit)) {
                $minimum = 3;
            }
        }
        return $minimum;
    }

    /** Texte du refus si le séjour est trop court, sinon null. */
    public static function erreurSejourMinimal(array $nuits): ?string
    {
        $minimum = self::sejourMinimal($nuits);
        if (count($nuits) < $minimum) {
            return "Séjour trop court : $minimum nuits minimum sur cette période.";
        }
        return null;
    }
}