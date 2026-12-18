<?php
declare(strict_types=1);

namespace Bungalows;

use PDO;

/** Partie A : assemblage du devis. Suppose la demande DÉJÀ valide (niveau 1 + séjour minimal). */
final class Devis
{
    /**
     * Clés de $demande : id_bungalow, email, arrivee, depart, adultes (les autres sont ignorées).
     * Retourne : nuits, detail, sousTotal, remise [type, pourcentage, montant], net, taxe, total, acompte.
     */
    public static function calculer(PDO $pdo, array $demande, string $jour): array
    {
        $nuits = Dates::nuits($demande['arrivee'], $demande['depart']);
        $nbNuits = count($nuits);

        $detail = Tarif::detail(self::prixBase($pdo, $demande['id_bungalow']), $nuits);
        $sousTotal = Tarif::sousTotal($detail);

        $hauteSaison = false;
        foreach ($nuits as $nuit) {
            $hauteSaison = $hauteSaison || Saison::estHaute($nuit);
        }
        $remise = Remises::meilleure(
            $sousTotal,
            Remises::duree($nbNuits),
            Remises::fidelite($pdo, $demande['email'], $jour, $hauteSaison)
        );

        $net = $sousTotal - $remise['montant'];
        $taxe = Taxe::calculer($demande['adultes'], $nbNuits);

        return [
            'nuits' => $nbNuits,
            'detail' => $detail,
            'sousTotal' => $sousTotal,
            'remise' => $remise,
            'net' => $net,
            'taxe' => $taxe,
            'total' => $net + $taxe,
            'acompte' => Acompte::calculer($net, $demande['arrivee'], $jour),
        ];
    }

    /** Prix de base d'une nuit du bungalow (ariary). */
    private static function prixBase(PDO $pdo, int $idBungalow): int
    {
        $requete = $pdo->prepare('SELECT prix_base FROM bungalow WHERE id = :id');
        $requete->execute([':id' => $idBungalow]);
        return (int) $requete->fetchColumn();
    }
}