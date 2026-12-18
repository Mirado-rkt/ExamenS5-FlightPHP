<?php

namespace Bungalows;

final class ValidationSejour
{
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