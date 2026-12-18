<?php
declare(strict_types=1);

namespace Bungalows;

final class AnnulationService
{
    /** Retourne le taux R13 hors haute saison, selon les jours avant l'arrivée. */
    public function tauxPenalite(int $joursAvantArrivee): int
    {
        if ($joursAvantArrivee >= 14) {
            return 0;
        }

        if ($joursAvantArrivee >= 7) {
            return 30;
        }

        if ($joursAvantArrivee >= 2) {
            return 70;
        }

        return 100;
    }

    /** Applique les paliers R13 hors haute saison et calcule les montants dus. */
    public function calculerSelonDelai(int $net, int $verse, int $joursAvantArrivee): array
    {
        return $this->calculer(
            $net,
            $verse,
            $this->tauxPenalite($joursAvantArrivee)
        );
    }

    /**
     * Calcule les montants d'annulation à partir du taux déterminé par les règles
     * de délai. La sélection des seuils (R14) reste à la charge de l'appelant.
     *
     * @return array{penalite:int, remboursement:int, reste_du:int}
     */
    public function calculer(int $net, int $verse, int $tauxPourcent): array
    {
        if ($net < 0 || $verse < 0) {
            throw new \InvalidArgumentException('Le net et le montant versé doivent être positifs ou nuls.');
        }

        if ($tauxPourcent < 0 || $tauxPourcent > 100) {
            throw new \InvalidArgumentException('Le taux de pénalité doit être compris entre 0 et 100.');
        }

        // Arrondi entier au plus proche, les demis vers le haut.
        $penalite = intdiv($net * $tauxPourcent + 50, 100);

        return [
            'penalite' => $penalite,
            'remboursement' => max(0, $verse - $penalite),
            'reste_du' => max(0, $penalite - $verse),
        ];
    }
}
