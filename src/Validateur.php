<?php
declare(strict_types=1);

namespace Bungalows;

use PDO;

/** Partie A : contrôle de la demande (R1 dates, R3 capacité, R4 durée et adulte, bungalow connu). */
final class Validateur
{
    private const NUITS_MAX = 30;

    public function __construct(private PDO $db)
    {
    }

    /**
     * Retourne la liste des refus (textes). Liste vide = demande valide.
     * Si une règle de dates échoue, ce sont les SEULS refus retournés.
     *
     * @return list<string>
     */
    public function controler(array $saisie, string $aujourdhui): array
    {
        $refusDates = $this->controlerDates($saisie['arrivee'], $saisie['depart'], $aujourdhui);
        if ($refusDates !== []) {
            return $refusDates;
        }

        $refus = [];
        $nuits = Dates::ecartJours($saisie['arrivee'], $saisie['depart']); // dates déjà validées
        if ($nuits > self::NUITS_MAX) {
            $refus[] = "Le séjour ne peut pas dépasser 30 nuits ($nuits nuits demandées).";
        }

        $adultes = $saisie['adultes'];
        $enfants = $saisie['enfants'];
        if ($adultes < 1) {
            $refus[] = 'Il faut au moins un adulte.';
        }
        if ($enfants < 0) {
            $refus[] = 'Le nombre d\'enfants ne peut pas être négatif.';
        }

        $bungalow = $this->trouverBungalow($saisie['id_bungalow']);
        if ($bungalow === null) {
            $refus[] = 'Ce bungalow n\'existe pas.';
        } elseif ($enfants >= 0) {
            $places = $adultes + intdiv($enfants + 1, 2); // 2 enfants = 1 place, arrondi supérieur
            if ($places > $bungalow['capacite']) {
                $refus[] = "Capacité dépassée : $places places nécessaires, "
                    . "{$bungalow['nom']} n'en a que {$bungalow['capacite']}.";
            }
        }
        return $refus;
    }

    /**
     * R1 : vraies dates, arrivée pas dans le passé, départ strictement après l'arrivée.
     * La date du jour est reçue en paramètre (jamais lue ici).
     *
     * @return list<string>
     */
    private function controlerDates(string $arrivee, string $depart, string $aujourdhui): array
    {
        $refus = [];
        if (Dates::lire($aujourdhui) === null) {
            $refus[] = 'La date du jour (simulation) n\'est pas une vraie date au format AAAA-MM-JJ.';
        }
        if (Dates::lire($arrivee) === null) {
            $refus[] = 'La date d\'arrivée n\'est pas une vraie date au format AAAA-MM-JJ.';
        }
        if (Dates::lire($depart) === null) {
            $refus[] = 'La date de départ n\'est pas une vraie date au format AAAA-MM-JJ.';
        }
        if ($refus !== []) {
            return $refus; // on ne compare pas des dates qui n'existent pas
        }

        // Format AAAA-MM-JJ : la comparaison de textes suit l'ordre des dates.
        if ($arrivee < $aujourdhui) {
            $refus[] = 'L\'arrivée ne peut pas être dans le passé.';
        }
        if ($depart <= $arrivee) {
            $refus[] = 'Le départ doit être strictement après l\'arrivée.';
        }
        return $refus;
    }

    /** Retourne la ligne du bungalow (id, nom, capacite), ou null s'il n'existe pas. */
    private function trouverBungalow(int $id): ?array
    {
        $requete = $this->db->prepare('SELECT id, nom, capacite FROM bungalow WHERE id = :id');
        $requete->execute([':id' => $id]);
        return $requete->fetch() ?: null;
    }
}