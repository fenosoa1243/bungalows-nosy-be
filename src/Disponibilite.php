<?php
declare(strict_types=1);

namespace Bungalows;

use PDO;

/** Partie B : disponibilité d'un bungalow (R2). Une seule requête SQL, paramètres liés. */
final class Disponibilite
{
    public function __construct(private PDO $db)
    {
    }

    /**
     * Compte les lignes en conflit avec le séjour [arrivée, départ[ : réservations CONFIRMEE et fermetures.
     * Chevauchement = au moins une nuit commune : debut < :depart ET fin > :arrivee.
     * $ignorer : id d'une réservation à ne pas compter (0 = aucune, les id commencent à 1).
     *
     * @return array{reservations: int, fermetures: int}
     */
    public function conflits(int $idBungalow, string $arrivee, string $depart, ?int $ignorer = null): array
    {
        $sql = 'SELECT
                (SELECT COUNT(*) FROM reservation
                  WHERE id_bungalow = :bungalow AND statut = \'CONFIRMEE\'
                    AND arrivee < :depart AND depart > :arrivee
                    AND id <> :ignorer) AS reservations,
                (SELECT COUNT(*) FROM fermeture
                  WHERE id_bungalow = :bungalow
                    AND debut < :depart AND fin > :arrivee) AS fermetures';
        $requete = $this->db->prepare($sql);
        $requete->execute([
            ':bungalow' => $idBungalow,
            ':arrivee' => $arrivee,
            ':depart' => $depart,
            ':ignorer' => $ignorer ?? 0,
        ]);
        $ligne = $requete->fetch();
        return ['reservations' => (int) $ligne['reservations'], 'fermetures' => (int) $ligne['fermetures']];
    }

    /**
     * Retourne les refus (textes) : liste vide = bungalow libre.
     * À appeler seulement si la demande est valide (dates vérifiées par le Validateur).
     *
     * @return list<string>
     */
    public function refus(int $idBungalow, string $arrivee, string $depart, ?int $ignorer = null): array
    {
        $c = $this->conflits($idBungalow, $arrivee, $depart, $ignorer);
        $refus = [];
        if ($c['reservations'] > 0) {
            $refus[] = 'Le bungalow est déjà réservé sur au moins une nuit de ce séjour.';
        }
        if ($c['fermetures'] > 0) {
            $refus[] = 'Le bungalow est fermé sur au moins une nuit de ce séjour.';
        }
        return $refus;
    }
}