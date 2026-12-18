<?php
declare(strict_types=1);

// Lancer : php tests/niveau1.php   (depuis le dossier du projet)
require __DIR__ . '/../vendor/autoload.php';

use Bungalows\Base;
use Bungalows\Disponibilite;
use Bungalows\Validateur;

const JOUR = '2026-12-18'; // date du jour fixée : jamais lue dans les règles

$db = Base::enMemoire();
$db->exec(file_get_contents(__DIR__ . '/../seed.sql')); // bungalows, fermeture, réservations de démonstration

// Même assemblage que la route POST /devis.
function examiner(PDO $db, int $bungalow, string $arrivee, string $depart, int $adultes, int $enfants): array
{
    $saisie = ['id_bungalow' => $bungalow, 'arrivee' => $arrivee, 'depart' => $depart,
               'adultes' => $adultes, 'enfants' => $enfants];
    $erreurs = (new Validateur($db))->controler($saisie, JOUR);
    if ($erreurs === []) {
        $erreurs = (new Disponibilite($db))->refus($bungalow, $arrivee, $depart);
    }
    return $erreurs;
}

$echecs = 0;

/**
 * $attendus : mots-clés des refus attendus (un par refus) ; liste vide = demande acceptée.
 * Le nombre de refus doit être exactement celui attendu (aucun refus en trop).
 */
function verifier(string $titre, array $erreurs, array $attendus): void
{
    global $echecs;
    $ok = count($erreurs) === count($attendus);
    foreach ($attendus as $motCle) {
        $trouve = false;
        foreach ($erreurs as $texte) {
            $trouve = $trouve || str_contains($texte, $motCle);
        }
        $ok = $ok && $trouve;
    }
    if (!$ok) {
        $echecs++;
    }
    echo ($ok ? 'OK     ' : 'ÉCHEC  ') . $titre . ($ok ? '' : '  -> ' . json_encode($erreurs, JSON_UNESCAPED_UNICODE)) . "\n";
}

// Les 15 cas de l'énoncé (1 = Ylang, 2 = Vanille, 3 = Baobab)
verifier(' 1 Ylang 10->13 fév 2/1 : capacité',          examiner($db, 1, '2027-02-10', '2027-02-13', 2, 1), ['Capacité']);
verifier(' 2 Vanille 10->13 fév 2/4 : accepté',         examiner($db, 2, '2027-02-10', '2027-02-13', 2, 4), []);
verifier(' 3 Vanille 10->13 fév 2/5 : capacité',        examiner($db, 2, '2027-02-10', '2027-02-13', 2, 5), ['Capacité']);
verifier(' 4 Vanille 10->13 fév 0/1 : un adulte',       examiner($db, 2, '2027-02-10', '2027-02-13', 0, 1), ['au moins un adulte']);
verifier(' 5 Vanille 30 fév : date invalide seule',     examiner($db, 2, '2027-02-30', '2027-03-04', 2, 0), ['vraie date']);
verifier(' 6 Vanille 10->10 fév : départ pas après',    examiner($db, 2, '2027-02-10', '2027-02-10', 2, 0), ['strictement après']);
verifier(' 7 Vanille 10 fév->13 mars : plus de 30 nuits', examiner($db, 2, '2027-02-10', '2027-03-13', 2, 0), ['30 nuits']);
verifier(' 8 Ylang 10->12 déc 2026 : arrivée passée',   examiner($db, 1, '2026-12-10', '2026-12-12', 2, 0), ['dans le passé']);
verifier(' 9 Ylang 14->16 janv : occupé',               examiner($db, 1, '2027-01-14', '2027-01-16', 2, 0), ['déjà réservé']);
verifier('10 Ylang 13->15 janv : occupé',               examiner($db, 1, '2027-01-13', '2027-01-15', 2, 0), ['déjà réservé']);
verifier('11 Ylang 12->16 janv : occupé',               examiner($db, 1, '2027-01-12', '2027-01-16', 2, 0), ['déjà réservé']);
verifier('12 Ylang 16->18 janv : accepté (arrivée = départ)', examiner($db, 1, '2027-01-16', '2027-01-18', 2, 0), []);
verifier('13 Vanille 2->4 mars : fermeture',            examiner($db, 2, '2027-03-02', '2027-03-04', 2, 0), ['fermé']);
verifier('14 Vanille 27 fév->1er mars : accepté',       examiner($db, 2, '2027-02-27', '2027-03-01', 2, 0), []);
verifier('15 Vanille 8->10 mars : accepté',             examiner($db, 2, '2027-03-08', '2027-03-10', 2, 0), []);

// Cas supplémentaires
verifier('16 Bungalow 99 inexistant : refus',           examiner($db, 99, '2027-02-10', '2027-02-13', 2, 0), ['n\'existe pas']);

$db->exec("INSERT INTO reservation (id_bungalow, nom_client, email, arrivee, depart, adultes, enfants, statut, net, taxe, verse, cree_le)
           VALUES (3, 'Test Annulee', 'a@exemple.mg', '2027-05-10', '2027-05-13', 2, 0, 'ANNULEE', 0, 0, 0, '2026-12-01')");
verifier('17 Baobab 10->13 mai : ANNULEE ne bloque pas', examiner($db, 3, '2027-05-10', '2027-05-13', 2, 0), []);

$db->exec("INSERT INTO reservation (id_bungalow, nom_client, email, arrivee, depart, adultes, enfants, statut, net, taxe, verse, cree_le)
           VALUES (3, 'Test Confirmee', 'c@exemple.mg', '2027-06-10', '2027-06-13', 2, 0, 'CONFIRMEE', 0, 0, 0, '2026-12-01')");
verifier('18 Baobab 10->13 juin : CONFIRMEE bloque (témoin)', examiner($db, 3, '2027-06-10', '2027-06-13', 2, 0), ['déjà réservé']);

verifier('19 Ylang 18->20 déc 2026 : arriver le jour même est permis', examiner($db, 1, '2026-12-18', '2026-12-20', 2, 0), []);
verifier('20 Vanille 4 adultes -5 enfants : refus enfants négatifs', examiner($db, 2, '2027-02-10', '2027-02-13', 4, -5), ['négatif']);
verifier('21 Vanille 10 fév->25 mars, 0 adulte : durée + adulte cumulés', examiner($db, 2, '2027-02-10', '2027-03-25', 0, 0), ['30 nuits', 'au moins un adulte']);

// Paramètre « réservation à ignorer » (id 4 = Rasoa, Ylang 14->16 janvier)
$dispo = new Disponibilite($db);
verifier('22 Ylang 14->16 janv en ignorant la réservation 4 : libre', $dispo->refus(1, '2027-01-14', '2027-01-16', 4), []);
verifier('23 Ylang 14->16 janv sans ignorer : occupé',              $dispo->refus(1, '2027-01-14', '2027-01-16'), ['déjà réservé']);

echo $echecs === 0 ? "\nTous les tests sont OK.\n" : "\n$echecs test(s) en ÉCHEC.\n";
exit($echecs === 0 ? 0 : 1);