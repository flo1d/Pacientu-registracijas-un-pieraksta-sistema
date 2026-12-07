<?php
namespace PRS\Repository;

use PRS\Database;

/** Lasīšanas piekļuve ārstiem, pakalpojumiem un kabinetiem (P2.1–P2.3 prototipā – dati no seed). */
class CatalogRepository
{
    public function activeServices(): array
    {
        return Database::all("SELECT id, nosaukums, ilgums_min FROM Pakalpojumi WHERE statuss = 'aktivs' ORDER BY nosaukums");
    }

    public function service(int $id): ?array
    {
        return Database::one('SELECT id, nosaukums, ilgums_min, statuss FROM Pakalpojumi WHERE id = ?', [$id]);
    }

    /** Aktīvie ārsti, kas sniedz pakalpojumu, ar tuvāko brīvo laiku (ja tāds ir). */
    public function doctorsForService(int $serviceId, string $earliest): array
    {
        return Database::all(
            "SELECT a.id, a.vards, a.uzvards, s.nosaukums AS specialitate,
                    (SELECT MIN(l.sakums) FROM Laiki l WHERE l.arsts_id = a.id AND l.statuss = 'brivs' AND l.sakums > ?) AS tuvakais
             FROM Arsti a
             JOIN ArstaPakalpojumi ap ON ap.arsts_id = a.id
             JOIN Specialitates s ON s.id = a.specialitate_id
             WHERE ap.pakalpojums_id = ? AND a.statuss = 'aktivs'
             ORDER BY a.uzvards",
            [$earliest, $serviceId]
        );
    }

    public function doctor(int $id): ?array
    {
        return Database::one("SELECT id, vards, uzvards, statuss FROM Arsti WHERE id = ?", [$id]);
    }

    public function activeDoctors(): array
    {
        return Database::all("SELECT id, vards, uzvards, kabinets_id FROM Arsti WHERE statuss = 'aktivs' ORDER BY uzvards");
    }

    public function doctorProvidesService(int $doctorId, int $serviceId): bool
    {
        return (bool) Database::scalar('SELECT 1 FROM ArstaPakalpojumi WHERE arsts_id = ? AND pakalpojums_id = ?', [$doctorId, $serviceId]);
    }

    public function rooms(): array
    {
        return Database::all('SELECT id, nosaukums FROM Kabineti ORDER BY nosaukums');
    }

    public function roomExists(int $id): bool
    {
        return (bool) Database::scalar('SELECT 1 FROM Kabineti WHERE id = ?', [$id]);
    }

    public function patient(int $id): ?array
    {
        return Database::one(
            'SELECT p.id, p.vards, p.uzvards, p.lietotajs_id, p.pazinojumu_kanals, l.epasts
             FROM Pacienti p JOIN Lietotaji l ON l.id = p.lietotajs_id WHERE p.id = ?',
            [$id]
        );
    }
}
