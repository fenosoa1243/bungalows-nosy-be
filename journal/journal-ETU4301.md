# Journal de bord individuel

**Nom et prénom :** RAININORO Nirina Fenosoa
**Numéro étudiant :** ETU4301
**Binôme avec :** RANOTRONARISON Rolph (ETU4148)

## Mode d'emploi

1. Copiez ce modèle sous le nom `journal-ETU` suivi de **votre** numéro, par exemple `journal/journal-ETU1234.md`. Chaque personne du binôme tient **son propre** journal : deux fichiers, aucun conflit à la fusion.
2. Remplissez-le **au fil du travail**, une ligne par commit important (au moins un par tâche, et un par relecture croisée).
3. Le hash s'obtient avec `git log --oneline` : recopiez les 7 premiers caractères du commit qui contient le travail décrit. Il n'est connu qu'après le commit : ajoutez-le au journal, puis validez le journal dans le commit suivant.
4. Validez et poussez le fichier avec le reste (`git push`) : il fait partie du dépôt public.

Messages de commit : une phrase courte en français, à l'infinitif ou au nom. Exemple : `Ajout du contrôle de capacité`.

## Journal

Personne A. Niveau 1 : validation de la demande (R1, R3, R4). Niveau 2 : saisons, week-end, séjour minimal (R5 à R7), assemblage du devis et route `POST /devis`.

| N° | Date et heure | Niveau | Tâche réalisée | Hash du commit | Jeu d'essai vérifié | Remarque |
|---|---|---|---|---|---|---|
| 1 | 18/12 13h | 1 | Création de la classe `Validateur` : dates réelles, arrivée pas dans le passé, départ après l'arrivée (R1) | 7415873  | Vanille 30 fév → 4 mars (curl) : refus date invalide, seul refus ; Vanille 10 → 10 fév : refus ; Ylang 10 → 12 déc 2026 : refus (passé) | |
| 2 | 18/12 13h | 1 | Contrôle de capacité (R3), durée maximale de 30 nuits et au moins un adulte (R4) | 7415873  | Ylang 2/1 : refus ; Vanille 2/4 : accepté ; Vanille 2/5 : refus ; Vanille 0/1 : refus adulte ; Vanille 10 fév → 13 mars : refus 30 nuits | |
| 3 | 18/12 13h | 1 | Complétion de `NOTES.md` (tableau de chevauchement, questions 1 et 2, cas limites) |  7415873 | Tableau du sujet : 4 cas sur 4 | |
| 4 | 18/12 13h 48 | 2 | Création de la classe `Saison` : coefficient de saison d'une nuit (100, 120 ou 150) et `estHaute()` (R5) | 6993e63  | 12 dates limites : 30 avr → 100 ; 1er mai → 120 ; 14 juil → 120 ; 15 juil → 150 ; 15 sept → 150 ; 16 sept → 120 ; 15 déc → 150 ; 5 janv → 150 ; 6 janv → 100 | |
| 5 | 18/12 13h 48 | 2 | Création de la classe `Tarif` : prix d'une nuit avec majoration du vendredi et du samedi, détail et sous-total (R6) | 6993e63  | Vanille : jeudi 4 fév 180 000 ; vendredi 5 fév 216 000 ; vendredi 16 juil 324 000 ; sous-totaux des exemples A, E, F et H | |
| 6 | 18/12 14h 16 | 2 | Séjour minimal dans `Saison` : 5 nuits du 24 déc au 1er janv, 3 nuits en haute saison, sinon 1 (R7) | 5f40e3e  | 24 → 27 déc 2027 : refus ; 14 → 16 juil 2027 : refus ; 20 → 23 déc 2027 : accepté ; bornes du 24 déc et du 1er janv | |
| 7 | 18/12 14h 16 | 2 | Création de la classe `Devis` : assemblage nuits, sous-total, remise, net, taxe, total, acompte | 5f40e3e  | Exemples A, B, C, D, D2, E, F, G et H du sujet | |
| 8 | 18/12 14h 16 | 2 | Route `POST /devis` complétée : refus du séjour minimal et de l'indisponibilité affichés ensemble, devis détaillé nuit par nuit | 5f40e3e  | `curl` et navigateur : A, B, D, E, G (date du jour 2027-02-26), H et les trois cas de séjour minimal | |
| 9 | 18/12 14h 26 | 2 | Mise à jour de `NOTES.md` et des journaux pour le niveau 2 (classes, cas limites, questions 3 et 4) | e4bf923  | Relecture des réponses par rapport aux exemples C, E et F | |
| 10 | 18/12 15h 39 | 3 | Table de décision de l'annulation dans `NOTES.md` : 4 paliers, valeurs frontières, règle de la nuit d'arrivée (R13, R14) | b1b2c40  | 14, 13, 7, 6, 2, 1, 0 jours hors haute saison ; 28, 27, 14, 13, 4, 3, 0 en haute saison | |
| 11 | 18/12 15h 46 | 3 | Création de la classe `Annulation` : `pourcentage()` (0, 30, 70 ou 100 %, seuils doublés en haute saison) et `calculer()` (pénalité arrondie, remboursement, reste dû) (R13, R14) | 41fb9be  | 18 valeurs frontières ; Rakoto 14, 7 et 5 jours ; haute saison 28, 13, 4 et 3 jours ; arrondi 30 % de 1005 = 302 ; arrivée dépassée | |
| 12 | 18/12 15h 46 | 3 | `Annulation::annuler()` : refus (inconnue, déjà annulée, départ atteint), saison de la nuit d'arrivée, mise à jour logique sans DELETE |  41fb9be | Rakoto 27/12, 03/01, 05/01 ; Vanille haute saison aux 4 dates ; déjà annulée ; départ 14/01 ; pendant le séjour 12/01 : 100 % | |
| 13 | 18/12 15h 46 | 3 | Route `POST /annuler/@id` : affiche la pénalité, le remboursement et le reste dû, ou le refus | 41fb9be  | `curl` et navigateur : Rakoto 03/01 → 136 800 / 200 / 0 ; déjà annulée ; identifiant 999 | |
| 14 | 18/12 15h 52 |	3	|	Captures d'écran (devis, refus, réservation, annulation) dans `captures/`	|	9968c58	|			|	|
|	15	|	18/12 15h 52	|	3	|	Mise à jour de `NOTES.md` et des journaux pour le niveau   3 (table de décision, cas limites, questions 5 à 7, lignes des journaux)	|	9968c58	|			|	|

