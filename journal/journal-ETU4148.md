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

Personne B : disponibilité (R2) et assemblage de la route `POST /devis`.

| N° | Date et heure | Niveau | Tâche réalisée | Hash du commit | Jeu d'essai vérifié | Remarque |
|---|---|---|---|---|---|---|
| 1 | 18/12 13h | 1 | Création de la classe `Disponibilite` : une requête SQL de comptage des conflits sur `reservation` (statut `CONFIRMEE`), paramètres liés, paramètre optionnel « réservation à ignorer » (R2) |  8bb9bac | Ylang 14 → 16 janv : occupé ; 13 → 15 : occupé ; 12 → 16 : occupé ; 16 → 18 : accepté | |
| 2 | 18/12 13h | 1 | Prise en compte des fermetures de la table `fermeture` avec les mêmes bornes (début inclus, fin exclue) | 8bb9bac  | Vanille 2 → 4 mars : occupé ; 27 fév → 1er mars : accepté ; 8 → 10 mars : accepté | |
| 3 | 18/12 13h | 1 | Route `POST /devis` : appel du validateur puis de la disponibilité, affichage des refus ou « demande acceptable » | 8bb9bac  | Test navigateur et `curl` ; `php tests/niveau1.php` | |
| 4 | | | | | | |

## Relectures croisées

À la fin de chaque niveau, relisez le code de votre binôme et notez ici une remarque.

| Niveau | Hash relu | Remarque faite à l'autre | Suite donnée (hash) |
|---|---|---|---|
| 1 |   |   | |
| 2 | | | |
| 3 | | | |

## Étiquettes de fin de niveau posées par moi

| Niveau | Étiquette Git | Hash |
|---|---|---|
| 1 | `niveau-1` | 7b8e478  |
| 2 | `niveau-2` | |
| 3 | `niveau-3` | |
