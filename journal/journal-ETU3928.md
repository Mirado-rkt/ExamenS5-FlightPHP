# Journal de bord individuel (exemple rempli)

**Nom et prénom :** RANDRIAMPARANY Mihajatiana Bryan
**Numéro étudiant :** ETU3928
**Binôme avec :** RAKOTONIRINA Mirado (ETU3924)

## Journal

| N° | Date et heure | Niveau | Tâche réalisée | Hash du commit | Jeu d'essai vérifié | Remarque |
|---|---|---|---|---|---|---|
|0|18/12/2026 10:22|—|initialisation des journaux|b53ddaa||aucune|
|1|18/12/2026 11:26|1|creation de la validation de date (R1)|46726c3|Aucun cas precis|aucune|
|2|18/12/2026 11:28|1|integration dans le formulaire (R1)|6ac7466|Capture : arrivée 18/12/2026, départ 20/12/2026, jour simulé 18/12/2026 ; résultat sans erreur|aucune|
|3|18/12/2026 11:42|1|ajout de methode validation capacite (R3)|63aef32|Aucun cas précis consigné|aucune|
|4|18/12/2026 11:45|1|integration de la methode dans post devis (R3)|f28cf32|Aucun résultat précis de dépassement de capacité consigné|aucune|
|5|18/12/2026 11:52|1|ajout de la methode de verication 30j (R4)|f2d86b7|Aucun cas précis consigné|aucune|
|6|18/12/2026 11:57|1|integration dans lien post /devis (R4)|ea872fd|Formulaire : séjour de plus de 30 nuits avec 1 enfant ; résultat précis non consigné|aucune|
|7|18/12/2026 12:37|2|ajout des fonction dans tarification (R6)|75eca0a|Aucun calcul d’exemple exécuté et consigné|aucune|
|8|18/12/2026 12:43|2|integration des fonction dans index.php (R6)|167d9a4|Aucun cas de prix affiché vérifié et consigné|aucune|
|9|18/12/2026 13:08|2|ajout des fonction minimum (R7)|63bb9fa|Aucun cas précis consigné|aucune|
|10|18/12/2026 13:11|2|integration de la verification dans le post (R7)|167d9a4|Aucun séjour sous le minimum documenté comme testé|aucune|
|11|18/12/2026 13:25|3|completion de la Penalite d'annulation (R13)|28d3cb7|Rakoto : 14 j (0 %, pénalité 0), 7 j (30 %, 136 800), 5 j (70 %, 319 200) ; calcul du service vérifié|aucune|
|12|18/12/2026 13:38|3|ajout tauxPenalite() et calculerSelonDelai() (R14)|9cfb916|Haute saison : 28 j (0 %), 13 j et 4 j (70 %), 3 j (100 %) ; calculs comparés aux montants du TP|aucune|
|13|18/12/2026 13:42|3|ajout de POST /annuler/@id (R14)|02c1ca0|Syntaxe vérifiée avec php -l ; aucun essai HTTP ni mise à jour SQLite exécutés|aucune|
|14|18/12/2026 14:15|3|ajout de POST /reserver (R15)|ea65386|Syntaxe vérifiée avec php -l ; aucun essai HTTP de réservation exécuté|aucune|
|15|18/12/2026 14:23|3|creation du script concurrence.php|4c30c5e|Script exécuté : sans verrou, 2 réservations identiques ; avec BEGIN IMMEDIATE, client B refusé et 1 réservation finale|aucune|


## Relectures croisées

| Niveau | Hash relu | Remarque faite à l'autre | Suite donnée (hash) |
|---|---|---|---|

## Étiquettes de fin de niveau posées par moi

| Niveau | Étiquette Git | Hash |
|---|---|---|
|1|niveau-1|836d753|
|3|niveau-3|6c33f23|