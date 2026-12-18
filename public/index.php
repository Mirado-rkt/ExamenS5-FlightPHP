<?php
declare(strict_types=1);

// Lancer : php -S localhost:8000 -t public (depuis le dossier du projet)
require __DIR__ . '/../vendor/autoload.php';

use Bungalows\Base;
use Bungalows\AnnulationService;
use Bungalows\Dates;
use Bungalows\Disponibilite;
use Bungalows\Tarification;
use Bungalows\ValidationSejour;

Flight::set('flight.views.path', __DIR__ . '/../app/views');

/** Affiche la page avec les données fournies et les données courantes de la base. */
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

/** Date simulée du formulaire, par défaut la date courante. */
function jourDuFormulaire(): string
{
    $jour = (string) (Flight::request()->data->jour ?: Flight::request()->query->jour);
    return $jour !== '' ? $jour : date('Y-m-d');
}

Flight::route('GET /', fn () => page());

Flight::route('POST /devis', function (): void {
    $saisie = demande();
    $jour = jourDuFormulaire();
    $db = Base::ouvrir();

    $requete = $db->prepare('SELECT capacite, prix_base FROM bungalow WHERE id = :id');
    $requete->execute(['id' => $saisie['id_bungalow']]);
    $bungalow = $requete->fetch();

    $validation = new ValidationSejour();
    $erreurs = $validation->validerDates(
        $saisie['arrivee'],
        $saisie['depart'],
        $jour
    );

    if ($bungalow === false) {
        $erreurs[] = 'Le bungalow sélectionné est introuvable.';
    } else {
        $erreurs = array_merge(
            $erreurs,
            $validation->validerCapacite(
                $saisie['adultes'],
                $saisie['enfants'],
                (int) $bungalow['capacite']
            )
        );
    }

    $arriveeDate = Dates::lire($saisie['arrivee']);
    $departDate = Dates::lire($saisie['depart']);
    if ($arriveeDate !== null && $departDate !== null && $departDate > $arriveeDate) {
        $nombreNuits = Dates::ecartJours($saisie['arrivee'], $saisie['depart']);
        $erreurs = array_merge(
            $erreurs,
            $validation->validerDureeEtAdultes($saisie['adultes'], $nombreNuits)
        );

        $tarification = new Tarification();
        $minimumNuits = $tarification->nuitsMinimum($saisie['arrivee'], $saisie['depart']);
        if ($nombreNuits < $minimumNuits) {
            $erreurs[] = "Ce séjour doit durer au moins {$minimumNuits} nuits selon la saison.";
        }
    }

    if ($erreurs === []) {
        $erreurs = array_merge(
            $erreurs,
            (new Disponibilite($db))->verifier(
                $saisie['id_bungalow'],
                $saisie['arrivee'],
                $saisie['depart']
            )
        );
    }

    $resultat = ['erreurs' => $erreurs];
    if ($erreurs === [] && $bungalow !== false) {
        $tarification = new Tarification();
        $nuits = Dates::nuits($saisie['arrivee'], $saisie['depart']);
        $detail = [];
        $sousTotal = 0;

        foreach ($nuits as $nuit) {
            $prix = $tarification->prixNuit((int) $bungalow['prix_base'], $nuit);
            $detail[] = [$nuit, $prix];
            $sousTotal += $prix;
        }

        $nombreNuits = count($nuits);
        $tauxDuree = $tarification->remiseLongueDuree($nombreNuits);
        $tauxFidelite = $tarification->remiseFidelite(
            $db,
            $saisie['email'],
            $saisie['arrivee'],
            $saisie['depart'],
            $jour
        );
        $remise = $tarification->calculerRemise($sousTotal, $tauxDuree, $tauxFidelite);
        $net = $sousTotal - $remise['montant'];
        $taxe = $tarification->taxeSejour($nombreNuits, $saisie['adultes']);
        $total = $net + $taxe;
        $acompte = $tarification->acompte($net, $saisie['arrivee'], $jour);

        $libelleRemise = $remise['pourcentage'] > 0
            ? "{$remise['libelle']} ({$remise['pourcentage']} %)"
            : $remise['libelle'];

        $resultat = [
            'erreurs' => [],
            'lignes' => [
                ['Nombre de nuits', (string) $nombreNuits],
                ['Sous-total', $sousTotal],
                [$libelleRemise, $remise['montant']],
                ['Net', $net],
                ['Taxe de séjour (sur place)', $taxe],
                ['Total', $total],
                ['Acompte (en ligne)', $acompte],
            ],
            'detail' => $detail,
            'reservable' => true,
        ];
    }

    page([
        'saisie' => $saisie,
        'jour' => $jour,
        'resultat' => $resultat,
    ]);
});

