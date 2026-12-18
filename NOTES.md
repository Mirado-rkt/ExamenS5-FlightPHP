# Notes du binôme

**Binôme :** RANDRIAMAPARANY Mihajatiana Bryan 3928 (A) et RAKOTONIRINA Mirado 3924 (B)
**Groupe / classe :** GrpA S5

## Répartition du travail

| Niveau | Personne A | Personne B |
|---|---|---|
| 1 | R1, R3, R4 (validation des dates, capacité, durée maximale et présence d’un adulte) | R2 (disponibilité et fermetures) |
| 2 | R6, R7 (majoration week-end et séjour minimal) | R5, R8 à R12 (saisons, remises, taxe et acompte) |
| 3 | R13, R14, R15 et `concurrence.php` (annulation, réservation transactionnelle et démonstration de concurrence) | Verification et execiution de concurrence.php |

## Architecture choisie

- `Base` : ouvre la base SQLite de l’application et fournit aussi une connexion en mémoire pour les essais.
- `Dates` : valide et manipule les dates, calcule les écarts et énumère les nuits d’un séjour.
- `ValidationSejour` : contrôle les dates, la capacité, la durée maximale et la présence d’au moins un adulte (R1, R3, R4).
- `Disponibilite` : recherche les réservations confirmées et les fermetures qui chevauchent le séjour (R2).
- `Tarification` : calcule les coefficients saison/week-end, le prix par nuit, le séjour minimal, les remises, la taxe et l’acompte (R5 à R12).
- `AnnulationService` : choisit le taux selon le délai et la haute saison, puis calcule pénalité, remboursement et reste dû (R13, R14).
- `public/index.php` : définit les routes `GET /`, `POST /devis`, `POST /reserver` et `POST /annuler/@id`. La réservation recalcule le devis et protège le contrôle de disponibilité et l’insertion avec `BEGIN IMMEDIATE`.
- `concurrence.php` : illustre avec deux connexions SQLite le risque sans transaction et le verrouillage avec `BEGIN IMMEDIATE`.

## Cas limites repérés (au moins 5)

| N° | Exigence | Cas limite | Décision prise | Comment vérifié |
|---|---|---|---|---|
| 1 | R1 | Arrivée le jour simulé (18/12/2026), départ deux jours après | Acceptée : arriver le jour même est permis | Capture du formulaire : arrivée 18/12/2026, départ 20/12/2026, jour simulé 18/12/2026 ; aucun refus affiché |
| 2 | R7 | Séjour du 24 au 27 décembre 2027 : 3 nuits pendant la période spéciale | Refus : minimum requis de 5 nuits | Calcul exécuté : `nuitsMinimum()` retourne 5 ; la route compare la durée au minimum |
| 3 | R13 | Annulation hors haute saison 7 jours avant l’arrivée, net 456 000 Ar et versement 137 000 Ar | Taux 30 %, pénalité 136 800 Ar, remboursement 200 Ar, reste dû 0 Ar | Calcul du service exécuté et comparé à l’exemple Rakoto du TP |
| 4 | R14 | Annulation en haute saison 13 jours avant l’arrivée | Seuil haute saison : taux 70 % ; pour net 1 458 000 Ar, pénalité 1 020 600 Ar | Calcul du service exécuté pour l’arrivée du 10/08/2027 et comparé à l’exemple du TP |
| 5 | R15 | Deux clients demandent le même bungalow pour les mêmes dates | Sans verrou, les deux passent ; avec `BEGIN IMMEDIATE`, la seconde demande est refusée | `php concurrence.php` : 2 insertions sans verrou, puis refus de B et 1 réservation finale avec verrou |

## Table de décision de l'annulation

| Jours avant l'arrivée | Hors haute saison | Haute saison |
|---|---|---|
| 14 jours ou plus | 0 % | 28 jours ou plus : 0 % |
| 7 à 13 jours | 30 % | 14 à 27 jours : 30 % |
| 2 à 6 jours | 70 % | 4 à 13 jours : 70 % |
| 0 ou 1 jour, ou arrivée dépassée | 100 % | 0 à 3 jours, ou arrivée dépassée : 100 % |

## Réponses aux questions
1. Deux périodes `[arrivée, départ[` se chevauchent si et seulement si `arrivée1 < départ2` et `arrivée2 < départ1`. Les bornes strictes permettent un départ et une nouvelle arrivée le même jour.

2. Le jour du départ n’est pas une nuit. Le premier client peut libérer le bungalow le matin et le suivant arriver plus tard le même jour ; leurs séjours ne partagent aucune nuit.

3. « Non cumulable » signifie que la remise de fidélité est admissible, mais qu’une autre remise plus forte est retenue (exemple C : longue durée 10 % plutôt que fidélité 8 %). « Non applicable » signifie que la règle exclut la remise de fidélité dès qu’une nuit est en haute saison (exemple E).

4. La taxe est de 2 000 Ar par adulte et par nuit, plafonnée aux sept premières nuits. Pour deux adultes et quatorze nuits : `2 000 × 2 × 7 = 28 000 Ar`.

5. La nuit d’arrivée détermine le régime. Le 14 juillet est en saison moyenne : 13 jours avant l’arrivée donne 30 %. Le 15 juillet est en haute saison ; ses seuils sont doublés et 13 jours relève du palier 4 à 13 jours, donc 70 %.

6. Un `DELETE` effacerait l’historique de la réservation, notamment l’identité et le séjour du client, ainsi que les sommes versées et la pénalité/remboursement liés à l’annulation. Le statut `ANNULEE` conserve cette trace.

7. Sans verrou : A vérifie « libre », B vérifie « libre », A insère, puis B insère aussi. Avec `BEGIN IMMEDIATE`, A prend le verrou avant sa vérification ; B ne peut pas effectuer son contrôle en parallèle. Après le commit de A, B reprend et voit le bungalow occupé (ou sa demande est refusée pendant le verrou).

## Bogue le plus instructif

Cinq lignes : le symptôme, la cause, la correction.
