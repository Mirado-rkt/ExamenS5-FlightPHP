<?php
declare(strict_types=1);

namespace Bungalows;

final class AnnulationService
{
    /** Retourne le taux selon le délai et la saison de la nuit d'arrivée (R13/R14). */
    public function tauxPenalite(int $joursAvantArrivee, bool $hauteSaison = false): int
    {
        $seuilSansPenalite = $hauteSaison ? 28 : 14;
        $seuilTrentePourcent = $hauteSaison ? 14 : 7;
        $seuilSoixanteDixPourcent = $hauteSaison ? 4 : 2;

        if ($joursAvantArrivee >= $seuilSansPenalite) {
            return 0;
        }

        if ($joursAvantArrivee >= $seuilTrentePourcent) {
            return 30;
        }

        if ($joursAvantArrivee >= $seuilSoixanteDixPourcent) {
            return 70;
        }

        return 100;
    }

    /** Applique les paliers R13/R14 et calcule les montants dus. */
    public function calculerSelonDelai(
        int $net,
        int $verse,
        int $joursAvantArrivee,
        bool $hauteSaison = false
    ): array
    {
        return $this->calculer(
            $net,
            $verse,
            $this->tauxPenalite($joursAvantArrivee, $hauteSaison)
        );
    }

    /**
     * Calcule les montants d'annulation à partir du taux déterminé par les règles
     * de délai et de la saison de la nuit d'arrivée.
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