Flight::route('POST /reserver', function (): void {
    $saisie = demande();
    $jour = jourDuFormulaire();
    $db = Base::ouvrir();
    $transactionOuverte = false;

    try {
        // Prendre le verrou avant de relire les données et vérifier la disponibilité.
        $db->exec('BEGIN IMMEDIATE');
        $transactionOuverte = true;

        $stmt = $db->prepare('SELECT capacite, prix_base FROM bungalow WHERE id = :id');
        $stmt->execute([':id' => $saisie['id_bungalow']]);
        $bungalow = $stmt->fetch();

        $validation = new ValidationSejour();
        $erreurs = $validation->validerDates($saisie['arrivee'], $saisie['depart'], $jour);
        if ($bungalow === false) {
            $erreurs[] = 'Le bungalow sélectionné est introuvable.';
        } else {
            $erreurs = array_merge($erreurs, $validation->validerCapacite(
                $saisie['adultes'], $saisie['enfants'], (int) $bungalow['capacite']
            ));
        }

        $arriveeDate = Dates::lire($saisie['arrivee']);
        $departDate = Dates::lire($saisie['depart']);
        if ($arriveeDate !== null && $departDate !== null && $departDate > $arriveeDate) {
            $nombreNuits = Dates::ecartJours($saisie['arrivee'], $saisie['depart']);
            $erreurs = array_merge($erreurs, $validation->validerDureeEtAdultes(
                $saisie['adultes'], $nombreNuits
            ));
            if ($erreurs === []) {
                $minimumNuits = (new Tarification())->nuitsMinimum($saisie['arrivee'], $saisie['depart']);
                if ($nombreNuits < $minimumNuits) {
                    $erreurs[] = "Ce séjour doit durer au moins {$minimumNuits} nuits selon la saison.";
                }
            }
        }

        if ($erreurs === []) {
            $erreurs = array_merge($erreurs, (new Disponibilite($db))->verifier(
                $saisie['id_bungalow'], $saisie['arrivee'], $saisie['depart']
            ));
        }

        if ($erreurs !== []) {
            $db->exec('ROLLBACK');
            $transactionOuverte = false;
            page([
                'saisie' => $saisie,
                'jour' => $jour,
                'resultat' => ['erreurs' => $erreurs],
            ]);
            return;
        }

        $tarification = new Tarification();
        $nuits = Dates::nuits($saisie['arrivee'], $saisie['depart']);
        $nombreNuits = count($nuits);
        $sousTotal = 0;
        foreach ($nuits as $nuit) {
            $sousTotal += $tarification->prixNuit((int) $bungalow['prix_base'], $nuit);
        }

        $tauxDuree = $tarification->remiseLongueDuree($nombreNuits);
        $tauxFidelite = $tarification->remiseFidelite(
            $db,
            $saisie['email'],
            $saisie['arrivee'],
            $saisie['depart'],
            $jour
        );
        $remise = $tarification->calculerRemise($sousTotal, $tauxDuree, $tauxFidelite);
        $net = $sousTotal - $remise['montant'];
        $taxe = $tarification->taxeSejour($nombreNuits, $saisie['adultes']);
        $verse = $tarification->acompte($net, $saisie['arrivee'], $jour);

        $insert = $db->prepare(
            "INSERT INTO reservation
                (id_bungalow, nom_client, email, arrivee, depart, adultes, enfants,
                 statut, net, taxe, verse, cree_le)
             VALUES
                (:id_bungalow, :nom_client, :email, :arrivee, :depart, :adultes, :enfants,
                 'CONFIRMEE', :net, :taxe, :verse, :cree_le)"
        );
        $insert->execute([
            ':id_bungalow' => $saisie['id_bungalow'],
            ':nom_client' => $saisie['nom_client'],
            ':email' => $saisie['email'],
            ':arrivee' => $saisie['arrivee'],
            ':depart' => $saisie['depart'],
            ':adultes' => $saisie['adultes'],
            ':enfants' => $saisie['enfants'],
            ':net' => $net,
            ':taxe' => $taxe,
            ':verse' => $verse,
            ':cree_le' => $jour,
        ]);

        $idReservation = (int) $db->lastInsertId();
        $db->exec('COMMIT');
        $transactionOuverte = false;
    } catch (Throwable $exception) {
        if ($transactionOuverte) {
            $db->exec('ROLLBACK');
        }
        page([
            'saisie' => $saisie,
            'jour' => $jour,
            'message' => ['type' => 'erreur', 'texte' => 'La réservation a échoué ; aucune réservation n’a été enregistrée.'],
        ]);
        return;
    }

    $texte = "Réservation n°{$idReservation} confirmée. {$remise['libelle']} : "
        . number_format($remise['montant'], 0, ',', ' ') . ' Ar ; net : '
        . number_format($net, 0, ',', ' ') . ' Ar ; taxe sur place : '
        . number_format($taxe, 0, ',', ' ') . ' Ar ; acompte versé : '
        . number_format($verse, 0, ',', ' ') . ' Ar.';
    page(['jour' => $jour, 'message' => ['type' => 'ok', 'texte' => $texte]]);
});

