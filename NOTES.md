# Notes du binôme

**Binôme :** Fenosoa RAININORO (A) et Rolph RANOTRONARISON (B)
**Groupe / classe :** P18 B

## Répartition du travail

Personne A : RAININORO Nirina Fenosoa (ETU4301). Personne B : RANOTRONARISON Rolph (ETU4148).

| Niveau | Personne A (Fenosoa, ETU4301) | Personne B (Rolph, ETU4148) |
|---|---|---|
| 1 | Validation de la demande (R1, R3, R4) | Disponibilité (R2) |
| 2 | Saisons, week-end, séjour minimal (R5 à R7) | Remises, taxe, acompte (R8 à R12) |
| 3 | Annulation (R13, R14) | Réservation sûre (R9, R15) |

Chaque niveau est relu par l'autre personne avant de passer au suivant. Au niveau 2, les noms des méthodes de prix des nuits sont convenus ensemble avant de commencer.

## Architecture choisie

Classes créées dans `src/` et rôle de chacune (une ligne par classe).

Niveau 1 :

- `Validateur` (A) : contrôle la demande, c'est-à-dire des dates réelles, une arrivée qui n'est pas dans le passé, un départ strictement après l'arrivée (R1), la capacité (R3), 30 nuits au plus et au moins un adulte (R4). Elle reçoit la date du jour en paramètre.
- `Disponibilite` (B) : compte en base, avec une seule requête SQL à paramètres liés, les réservations `CONFIRMEE` et les fermetures en conflit avec le séjour (R2). Elle accepte une réservation à ignorer.
- Route `POST /devis` dans `public/index.php` (B) : lit le formulaire, appelle `Validateur` puis `Disponibilite`, et affiche la liste des refus ou « demande acceptable ». Elle ne contient aucune règle de gestion.

Niveau 2 :

- `Saison` (A) : donne le coefficient de saison d'une nuit (100, 120 ou 150) et dit si elle est de haute saison (R5) ; calcule le séjour minimal (5, 3 ou 1 nuit) et le texte du refus (R7).
- `Tarif` (A) : calcule le prix d'une nuit avec la majoration du vendredi et du samedi (R6), le détail nuit par nuit et le sous-total, en entiers.
- `Remises` (B) : remise de longue durée (R8), comptage des séjours terminés et remise de fidélité (R9), choix de la remise la plus forte (R10).
- `Taxe` (B) : taxe de séjour, 2 000 Ar par adulte et par nuit, plafonnée aux 7 premières nuits (R11).
- `Acompte` (B) : acompte de 30 % du net arrondi au millier supérieur et plafonné au net, ou net entier si l'arrivée est dans moins de 7 jours (R12).
- `Devis` (A) : assemble les classes précédentes dans l'ordre nuits, prix, sous-total, remise, net, taxe, total, acompte.
- Route `POST /devis` (A) : complétée avec le séjour minimal et l'affichage du devis détaillé ; elle reste courte et ne contient aucune règle de gestion.

Niveau 3 : 

## Cas limites repérés (au moins 5)

