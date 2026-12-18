<?php
declare(strict_types=1);

/**
 * Démonstration R15 : sans verrou, deux contrôles préalables autorisent un doublon ;
 * avec BEGIN IMMEDIATE, la seconde connexion est refusée pendant la transaction active.
 * Utilise un fichier SQLite temporaire, sans modifier data/bungalows.sqlite.
 */
function connexion(string $fichier): PDO
{
    $db = new PDO('sqlite:' . $fichier);
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $db->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    $db->exec('PRAGMA busy_timeout = 0');
    return $db;
}

function preparerBase(PDO $db): void
{
    $db->exec('DROP TABLE IF EXISTS reservation');
    $db->exec(<<<'SQL'
        CREATE TABLE reservation (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            id_bungalow INTEGER NOT NULL,
            arrivee TEXT NOT NULL,
            depart TEXT NOT NULL,
            statut TEXT NOT NULL
        )
    SQL);
}

function estDisponible(PDO $db, int $bungalow, string $arrivee, string $depart): bool
{
    $stmt = $db->prepare(<<<'SQL'
        SELECT COUNT(*)
        FROM reservation
        WHERE id_bungalow = :id
          AND statut = 'CONFIRMEE'
          AND arrivee < :depart
          AND depart > :arrivee
    SQL);
    $stmt->execute([':id' => $bungalow, ':arrivee' => $arrivee, ':depart' => $depart]);
    return (int) $stmt->fetchColumn() === 0;
}

function inserer(PDO $db, int $bungalow, string $arrivee, string $depart): void
{
    $stmt = $db->prepare(
        "INSERT INTO reservation (id_bungalow, arrivee, depart, statut) VALUES (?, ?, ?, 'CONFIRMEE')"
    );
    $stmt->execute([$bungalow, $arrivee, $depart]);
}

$fichier = tempnam(sys_get_temp_dir(), 'flightphp-concurrence-');
if ($fichier === false) {
    fwrite(STDERR, "Impossible de créer la base temporaire.\n");
    exit(1);
}

$db1 = null;
$db2 = null;
try {
    $db1 = connexion($fichier);
    $db2 = connexion($fichier);
    preparerBase($db1);

    $bungalow = 1;
    $arrivee = '2027-02-10';
    $depart = '2027-02-13';

    echo "CAS A — sans verrou\n";
    $controleClientA = estDisponible($db1, $bungalow, $arrivee, $depart);
    $controleClientB = estDisponible($db2, $bungalow, $arrivee, $depart);
    echo 'Client A vérifie : ' . ($controleClientA ? 'libre' : 'occupé') . "\n";
    echo 'Client B vérifie avant insertion de A : ' . ($controleClientB ? 'libre' : 'occupé') . "\n";
    if ($controleClientA) {
        inserer($db1, $bungalow, $arrivee, $depart);
    }
    if ($controleClientB) {
        inserer($db2, $bungalow, $arrivee, $depart);
    }
    $doublons = (int) $db1->query('SELECT COUNT(*) FROM reservation')->fetchColumn();
    echo "Réservations identiques enregistrées : {$doublons}\n\n";

    echo "CAS B — BEGIN IMMEDIATE\n";
    preparerBase($db1);
    $db1->exec('BEGIN IMMEDIATE');
    try {
        if (!estDisponible($db1, $bungalow, $arrivee, $depart)) {
            throw new RuntimeException('Le bungalow est déjà occupé.');
        }
        inserer($db1, $bungalow, $arrivee, $depart);
        echo "Client A : contrôle et insertion effectués, transaction encore ouverte.\n";

        try {
            // Simule la seconde demande pendant que A détient encore le verrou.
            $db2->exec('BEGIN IMMEDIATE');
            if (!estDisponible($db2, $bungalow, $arrivee, $depart)) {
                $db2->exec('ROLLBACK');
                echo "Client B : refusé, le séjour est occupé.\n";
            } else {
                inserer($db2, $bungalow, $arrivee, $depart);
                $db2->exec('COMMIT');
                echo "ERREUR : le client B a été accepté.\n";
            }
        } catch (PDOException $e) {
            if ($db2->inTransaction()) {
                $db2->exec('ROLLBACK');
            }
            echo "Client B : refusé pendant la transaction de A (verrou SQLite actif).\n";
        }

        $db1->exec('COMMIT');
    } catch (Throwable $e) {
        if ($db1->inTransaction()) {
            $db1->exec('ROLLBACK');
        }
        throw $e;
    }

    $final = (int) $db1->query('SELECT COUNT(*) FROM reservation')->fetchColumn();
    echo "Réservations identiques après protection : {$final}\n";
} catch (Throwable $e) {
    fwrite(STDERR, 'Échec de la démonstration : ' . $e->getMessage() . "\n");
    exitCode:
    exit(1);
} finally {
    $db1 = null;
    $db2 = null;
    if (is_file($fichier)) {
        unlink($fichier);
    }
}