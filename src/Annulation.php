<?php
declare(strict_types=1);

namespace Bungalows;

use PDO;

/** Niveau 3, partie A : annulation (R13 pénalité, R14 haute saison). Aucune date du jour lue ici. */
final class Annulation
{
    /**
     * Pourcentage de pénalité : 0, 30, 70 ou 100.
     * Seuils hors haute saison : 14, 7, 2 jours. En haute saison, ils sont doublés : 28, 14, 4.
     * $joursAvant peut être négatif (arrivée dépassée).
     */
    public static function pourcentage(int $joursAvant, bool $hauteSaison): int
    {
        $facteur = $hauteSaison ? 2 : 1;
        if ($joursAvant >= 14 * $facteur) {
            return 0;
        }
        if ($joursAvant >= 7 * $facteur) {
            return 30;
        }
        if ($joursAvant >= 2 * $facteur) {
            return 70;
        }
        return 100;
    }

    /**
     * Pénalité = pourcentage du net, arrondie à l'ariary le plus proche (0,5 vers le haut).
     * Remboursement et reste dû ne sont jamais négatifs. Entiers seulement.
     *
     * @return array{pourcentage: int, penalite: int, remboursement: int, resteDu: int}
     */
    public static function calculer(int $net, int $verse, int $joursAvant, bool $hauteSaison): array
    {
        $pourcentage = self::pourcentage($joursAvant, $hauteSaison);
        $penalite = intdiv($net * $pourcentage + 50, 100);
        return [
            'pourcentage' => $pourcentage,
            'penalite' => $penalite,
            'remboursement' => max(0, $verse - $penalite),
            'resteDu' => max(0, $penalite - $verse),
        ];
    }

    /**
     * Annule une réservation (suppression LOGIQUE : la ligne reste). $jour = date d'annulation.
     * Retourne ['ok' => bool, 'erreurs' => list<string>, 'resultat' => ?array].
     */
    public static function annuler(PDO $pdo, int $id, string $jour): array
    {
        if (Dates::lire($jour) === null) {
            return self::refus('La date d\'annulation n\'est pas une vraie date au format AAAA-MM-JJ.');
        }

        $requete = $pdo->prepare('SELECT id, arrivee, depart, statut, net, verse FROM reservation WHERE id = :id');
        $requete->execute([':id' => $id]);
        $reservation = $requete->fetch();

        if ($reservation === false) {
            return self::refus('Réservation inconnue');
        }
        if ($reservation['statut'] === 'ANNULEE') {
            return self::refus('Réservation déjà annulée');
        }
        if ($jour >= $reservation['depart']) {
            return self::refus('Séjour terminé : annulation impossible');
        }

        $joursAvant = Dates::ecartJours($jour, $reservation['arrivee']); // négatif si le séjour est en cours
        $hauteSaison = Saison::estHaute($reservation['arrivee']);        // R14 : seule la nuit d'arrivée compte
        $resultat = self::calculer((int) $reservation['net'], (int) $reservation['verse'], $joursAvant, $hauteSaison);

        // Une seule requête qui revérifie le statut : en cas de double clic, la seconde ne change rien.
        $maj = $pdo->prepare(
            "UPDATE reservation SET statut = 'ANNULEE', penalite = :penalite, remboursement = :remboursement, annulee_le = :jour
              WHERE id = :id AND statut = 'CONFIRMEE'"
        );
        $maj->execute([
            ':penalite' => $resultat['penalite'],
            ':remboursement' => $resultat['remboursement'],
            ':jour' => $jour,
            ':id' => $id,
        ]);
        if ($maj->rowCount() !== 1) {
            return self::refus('Réservation déjà annulée');
        }

        return ['ok' => true, 'erreurs' => [], 'resultat' => $resultat];
    }

    /** Résultat d'un refus. */
    private static function refus(string $texte): array
    {
        return ['ok' => false, 'erreurs' => [$texte], 'resultat' => null];
    }
}
