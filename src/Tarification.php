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
}
