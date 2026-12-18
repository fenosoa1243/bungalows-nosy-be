<?php
declare(strict_types=1);

namespace Bungalows;

use PDO;
use PDOException;

/** Niveau 3, partie B : réservation sûre (R15). Utilisée par la route POST /reserver ET par les tests. */
final class Reservation
{
    private const MESSAGE_OCCUPE = 'Le système est occupé, réessayez.';
    private const MESSAGE_PANNE = 'Erreur technique : la réservation n\'a pas été enregistrée.';

    /**
     * Enregistre une réservation. Retourne ['ok' => bool, 'erreurs' => list<string>, 'id' => ?int, 'devis' => ?array].
     * Clés lues dans $demande : id_bungalow, nom_client, email, arrivee, depart, adultes, enfants.
     * Tout le reste (net, acompte...) est ignoré : les montants viennent du calcul serveur.
     */
    public static function enregistrer(PDO $pdo, array $demande, string $jour): array
    {
        $demande = self::nettoyer($demande);

        // 1. Contrôles sans verrou : une demande invalide n'ouvre même pas de transaction.
        $erreurs = self::controler($pdo, $demande, $jour);
        if ($erreurs !== []) {
            return self::refus($erreurs);
        }

        $debutee = false; // vrai seulement si CETTE méthode a ouvert la transaction
        try {
            $pdo->exec('BEGIN IMMEDIATE'); // 2. verrou d'écriture dès le début
            $debutee = true;

            // 3. Disponibilité DANS la transaction : personne ne peut insérer entre le contrôle et l'INSERT.
            $erreurs = (new Disponibilite($pdo))->refus($demande['id_bungalow'], $demande['arrivee'], $demande['depart']);
            if ($erreurs !== []) {
                return self::refus($erreurs); // le finally fait le ROLLBACK
            }

            // 4. Montants calculés côté serveur.
            $devis = Devis::calculer($pdo, $demande, $jour);

            // 5. Insertion : l'acompte est considéré comme versé.
            $requete = $pdo->prepare(
                "INSERT INTO reservation (id_bungalow, nom_client, email, arrivee, depart, adultes, enfants, statut, net, taxe, verse, cree_le)
                 VALUES (:bungalow, :nom, :email, :arrivee, :depart, :adultes, :enfants, 'CONFIRMEE', :net, :taxe, :verse, :cree)"
            );
            $requete->execute([
                ':bungalow' => $demande['id_bungalow'],
                ':nom' => $demande['nom_client'],
                ':email' => $demande['email'],
                ':arrivee' => $demande['arrivee'],
                ':depart' => $demande['depart'],
                ':adultes' => $demande['adultes'],
                ':enfants' => $demande['enfants'],
                ':net' => $devis['net'],
                ':taxe' => $devis['taxe'],
                ':verse' => $devis['acompte'],
                ':cree' => $jour,
            ]);
            $id = (int) $pdo->lastInsertId();

            $pdo->exec('COMMIT'); // 6. fin de la transaction
            $debutee = false;
            return ['ok' => true, 'erreurs' => [], 'id' => $id, 'devis' => $devis];
        } catch (PDOException $e) {
            return self::refus([self::estOccupe($e) ? self::MESSAGE_OCCUPE : self::MESSAGE_PANNE]);
        } finally {
            if ($debutee) {
                // Refus, exception ou COMMIT échoué : la transaction est toujours fermée.
                // On suit l'état nous-mêmes : PDO::inTransaction() ne voit pas un « BEGIN » écrit avec exec() en SQLite.
                try {
                    $pdo->exec('ROLLBACK');
                } catch (PDOException) {
                    // rien à défaire : la transaction a déjà été fermée par SQLite
                }
            }
        }
    }

    /** Ne garde que les champs utiles, avec le bon type : un champ ajouté à la main dans le formulaire est ignoré. */
    private static function nettoyer(array $demande): array
    {
        return [
            'id_bungalow' => (int) ($demande['id_bungalow'] ?? 0),
            'nom_client' => trim((string) ($demande['nom_client'] ?? '')),
            'email' => trim((string) ($demande['email'] ?? '')),
            'arrivee' => (string) ($demande['arrivee'] ?? ''),
            'depart' => (string) ($demande['depart'] ?? ''),
            'adultes' => (int) ($demande['adultes'] ?? 0),
            'enfants' => (int) ($demande['enfants'] ?? 0),
        ];
    }

    /** Niveau 1 (Validateur) puis séjour minimal (R7), plus nom et courriel obligatoires (colonnes NOT NULL). */
    private static function controler(PDO $pdo, array $demande, string $jour): array
    {
        $erreurs = (new Validateur($pdo))->controler($demande, $jour);
        if ($erreurs !== []) {
            return $erreurs; // dates invalides : ces refus s'affichent seuls
        }
        $minimum = Saison::erreurSejourMinimal(Dates::nuits($demande['arrivee'], $demande['depart']));
        if ($minimum !== null) {
            $erreurs[] = $minimum;
        }
        if ($demande['nom_client'] === '') {
            $erreurs[] = 'Le nom du client est obligatoire.';
        }
        if ($demande['email'] === '') {
            $erreurs[] = 'Le courriel est obligatoire.';
        }
        return $erreurs;
    }

    /** Vrai si SQLite répond « database is locked » (SQLITE_BUSY = 5, SQLITE_LOCKED = 6). */
    private static function estOccupe(PDOException $e): bool
    {
        $codeSqlite = (int) ($e->errorInfo[1] ?? 0);
        return in_array($codeSqlite, [5, 6], true) || str_contains($e->getMessage(), 'database is locked');
    }

    /** Résultat d'un refus. */
    private static function refus(array $erreurs): array
    {
        return ['ok' => false, 'erreurs' => $erreurs, 'id' => null, 'devis' => null];
    }
}
