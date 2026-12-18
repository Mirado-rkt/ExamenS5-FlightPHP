<?php
declare(strict_types=1);

namespace Bungalows;

use PDO;

final class Disponibilite
{
    public function __construct(private PDO $db)
    {
    }

    /**
     * Vérifie la disponibilité du bungalow sur [arrivee, depart[ (nuits d'arrivée incluse à départ exclu).
     * Retourne la liste des messages de refus (vide si disponible).
     */
    public function verifier(
        int $idBungalow,
        string $arrivee,
        string $depart,
        ?int $ignorerReservationId = null
    ): array {
        $erreurs = [];

        $sql = <<<'SQL'
            SELECT COUNT(*)
            FROM reservation
            WHERE id_bungalow = :id_bungalow
              AND statut = 'CONFIRMEE'
              AND arrivee < :depart
              AND depart > :arrivee
              AND (:ignorer_id IS NULL OR id != :ignorer_id)
        SQL;

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            ':id_bungalow' => $idBungalow,
            ':arrivee' => $arrivee,
            ':depart' => $depart,
            ':ignorer_id' => $ignorerReservationId,
        ]);

        if ((int) $stmt->fetchColumn() > 0) {
            $erreurs[] = 'Le bungalow est déjà réservé sur cette période.';
        }

        $sqlFermeture = <<<'SQL'
            SELECT COUNT(*)
            FROM fermeture
            WHERE id_bungalow = :id_bungalow
              AND debut < :depart
              AND fin > :arrivee
        SQL;

        $stmt = $this->db->prepare($sqlFermeture);
        $stmt->execute([
            ':id_bungalow' => $idBungalow,
            ':arrivee' => $arrivee,
            ':depart' => $depart,
        ]);

        if ((int) $stmt->fetchColumn() > 0) {
            $erreurs[] = 'Le bungalow est fermé sur cette période.';
        }

        return $erreurs;
    }
}
