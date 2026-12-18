<?php
declare(strict_types=1);

// Lancer : php -S localhost:8000 -t public   (depuis le dossier du projet)
require __DIR__ . '/../vendor/autoload.php';

use Bungalows\Annulation;
use Bungalows\Base;
use Bungalows\Disponibilite;
use Bungalows\Examen;
use Bungalows\Reservation;
use Bungalows\Validateur;

Flight::set('flight.views.path', __DIR__ . '/../app/views');

/**
 * Affiche la page. Variables transmises à la vue (toutes facultatives) :
 *   saisie    : tableau des champs du formulaire, pour les réafficher
 *   resultat  : ['erreurs' => [textes], 'lignes' => [[libellé, valeur], ...],
 *                'detail' => [[nuit, prix], ...], 'reservable' => true|false]
 *   message   : ['type' => 'ok' | 'erreur', 'texte' => '...']
 */
function page(array $extra = []): void
{
    $db = Base::ouvrir();
    Flight::render('accueil', $extra + [
        'bungalows' => $db->query('SELECT * FROM bungalow ORDER BY id')->fetchAll(),
        'reservations' => $db->query('SELECT r.*, b.nom AS bungalow FROM reservation r JOIN bungalow b ON b.id = r.id_bungalow ORDER BY r.arrivee, r.id')->fetchAll(),
        'jour' => jourDuFormulaire(),
        'saisie' => [],
        'resultat' => null,
        'message' => null,
    ]);
}

/** Lit les champs du formulaire de demande de séjour. */
function demande(): array
{
    $d = Flight::request()->data;
    return [
        'id_bungalow' => (int) $d->id_bungalow,
        'nom_client' => trim((string) $d->nom_client),
        'email' => trim((string) $d->email),
        'arrivee' => (string) $d->arrivee,
        'depart' => (string) $d->depart,
        'adultes' => (int) $d->adultes,
        'enfants' => (int) $d->enfants,
    ];
}

/** Date du jour du formulaire (simulation). Par défaut : la vraie date du jour. */
function jourDuFormulaire(): string
{
    $jour = (string) (Flight::request()->data->jour ?: Flight::request()->query->jour);
    return $jour !== '' ? $jour : date('Y-m-d');
}

/** Montant en ariary pour un message, par exemple « 136 800 Ar ». */
function ariary(int $montant): string
{
    return number_format($montant, 0, ',', "\u{202F}") . ' Ar';
}

Flight::route('GET /', fn () => page());

/** Niveau 1 : contrôle de la demande (Validateur, partie A) puis disponibilité (Disponibilite, partie B). */
// Flight::route('POST /devis', function () {
//     $saisie = demande();
//     $jour = jourDuFormulaire();
//     $db = Base::ouvrir();

//     $erreurs = (new Validateur($db))->controler($saisie, $jour);
//     if ($erreurs === []) { // la disponibilité n'est contrôlée que si la demande est valide
//         $erreurs = (new Disponibilite($db))->refus($saisie['id_bungalow'], $saisie['arrivee'], $saisie['depart']);
//     }

//     page([
//         'saisie' => $saisie,
//         'resultat' => $erreurs === [] ? null : ['erreurs' => $erreurs, 'lignes' => [], 'detail' => [], 'reservable' => false],
//         'message' => $erreurs === [] ? ['type' => 'ok', 'texte' => 'Demande acceptable : bungalow disponible et séjour conforme.'] : null,
//     ]);
// });

/** Niveau 2 : contrôles (niveau 1, séjour minimal, disponibilité) puis devis détaillé. Voir src/Examen.php. */
Flight::route('POST /devis', function () {
    $saisie = demande();
    $examen = Examen::de(Base::ouvrir(), $saisie, jourDuFormulaire());
    page(['saisie' => $saisie, 'resultat' => Examen::pourLaPage($examen)]);
});

/** Niveau 3 (B) : réservation sûre. Aucun montant n'est lu dans le formulaire : tout est recalculé par Reservation::enregistrer. */
Flight::route('POST /reserver', function () {
    $saisie = demande();
    $reservation = Reservation::enregistrer(Base::ouvrir(), $saisie, jourDuFormulaire());
    if (!$reservation['ok']) {
        page(['saisie' => $saisie, 'resultat' => ['erreurs' => $reservation['erreurs'], 'lignes' => [], 'detail' => [], 'reservable' => false]]);
        return;
    }
    $devis = $reservation['devis'];
    page(['message' => ['type' => 'ok', 'texte' => "Réservation n° {$reservation['id']} confirmée. Net : " . ariary($devis['net'])
        . ' ; taxe à payer sur place : ' . ariary($devis['taxe']) . ' ; acompte versé : ' . ariary($devis['acompte']) . '.']]);
});

/** Niveau 3 (A) : annulation logique. La « date du jour » du formulaire est la date d'annulation. */
Flight::route('POST /annuler/@id', function (string $id) {
    $annulation = Annulation::annuler(Base::ouvrir(), (int) $id, jourDuFormulaire());
    if (!$annulation['ok']) {
        page(['message' => ['type' => 'erreur', 'texte' => implode(' ', $annulation['erreurs'])]]);
        return;
    }
    $r = $annulation['resultat'];
    page(['message' => ['type' => 'ok', 'texte' => "Réservation n° $id annulée (pénalité de {$r['pourcentage']} %). Pénalité : " . ariary($r['penalite'])
        . ' ; remboursement : ' . ariary($r['remboursement']) . ' ; reste dû : ' . ariary($r['resteDu']) . '.']]);
});

Flight::start();
