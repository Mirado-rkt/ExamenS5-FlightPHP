<?php
declare(strict_types=1);

namespace Bungalows;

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
}