| N° | Exigence | Cas limite | Décision prise | Comment vérifié |
|---|---|---|---|---|
| 1 | R2 | Arrivée le jour du départ d'un autre client (Ylang 16 → 18 janvier 2027, après le séjour de Rasoa du 14 au 16) | Accepté : le chevauchement exige `arrivee < depart_autre` et `depart > arrivee_autre`, comparaisons strictes, car le jour du départ n'est pas une nuit | `tests/niveau1.php` et essai dans la page |
| 2 | R2 (fermeture) | Fermeture de Vanille du 1er au 8 mars 2027 : départ le 1er mars, arrivée le 8 mars, et séjour qui touche la fermeture | Début inclus, fin exclue, comme les réservations : 27 fév → 1er mars accepté, 8 → 10 mars accepté, 2 → 4 mars refusé | Trois cas du jeu d'essai dans `tests/niveau1.php` |
| 3 | R1 | Date calendaire impossible (30 février 2027) | `Dates::lire()` la rejette ; ce refus s'affiche seul, sans les autres contrôles | `curl` en POST (le champ date du navigateur empêche la saisie) |
| 4 | R1 | Arrivée le jour même de la « date du jour » (permise) et la veille (refusée) | Arrivée dans le passé si `arrivee < date du jour` ; la date du jour est un paramètre, jamais lue par `date()` | Date simulée 2026-12-18 : arrivée le 18 acceptée, Ylang 10 → 12 décembre refusé |
| 5 | R3 | Enfants en nombre impair : 1 enfant et 5 enfants | Places = `adultes + intdiv(enfants + 1, 2)`, soit un arrondi à l'entier supérieur : 1 enfant = 1 place, 5 enfants = 3 places | Ylang 2/1 refus ; Vanille 2/4 accepté ; Vanille 2/5 refus |
| 6 | R4 | Séjour de plus de 30 nuits sur un bungalow fermé (Vanille 10 février → 13 mars 2027) | Le contrôle de disponibilité n'est fait que si la demande est valide : seul le refus « plus de 30 nuits » s'affiche | Jeu d'essai Vanille 10 fév → 13 mars |
| 7 | R4 | Exactement 30 nuits (accepté) et 31 nuits (refusé) | Limite stricte : plus de 30 nuits est refusé, 30 nuits est accepté | Essai sur un bungalow libre sur la période |
| 8 | R2 | Réservation `ANNULEE` sur les mêmes dates | Elle ne bloque pas : la requête filtre sur le statut `CONFIRMEE` | Insertion d'une réservation annulée dans `tests/niveau1.php` |
| 9 | R4 / R3 | 0 adulte et 1 enfant | Refus « au moins un adulte » ; le refus de capacité s'affiche aussi s'il se cumule | Vanille 0/1 |
| 10 | Procédure | Numéro de bungalow inexistant | Refus avec un message clair, sans erreur SQL | Essai avec un identifiant absent |
| 11 | R5 | Séjour à cheval sur deux saisons (Vanille 14 → 17 septembre 2027 : le 15 est en haute saison, le 16 en moyenne) | Chaque nuit est tarifée avec sa propre saison : 270 000 + 270 000 + 216 000 = 756 000 Ar | Calcul fait à la main puis comparé dans `tests/niveau2.php` |
| 12 | R7 | Séjour contenant la nuit du 24 décembre ou celle du 1er janvier | Minimum de 5 nuits : 24 → 27 décembre 2027 refusé, 20 → 23 décembre 2027 accepté, 31 décembre → 2 janvier refusé | Cas du sujet et bornes dans `tests/niveau2.php` |
| 13 | R7 | Séjour de haute saison sans Noël (14 → 16 juillet 2027, la nuit du 15 est en haute saison) | Minimum de 3 nuits : refus avec 2 nuits | Cas du sujet dans `tests/niveau2.php` |
| 14 | R8 | Séjours de 6, 7, 13 et 14 nuits | Seuils inclus : 6 nuits sans remise, 7 et 13 nuits à 10 %, 14 nuits à 15 % | Tests sur ces quatre durées |
| 15 | R9 | Fidélité en haute saison (exemple E : Faly, 13 → 18 juillet 2027) | Remise inapplicable : aucune remise, même avec 5 séjours terminés | Exemple E dans `tests/niveau2.php` |
| 16 | R9 | Courriel écrit en majuscules avec des espaces ; séjour dont le départ est le jour même de la date du jour ; séjour annulé ou futur | Comparaison avec `LOWER(TRIM())` ; le départ le jour même compte comme terminé ; un séjour annulé ou futur ne compte pas | Tests avec Rakoto, Faly et une base en mémoire |
| 17 | R10 | Longue durée et fidélité possibles en même temps (exemple C : 10 % contre 8 %) | Une seule remise, la plus forte, donc 10 % ; à égalité la longue durée l'emporte | Exemples B, C, D et D2 |
| 18 | R11 | Séjour de 14 nuits (exemple F) | Taxe plafonnée aux 7 premières nuits : 2 × 2 000 × 7 = 28 000 Ar | Exemples F et G dans `tests/niveau2.php` |
| 19 | R12 | Arrivée dans exactement 7 jours, dans 6 jours, et net très petit | 7 jours : acompte normal ; 6 jours : net entier (exemple G) ; acompte jamais supérieur au net | Tests avec la date du jour en paramètre |
| 20 | R12 | Arrondi de l'acompte (exemple A : 30 % de 612 000 = 183 600) | Arrondi au millier supérieur : 184 000 Ar | Exemples A à H dans `tests/niveau2.php` |

## Table de décision de l'annulation

| Jours avant l'arrivée | Hors haute saison | Haute saison |
|---|---|---|
| | | |

## Réponses aux questions

Tableau de chevauchement (niveau 1) :

| Période 1 | Période 2 | Chevauchement ? |
|---|---|---|
| 10 → 14 janvier | 14 → 16 janvier | Non (le 14 est un départ, pas une nuit) |
| 10 → 14 janvier | 13 → 15 janvier | Oui (nuit du 13) |
| 10 → 20 janvier | 12 → 13 janvier | Oui (nuit du 12) |
| 10 → 12 janvier | 10 → 12 janvier | Oui (mêmes nuits) |

1. La condition unique est : `arrivee1 < depart2 ET arrivee2 < depart1`. Deux séjours se chevauchent s'ils partagent au moins une nuit, c'est-à-dire si chacun commence avant que l'autre ne finisse. Pour 10 → 14 et 14 → 16 : `10 < 16` est vrai mais `14 < 14` est faux, donc pas de chevauchement. Les trois autres cas donnent deux comparaisons vraies.
2. L'arrivée le jour d'un départ doit être acceptée parce que le jour du départ n'est pas une nuit occupée. Exemple de la vie réelle : un client quitte son bungalow à midi et le suivant arrive l'après-midi du même jour, après le ménage. Si on refusait, l'hôtel perdrait une nuit de location à chaque changement de client.

3. Une remise « non applicable » (R9) n'existe pas du tout dans ce cas : en haute saison la fidélité vaut 0 %, comme dans l'exemple E où Faly a 5 séjours terminés mais ne reçoit aucune remise. Une remise « non cumulable » (R10) existe bien, mais on n'en garde qu'une : dans l'exemple C, Faly a droit à 8 % de fidélité et à 10 % de longue durée, on retient la plus forte (10 %) et la fidélité est écartée.
4. La taxe est plafonnée aux 7 premières nuits (R11). Dans l'exemple F, 2 adultes paient 2 × 2 000 × 7 = 28 000 Ar, et les 7 autres nuits des 14 ne sont pas taxées. Sans le plafond, on aurait 2 × 2 000 × 14 = 56 000 Ar.

Questions 5 à 7 : 

## Bogue le plus instructif

 
