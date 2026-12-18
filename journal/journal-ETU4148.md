# Journal de bord individuel

**Nom et prénom :** RANOTRONARISON Rolph
**Numéro étudiant :** ETU4148
**Binôme avec :** RAININORO Nirina Fenosoa (ETU4301)

## Mode d'emploi

1. Copiez ce modèle sous le nom `journal-ETU` suivi de **votre** numéro, par exemple `journal/journal-ETU1234.md`. Chaque personne du binôme tient **son propre** journal : deux fichiers, aucun conflit à la fusion.
2. Remplissez-le **au fil du travail**, une ligne par commit important (au moins un par tâche, et un par relecture croisée).
3. Le hash s'obtient avec `git log --oneline` : recopiez les 7 premiers caractères du commit qui contient le travail décrit. Il n'est connu qu'après le commit : ajoutez-le au journal, puis validez le journal dans le commit suivant.
4. Validez et poussez le fichier avec le reste (`git push`) : il fait partie du dépôt public.

Messages de commit : une phrase courte en français, à l'infinitif ou au nom. Exemple : `Ajout du contrôle de capacité`.

## Journal

Personne B. Niveau 1 : disponibilité (R2) et assemblage de la route `POST /devis`. Niveau 2 : remises, taxe, acompte (R8 à R12) et jeux d'essai complets.

| N° | Date et heure | Niveau | Tâche réalisée | Hash du commit | Jeu d'essai vérifié | Remarque |
|---|---|---|---|---|---|---|
| 1 | 18/12 13h | 1 | Création de la classe `Disponibilite` : une requête SQL de comptage des conflits sur `reservation` (statut `CONFIRMEE`), paramètres liés, paramètre optionnel « réservation à ignorer » (R2) |  8bb9bac | Ylang 14 → 16 janv : occupé ; 13 → 15 : occupé ; 12 → 16 : occupé ; 16 → 18 : accepté | |
| 2 | 18/12 13h | 1 | Prise en compte des fermetures de la table `fermeture` avec les mêmes bornes (début inclus, fin exclue) | 8bb9bac  | Vanille 2 → 4 mars : occupé ; 27 fév → 1er mars : accepté ; 8 → 10 mars : accepté | |
| 3 | 18/12 13h | 1 | Route `POST /devis` : appel du validateur puis de la disponibilité, affichage des refus ou « demande acceptable » | 8bb9bac  | Test navigateur et `curl` ; `php tests/niveau1.php` | |
| 4 | 18/12 13h56 | 2 | Création de la classe `Remises` : remise de longue durée, 10 % dès 7 nuits et 15 % dès 14 nuits, montant arrondi en entiers (R8) |  4282bd7 | 6 nuits → 0 ; 7 et 13 nuits → 10 % ; 14 nuits → 15 % ; 1 332 000 à 10 % = 133 200 ; 3 700 000 à 15 % = 555 000 | |
| 5 | 18/12 13h56 | 2 | Remise de fidélité : comptage des séjours terminés par une requête SQL et pourcentage 5 % ou 8 %, nul en haute saison (R9) | 4282bd7  | Rakoto 2 séjours → 5 % ; Faly 5 séjours → 8 % ; courriel en majuscules avec espaces ; client inconnu → 0 ; séjour annulé non compté | |
| 6 | 18/12 13h56 | 2 | Non-cumul des remises : on retient la plus forte, la longue durée à égalité (R10) |  4282bd7 | Exemples B/C (10 % contre 8 %), D (8 %), D2 (5 %), E (aucune), F (15 %) | |
| 7 | 18/12 14h | 2 | Création de la classe `Taxe` : 2 000 Ar par adulte et par nuit, plafonnée à 7 nuits (R11) |  cae6344 | 2 adultes 3 nuits → 12 000 ; 7 nuits → 28 000 ; 14 nuits → 28 000 ; 3 adultes 5 nuits → 30 000 | |
| 8 | 18/12 14h05 | 2 | Création de la classe `Acompte` : 30 % du net arrondi au millier supérieur, plafonné au net, net entier si l'arrivée est dans moins de 7 jours (R12) |  6535aeb | Exemples A à H ; arrivée dans exactement 7 jours et dans 6 jours ; exemple G (net entier) | |
| 9 | 18/12 14h26 | 2 | Jeux d'essai complets du niveau 2 dans `tests/niveau2.php` (devis A à H, séjour minimal, cas limites) | e4bf923  | `php tests/niveau2.php` : tous les tests passent | |
| 10 | 18/12 14h26 | 2 | Mise à jour de `NOTES.md` et des journaux pour le niveau 2 (classes, cas limites, questions 3 et 4) | e4bf923  | Relecture des réponses par rapport aux exemples C, E et F | |
| 11 | 18/12 | 15h44 | 3 | Création de la classe `Reservation` : `enregistrer()` avec revalidation côté serveur, `BEGIN IMMEDIATE`, disponibilité, devis, insertion (acompte = versé), COMMIT, ROLLBACK dans le `finally` (R15, R9) |  3b5edf2 | Vanille 4 → 7 fév : net 612 000, taxe 12 000, verse 184 000 ; refus capacité, indisponibilité et séjour minimal sans insertion ; double demande refusée ; net falsifié ignoré | |
| 12 | 18/12 | 15h44 | 3 | Route `POST /reserver` : confirmation (numéro, net, taxe, acompte versé) ou refus, aucun montant lu dans le formulaire | 3b5edf2  | `curl` et navigateur : acceptée, même demande refusée (occupé), net et acompte falsifiés ignorés, refus de capacité | |
| 13 | 18/12 |  | 3 | Script `concurrence.php` : deux connexions SQLite, double réservation sans verrou puis refus avec `BEGIN IMMEDIATE` |   | Ylang 10 → 12 avril 2027 : partie (a) 2 réservations ; partie (b) « Le système est occupé » puis « déjà réservé », 1 réservation | |
| 14 | 18/12 | 15h55 | 3 | Jeux d'essai complets du niveau 3 dans `tests/niveau3.php` (annulations, refus, recréation, fidélité R9, transaction fermée) |   | `php tests/niveau3.php` : 127 tests OK, 0 ECHEC | Bogue : `inTransaction()` ne voit pas un `BEGIN` fait avec `exec()` |
| 15 | 18/12 |  | 3 | Captures d'écran (devis, refus, réservation, annulation) dans `captures/` |   |   | |
| 16 | 18/12 |  | 3 | Mise à jour de `NOTES.md` et des journaux pour le niveau 3 (architecture, cas limites, questions 5 à 7) |   | Relecture des réponses par rapport à `concurrence.php` et aux jeux d'essai | |
| 17 | | | | | | |

