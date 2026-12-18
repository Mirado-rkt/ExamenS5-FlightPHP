<?php

namespace Bungalows;

final class ValidationSejour
{
    /**
     * Vérifie que le nombre de voyageurs ne dépasse pas la capacité du bungalow.
     * Retourne une liste vide si la capacité est respectée.
     */
    public function validerCapacite(int $adultes, int $enfants, int $capacite): array
    {
        $erreurs = [];

        if ($adultes + $enfants > $capacite) {
            $erreurs[] = "Le nombre de voyageurs dépasse la capacité du bungalow ({$capacite} places).";
        }

        return $erreurs;
    }

    /**
     * Vérifie la durée maximale du séjour et la présence d'au moins un adulte.
     * Retourne une liste vide si les deux règles sont respectées.
     */
    public function validerDureeEtAdultes(int $adultes, int $nombreNuits): array
    {
        $erreurs = [];

        if ($nombreNuits > 30) {
            $erreurs[] = 'Un séjour ne peut pas dépasser 30 nuits.';
        }

        if ($adultes < 1) {
            $erreurs[] = 'Le séjour doit comprendre au moins un adulte.';
        }

        return $erreurs;
    }

    public function validerDates(
        string $arrivee,
        string $depart,
        string $dateDuJour
    ): array {
        $erreurs = [];

        if (!$this->estDateValide($arrivee)) {
            $erreurs[] = "La date d'arrivée doit être une vraie date au format AAAA-MM-JJ.";
        }

        if (!$this->estDateValide($depart)) {
            $erreurs[] = "La date de départ doit être une vraie date au format AAAA-MM-JJ.";
        }

        if (!$this->estDateValide($dateDuJour)) {
            $erreurs[] = "La date du jour simulée est invalide.";
        }

        // Ne pas comparer les dates tant qu'elles ne sont pas valides.
        if ($erreurs !== []) {
            return $erreurs;
        }

        if ($arrivee < $dateDuJour) {
            $erreurs[] = "La date d'arrivée ne peut pas être dans le passé.";
        }

        if ($depart <= $arrivee) {
            $erreurs[] = "La date de départ doit être après la date d'arrivée.";
        }

        return $erreurs;
    }

    private function estDateValide(string $date): bool
    {
        $objet = \DateTimeImmutable::createFromFormat('!Y-m-d', $date);
        $erreurs = \DateTimeImmutable::getLastErrors();

        return $objet !== false
            && ($erreurs === false || (
                    $erreurs['warning_count'] === 0
                    && $erreurs['error_count'] === 0
                ))
            && $objet->format('Y-m-d') === $date;
    }
}
