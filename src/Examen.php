<?php
declare(strict_types=1);

namespace Bungalows;

use PDO;

/** Partie A : enchaîne les contrôles puis le devis. Utilisée par la route POST /devis ET par les tests. */
final class Examen
{
    /**
     * Retourne ['erreurs' => list<string>, 'devis' => ?array].
     * Ordre : validation (niveau 1) ; puis séjour minimal (R7) ET disponibilité (R2) ensemble ; puis devis.
     */
    public static function de(PDO $pdo, array $saisie, string $jour): array
    {
        $erreurs = (new Validateur($pdo))->controler($saisie, $jour);
        if ($erreurs !== []) {
            return ['erreurs' => $erreurs, 'devis' => null];
        }

        $nuits = Dates::nuits($saisie['arrivee'], $saisie['depart']); // dates validées
        $sejourMinimal = Saison::erreurSejourMinimal($nuits);
        if ($sejourMinimal !== null) {
            $erreurs[] = $sejourMinimal;
        }
        $erreurs = [...$erreurs, ...(new Disponibilite($pdo))->refus($saisie['id_bungalow'], $saisie['arrivee'], $saisie['depart'])];
        if ($erreurs !== []) {
            return ['erreurs' => $erreurs, 'devis' => null];
        }

        return ['erreurs' => [], 'devis' => Devis::calculer($pdo, $saisie, $jour)];
    }

    /** Transforme le résultat de de() en variable `resultat` de la vue (voir le commentaire de page()). */
    public static function pourLaPage(array $examen): array
    {
        $devis = $examen['devis'];
        if ($devis === null) {
            return ['erreurs' => $examen['erreurs'], 'lignes' => [], 'detail' => [], 'reservable' => false];
        }
        $remise = $devis['remise'];
        $libelleRemise = $remise['type'] === 'aucune' ? 'Remise (aucune)' : "Remise ({$remise['type']}, {$remise['pourcentage']} %)";
        return [
            'erreurs' => [],
            'lignes' => [
                ['Nombre de nuits', (string) $devis['nuits']], // texte : la vue formate les entiers en « Ar »
                ['Sous-total', $devis['sousTotal']],
                [$libelleRemise, $remise['montant']],
                ['Net à payer pour les nuits', $devis['net']],
                ['Taxe de séjour (payée sur place)', $devis['taxe']],
                ['Total', $devis['total']],
                ['Acompte à verser en ligne', $devis['acompte']],
            ],
            'detail' => $devis['detail'],
            'reservable' => true,
        ];
    }
}