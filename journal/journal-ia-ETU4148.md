# Journal d'usage de l'IA individuel

**Nom et prénom :** RANOTRONARISON Rolph
**Numéro étudiant :** ETU4148
**Binôme avec :** RAININORO Nirina Fenosoa (ETU4301)

## Règle

L'usage d'un assistant IA est **autorisé, à condition de le déclarer** dans ce journal. Vous restez responsable du code livré : vous devez pouvoir l'expliquer et le modifier en séance.

À déclarer : chaque échange qui a influencé le code, les jeux d'essai, la table de décision, les notes ou les réponses aux questions. Une ligne par échange important (pas par message). Si vous n'avez pas utilisé d'IA, écrivez-le en une phrase dans la section « Journal ».

## Mode d'emploi

Copiez ce modèle sous le nom `journal-ia-ETU` suivi de **votre** numéro, par exemple `journal/journal-ia-ETU1234.md`. Chaque personne du binôme tient son propre fichier. Validez-le et poussez-le avec le reste (`git push`) : il fait partie du dépôt public.

## Journal

| N° | Heure | Outil et modèle | Demande (résumé en une phrase) | Réponse : gardée, modifiée ou rejetée | Vos modifications | Vérification faite (jeu d'essai, relecture) | Hash du commit |
|---|---|---|---|---|---|---|---|
| 1 | 13h | Claude (Anthropic), Claude Sonnet 5.5 | Analyse du sujet et de l'architecture du TP, explication des sections 1 à 7 et de la répartition de `NOTES.md` | Gardée |   | Relecture du sujet `tp-etudiant.md` |   |
| 2 | 13h | Claude (Anthropic), Claude Sonnet 5.5 | Rédaction d'un prompt détaillé pour générer le code du niveau 1 | Gardée |   | Relecture du prompt par rapport aux exigences R1 à R4 |   |
| 3 | 13h | Claude (Anthropic), Claude Sonnet 5.5 | Aide à la rédaction de `NOTES.md` et des journaux du niveau 1 (tableau de chevauchement, questions 1 et 2, cas limites) | Modifiée |   | Tableau du sujet : 4 cas sur 4 |   |
| 4 | 14h | Claude (Anthropic), Claude Sonnet 5.5 | Rédaction d'un prompt unique pour le niveau 2, découpé en 12 commits avec résumé et description de chaque commit | Gardée |   | Relecture du prompt par rapport aux exigences R5 à R12 et aux jeux d'essai A à H |   |
| 5 | 14h | Claude (Anthropic), Claude Sonnet 5.5 | Aide à la rédaction de `NOTES.md` et des journaux du niveau 2 (classes, cas limites, questions 3 et 4) | Modifiée |   |   |   |
| 6 | 15h | Claude (Anthropic), Claude Sonnet 5.5 | Code du niveau 3 côté réservation : classe `Reservation` (BEGIN IMMEDIATE, COMMIT, ROLLBACK) et route `POST /reserver` |   |   | `php tests/niveau3.php` : 127 tests OK ; `curl` sur la route |   |
| 7 | 15h | Claude (Anthropic), Claude Sonnet 5.5 | Script `concurrence.php` (deux connexions SQLite) et jeux d'essai complets `tests/niveau3.php` |   |   | `php concurrence.php` : parties (a) et (b) OK ; transaction toujours fermée |   |
| 8 | 15h | Claude (Anthropic), Claude Sonnet 5.5 | Correction du bogue de transaction : `inTransaction()` remplacé par un indicateur `$debutee` et un ROLLBACK dans le `finally` |   |   | Les tests de refus puis de réservation acceptée passent |   |
| 9 | 15h | Claude (Anthropic), Claude Sonnet 5.5 | Architecture niveau 3, cas limites 21 à 31 et réponses aux questions 5 à 7 dans `NOTES.md`, lignes des journaux |   |   |   |   |
| 10 | | | | | | | |

## Bilan personnel (trois à cinq lignes)

1. Un cas où l'IA s'est trompée, et comment vous l'avez repéré : le code de `Reservation` fermait la transaction avec `PDO::inTransaction()`, qui renvoie toujours false après `exec('BEGIN IMMEDIATE')` en SQLite ; le ROLLBACK n'avait donc jamais lieu et les réservations suivantes étaient refusées à tort. Repéré par les tests de `tests/niveau3.php`, corrigé avec un indicateur `$debutee` et un ROLLBACK dans le `finally`.  
2. Une chose comprise grâce à elle :  
3. Une règle (R1 à R15) que vous savez maintenant expliquer sans elle :  

## Déclaration

- [ X ] Ce journal est complet : tous les usages de l'IA qui ont influencé mon travail y figurent.
- [ X ] Je peux expliquer l'ensemble du code livré.
