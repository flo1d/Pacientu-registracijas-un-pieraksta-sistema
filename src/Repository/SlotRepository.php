<?php
namespace PRS\Repository;

use PRS\Database;

/** Piekļuve tabulai Laiki (brīvie laiki). */
class SlotRepository
{
    public function insert(int $scheduleId, int $doctorId, int $roomId, string $start, string $end): void
    {
        Database::run(
            "INSERT INTO Laiki (grafiks_id, arsts_id, kabinets_id, sakums, beigas, statuss) VALUES (?, ?, ?, ?, ?, 'brivs')",
            [$scheduleId, $doctorId, $roomId, $start, $end]
        );
    }

    /** Vai ārstam jau ir laiks, kas pārklājas ar [start, end)? (PPA P2.4) */
    public function doctorOverlap(int $doctorId, string $start, string $end): ?array
    {
        return Database::one(
            'SELECT sakums, beigas FROM Laiki WHERE arsts_id = ? AND sakums < ? AND beigas > ? LIMIT 1',
            [$doctorId, $end, $start]
        );
    }

    /** Vai kabinetu jau izmanto cits ārsts šajā laikā? */
    public function roomOverlap(int $roomId, int $doctorId, string $start, string $end): ?array
    {
        return Database::one(
            'SELECT sakums, beigas FROM Laiki WHERE kabinets_id = ? AND arsts_id <> ? AND sakums < ? AND beigas > ? LIMIT 1',
            [$roomId, $doctorId, $end, $start]
        );
    }

    /** Brīvie laiki ārstam dienā, kas ir vēlāk par $earliest un pietiekami gari pakalpojumam (PPA P3.2). */
    public function freeSlots(int $doctorId, string $dayStart, string $dayEnd, string $earliest, int $minutes): array
    {
        return Database::all(
            "SELECT l.id, l.sakums, l.beigas, k.nosaukums AS kabinets
             FROM Laiki l JOIN Kabineti k ON k.id = l.kabinets_id
             WHERE l.arsts_id = ? AND l.statuss = 'brivs' AND l.sakums >= ? AND l.sakums < ? AND l.sakums > ?
               AND TIMESTAMPDIFF(MINUTE, l.sakums, l.beigas) >= ?
             ORDER BY l.sakums",
            [$doctorId, $dayStart, $dayEnd, $earliest, $minutes]
        );
    }

    /** Bloķē ierakstu transakcijas laikā (konkurences kontrole, PPA P3.3). */
    public function lockSlot(int $id): ?array
    {
        return Database::one('SELECT id, arsts_id, kabinets_id, sakums, beigas, statuss FROM Laiki WHERE id = ? FOR UPDATE', [$id]);
    }

    public function markTaken(int $id): bool
    {
        return Database::run("UPDATE Laiki SET statuss = 'aiznemts' WHERE id = ? AND statuss = 'brivs'", [$id]) === 1;
    }

    public function markFree(int $id): void
    {
        Database::run("UPDATE Laiki SET statuss = 'brivs' WHERE id = ?", [$id]);
    }
}
