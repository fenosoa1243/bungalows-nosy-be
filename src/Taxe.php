<?php
declare(strict_types=1);

namespace Bungalows;

/** Partie B : taxe de séjour (R11). Jamais remisée, payable sur place. */
final class Taxe
{
    private const PAR_ADULTE_ET_PAR_NUIT = 2000;
    private const NUITS_TAXEES_MAX = 7;

    /** 2 000 Ar par adulte et par nuit, sur les 7 premières nuits seulement. Enfants exonérés. */
    public static function calculer(int $adultes, int $nbNuits): int
    {
        return self::PAR_ADULTE_ET_PAR_NUIT * $adultes * min($nbNuits, self::NUITS_TAXEES_MAX);
    }
}