## Relectures croisées

À la fin de chaque niveau, relisez le code de votre binôme et notez ici une remarque.

| Niveau | Hash relu | Remarque faite à l'autre | Suite donnée (hash) |
|---|---|---|---|
| 1 | 7415873 | `Disponibilite` : bornes strictes correctes (une arrivée le jour d'un départ est acceptée), une seule requête avec paramètres liés, fermetures traitées comme les réservations. À commenter : `$ignorer` vaut 0 quand il est absent, car les identifiants commencent à 1. |   |
| 2 | e4bf923 | `Remises`, `Taxe` et `Acompte` : tout est en entiers (`intdiv`, aucun float) ; l'arrondi au millier supérieur de l'acompte et le plafond à 7 nuits de la taxe sont corrects ; le courriel est comparé avec `LOWER(TRIM())`. |   |
| 3 | 9968c58 | `Reservation::enregistrer` : `BEGIN IMMEDIATE` avant la vérification de disponibilité, ROLLBACK dans le `finally`, montants recalculés côté serveur et jamais lus dans le formulaire. |   |

## Étiquettes de fin de niveau posées par moi

| Niveau | Étiquette Git | Hash |
|---|---|---|
| 1 | `niveau-1` | 7b8e478  |
| 2 | `niveau-2` | e4bf923  |
| 3 | `niveau-3` | 9968c58 |