Flight::route('POST /annuler/@id', function (string $id): void {
    if (!ctype_digit($id) || (int) $id < 1) {
        page(['message' => ['type' => 'erreur', 'texte' => 'Identifiant de réservation invalide.']]);
        return;
    }
    $id = (int) $id;

    $db = Base::ouvrir();
    $jour = jourDuFormulaire();
    $stmt = $db->prepare('SELECT * FROM reservation WHERE id = :id');
    $stmt->execute(['id' => $id]);
    $reservation = $stmt->fetch();

    if ($reservation === false) {
        page(['jour' => $jour, 'message' => ['type' => 'erreur', 'texte' => 'Réservation inconnue.']]);
        return;
    }

    if ($reservation['statut'] !== 'CONFIRMEE') {
        page(['jour' => $jour, 'message' => ['type' => 'erreur', 'texte' => 'Cette réservation est déjà annulée.']]);
        return;
    }

    if (Dates::lire($jour) === null) {
        page(['jour' => $jour, 'message' => ['type' => 'erreur', 'texte' => 'La date d’annulation est invalide.']]);
        return;
    }

    if ($jour >= $reservation['depart']) {
        page(['jour' => $jour, 'message' => ['type' => 'erreur', 'texte' => 'Impossible d’annuler : le séjour est terminé.']]);
        return;
    }

    $joursAvantArrivee = Dates::ecartJours($jour, $reservation['arrivee']);
    $hauteSaison = (new Tarification())->coefficientSaison($reservation['arrivee']) === 150;
    $montants = (new AnnulationService())->calculerSelonDelai(
        (int) $reservation['net'],
        (int) $reservation['verse'],
        $joursAvantArrivee,
        $hauteSaison
    );

    $update = $db->prepare(
        "UPDATE reservation
         SET statut = 'ANNULEE', penalite = :penalite, remboursement = :remboursement, annulee_le = :annulee_le
         WHERE id = :id AND statut = 'CONFIRMEE'"
    );
    $update->execute([
        ':penalite' => $montants['penalite'],
        ':remboursement' => $montants['remboursement'],
        ':annulee_le' => $jour,
        ':id' => $id,
    ]);

    if ($update->rowCount() !== 1) {
        page(['jour' => $jour, 'message' => ['type' => 'erreur', 'texte' => 'La réservation a déjà été annulée.']]);
        return;
    }

    $texte = 'Réservation annulée. Pénalité : ' . number_format($montants['penalite'], 0, ',', ' ')
        . ' Ar ; remboursement : ' . number_format($montants['remboursement'], 0, ',', ' ')
        . ' Ar ; reste dû : ' . number_format($montants['reste_du'], 0, ',', ' ') . ' Ar.';
    page(['jour' => $jour, 'message' => ['type' => 'ok', 'texte' => $texte]]);
});

Flight::start();
