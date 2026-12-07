<?php
namespace PRS\Repository;

use PRS\Database;

/** Piekļuve tabulai Grafiki. */
class ScheduleRepository
{
    public function insert(array $g): int
    {
        Database::run(
            'INSERT INTO Grafiki (arsts_id, kabinets_id, datums_no, datums_lidz, nedelas_dienas, laiks_no, laiks_lidz,
                                  intervals_min, partraukums_no, partraukums_lidz, statuss, izveidots)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, \'aktivs\', NOW())',
            [$g['arsts_id'], $g['kabinets_id'], $g['datums_no'], $g['datums_lidz'], $g['nedelas_dienas'],
             $g['laiks_no'], $g['laiks_lidz'], $g['intervals_min'], $g['partraukums_no'], $g['partraukums_lidz']]
        );
        return Database::lastId();
    }

    public function all(): array
    {
        return Database::all(
            "SELECT g.id, a.vards, a.uzvards, k.nosaukums AS kabinets, g.datums_no, g.datums_lidz, g.laiks_no, g.laiks_lidz,
                    g.intervals_min, g.partraukums_no, g.partraukums_lidz,
                    (SELECT COUNT(*) FROM Laiki l WHERE l.grafiks_id = g.id) AS laiku_skaits,
                    (SELECT COUNT(*) FROM Laiki l WHERE l.grafiks_id = g.id AND l.statuss = 'brivs') AS brivi
             FROM Grafiki g
             JOIN Arsti a ON a.id = g.arsts_id
             JOIN Kabineti k ON k.id = g.kabinets_id
             ORDER BY g.id DESC LIMIT 50"
        );
    }
}