## Relectures croisées

À la fin de chaque niveau, relisez le code de votre binôme et notez ici une remarque.

| Niveau | Hash relu | Remarque faite à l'autre | Suite donnée (hash) |
|---|---|---|---|
| 1 | 7415873 | `Disponibilite` : bornes strictes correctes (une arrivée le jour d'un départ est acceptée), une seule requête avec paramètres liés, fermetures traitées comme les réservations. À commenter : `$ignorer` vaut 0 quand il est absent, car les identifiants commencent à 1. |   |
| 2 | e4bf923 | `Remises`, `Taxe` et `Acompte` : tout est en entiers (`intdiv`, aucun float) ; l'arrondi au millier supérieur de l'acompte et le plafond à 7 nuits de la taxe sont corrects ; le courriel est comparé avec `LOWER(TRIM())`. |   |
| 3 | 3b5edf2 | `Reservation::enregistrer` : `BEGIN IMMEDIATE` avant la vérification de disponibilité, ROLLBACK dans le `finally`, montants recalculés côté serveur et jamais lus dans le formulaire. |   |

## Étiquettes de fin de niveau posées par moi

| Niveau | Étiquette Git | Hash |
|---|---|---|
| 1 | `niveau-1` | 7b8e478  |
| 2 | `niveau-2` | 6535aeb  |
| 3 | `niveau-3` | 3b5edf2  |
