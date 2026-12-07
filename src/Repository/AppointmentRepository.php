<?php
namespace PRS\Repository;

use PRS\Database;

/** Piekļuve tabulai Pieraksti. */
class AppointmentRepository
{
    public function insert(array $a): int
    {
        Database::run(
            "INSERT INTO Pieraksti (pacients_id, arsts_id, pakalpojums_id, laiks_id, vizites_sakums, vizites_beigas,
                                    kabinets_id, statuss, piezimes, izveidoja_lietotajs_id, izveidots)
             VALUES (?, ?, ?, ?, ?, ?, ?, 'aktivs', ?, ?, NOW())",
            [$a['pacients_id'], $a['arsts_id'], $a['pakalpojums_id'], $a['laiks_id'], $a['vizites_sakums'],
             $a['vizites_beigas'], $a['kabinets_id'], $a['piezimes'], $a['izveidoja_lietotajs_id']]
        );
        return Database::lastId();
    }

    /** Pacienta aktīvie pieraksti, kas pārklājas ar intervālu (PPS: bez pārklāšanās). */
    public function patientOverlapCount(int $patientId, string $start, string $end): int
    {
        return (int) Database::scalar(
            "SELECT COUNT(*) FROM Pieraksti WHERE pacients_id = ? AND statuss = 'aktivs' AND vizites_sakums < ? AND vizites_beigas > ?",
            [$patientId, $end, $start]
        );
    }

    public function lock(int $id): ?array
    {
        return Database::one('SELECT * FROM Pieraksti WHERE id = ? FOR UPDATE', [$id]);
    }

    public function cancel(int $id, ?string $reason, int $userId): int
    {
        return Database::run(
            "UPDATE Pieraksti SET statuss = 'atcelts', laiks_id = NULL, atcelsanas_iemesls = ?, atcelsanas_laiks = NOW(), atcelsa_lietotajs_id = ?
             WHERE id = ? AND statuss = 'aktivs'",
            [$reason, $userId, $id]
        );
    }

    /** Pierakstu saraksts (PPA P3.6): viena pacienta vai visi (administrators). */
    public function list(?int $patientId, int $limit = 50): array
    {
        $sql = "SELECT p.id, p.pacients_id, p.vizites_sakums, p.vizites_beigas, p.statuss, p.piezimes, p.atcelsanas_iemesls,
                       a.vards AS arsta_vards, a.uzvards AS arsta_uzvards, pk.nosaukums AS pakalpojums, k.nosaukums AS kabinets,
                       pc.vards AS pac_vards, pc.uzvards AS pac_uzvards
                FROM Pieraksti p
                JOIN Arsti a ON a.id = p.arsts_id
                JOIN Pakalpojumi pk ON pk.id = p.pakalpojums_id
                JOIN Kabineti k ON k.id = p.kabinets_id
                JOIN Pacienti pc ON pc.id = p.pacients_id";
        $params = [];
        if ($patientId !== null) {
            $sql .= ' WHERE p.pacients_id = ?';
            $params[] = $patientId;
        }
        $sql .= ' ORDER BY p.vizites_sakums DESC LIMIT ' . (int) $limit;
        return Database::all($sql, $params);
    }

    public function details(int $id): ?array
    {
        return Database::one(
            "SELECT p.id, p.vizites_sakums, p.vizites_beigas, p.statuss, p.piezimes,
                    a.vards AS arsta_vards, a.uzvards AS arsta_uzvards, pk.nosaukums AS pakalpojums, k.nosaukums AS kabinets
             FROM Pieraksti p
             JOIN Arsti a ON a.id = p.arsts_id
             JOIN Pakalpojumi pk ON pk.id = p.pakalpojums_id
             JOIN Kabineti k ON k.id = p.kabinets_id
             WHERE p.id = ?",
            [$id]
        );
    }
}
