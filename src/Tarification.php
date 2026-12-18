<?php
declare(strict_types=1);

namespace Bungalows;

use PDO;

final class Tarification
{
    /**
     * Retourne le coefficient de saison (en %) pour une nuit donnée (R5) :
     * - 150 : haute saison (15 juillet au 15 septembre, 15 décembre au 5 janvier)
     * - 120 : moyenne saison (1er mai au 14 juillet, 16 septembre au 30 novembre)
     * - 100 : basse saison (le reste)
     */
    public function coefficientSaison(string $nuit): int
    {
        $mmjj = substr($nuit, 5);

        if (($mmjj >= '07-15' && $mmjj <= '09-15') || $mmjj >= '12-15' || $mmjj <= '01-05') {
            return 150;
        }

        if (($mmjj >= '05-01' && $mmjj <= '07-14') || ($mmjj >= '09-16' && $mmjj <= '11-30')) {
            return 120;
        }

        return 100;
    }

    /**
     * Retourne le coefficient week-end (R6) : 120 % le vendredi et le samedi,
     * 100 % les autres jours. La date reçue est celle du soir de la nuit.
     */
    public function coefficientWeekend(string $nuit): int
    {
        $jourSemaine = (int) (new \DateTimeImmutable($nuit))->format('N');

        return ($jourSemaine === 5 || $jourSemaine === 6) ? 120 : 100;
    }

    /** Calcule le prix d'une nuit en multipliant les coefficients saison et week-end. */
    public function prixNuit(int $prixBase, string $nuit): int
    {
        $coefficientSaison = $this->coefficientSaison($nuit);
        $coefficientWeekend = $this->coefficientWeekend($nuit);

        return intdiv(
            $prixBase * $coefficientSaison * $coefficientWeekend + 5000,
            10000
        );
    }

    /**
     * Retourne le minimum de nuits requis pour le séjour (R7).
     * La nuit de départ est exclue, comme dans Dates::nuits().
     */
    public function nuitsMinimum(string $arrivee, string $depart): int
    {
        $hauteSaison = false;

        foreach (Dates::nuits($arrivee, $depart) as $nuit) {
            $mmjj = substr($nuit, 5);

            // Période spéciale du 24 décembre au 1er janvier inclus.
            if ($mmjj >= '12-24' || $mmjj <= '01-01') {
                return 5;
            }

            if ($this->coefficientSaison($nuit) === 150) {
                $hauteSaison = true;
            }
        }

        return $hauteSaison ? 3 : 1;
    }

    /**
     * Retourne le pourcentage de remise de longue durée (R8) :
     * - 15 % à partir de 14 nuits
     * - 10 % à partir de 7 nuits
     * - 0 % sinon
     */
    public function remiseLongueDuree(int $nombreNuits): int
    {
        if ($nombreNuits >= 14) {
            return 15;
        }

        if ($nombreNuits >= 7) {
            return 10;
        }

        return 0;
    }

    /**
     * Retourne le pourcentage de remise de fidélité (R9) :
     * - 8 % à partir de 5 séjours terminés
     * - 5 % à partir de 2 séjours terminés
     * - 0 % si au moins une nuit du séjour est en haute saison (150 %),
     *   ou si le client a moins de 2 séjours terminés.
     */
    public function remiseFidelite(
        PDO $db,
        string $email,
        string $arrivee,
        string $depart,
        string $dateDuJour
    ): int {
        $emailNormalise = strtolower(trim($email));
        if ($emailNormalise === '') {
            return 0;
        }

        foreach (Dates::nuits($arrivee, $depart) as $nuit) {
            if ($this->coefficientSaison($nuit) === 150) {
                return 0;
            }
        }

        $sql = <<<'SQL'
            SELECT COUNT(*)
            FROM reservation
            WHERE statut = 'CONFIRMEE'
              AND depart <= :jour
              AND LOWER(TRIM(email)) = :email
        SQL;

        $stmt = $db->prepare($sql);
        $stmt->execute([
            ':jour' => $dateDuJour,
            ':email' => $emailNormalise,
        ]);

        $sejoursTermines = (int) $stmt->fetchColumn();

        if ($sejoursTermines >= 5) {
            return 8;
        }

        if ($sejoursTermines >= 2) {
            return 5;
        }

        return 0;
    }

    /**
     * Applique le non-cumul des remises (R10) et calcule le montant arrondi à l'ariary le plus proche.
     * En cas d'égalité de pourcentage, la remise de longue durée est retenue.
     *
     * @return array{libelle: string, pourcentage: int, montant: int}
     */
    public function calculerRemise(int $sousTotal, int $tauxDuree, int $tauxFidelite): array
    {
        if ($tauxDuree === 0 && $tauxFidelite === 0) {
            return [
                'libelle' => 'Aucune remise',
                'pourcentage' => 0,
                'montant' => 0,
            ];
        }

        if ($tauxDuree >= $tauxFidelite) {
            $libelle = 'Remise longue durée';
            $pourcentage = $tauxDuree;
        } else {
            $libelle = 'Remise de fidélité';
            $pourcentage = $tauxFidelite;
        }

        return [
            'libelle' => $libelle,
            'pourcentage' => $pourcentage,
            'montant' => intdiv($sousTotal * $pourcentage + 50, 100),
        ];
    }

    /**
     * Calcule la taxe de séjour (R11) : 2 000 Ar par adulte et par nuit,
     * plafonnée aux 7 premières nuits (enfants exonérés).
     */
    public function taxeSejour(int $nombreNuits, int $adultes): int
    {
        return min($nombreNuits, 7) * $adultes * 2000;
    }

    /**
     * Calcule l'acompte payé en ligne (R12) :
     * - si l'arrivée est dans moins de 7 jours par rapport à $dateDuJour, le net entier est exigé
     * - sinon 30 % du net arrondi au millier d'ariary supérieur, sans dépasser le net.
     */
    public function acompte(int $net, string $arrivee, string $dateDuJour): int
    {
        if (Dates::ecartJours($dateDuJour, $arrivee) < 7) {
            return $net;
        }

        $acompte = intdiv(30 * $net + 99999, 100000) * 1000;

        return min($net, $acompte);
    }
}
