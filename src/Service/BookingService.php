<?php
namespace PRS\Service;

use PRS\Adapter\NotificationStub;
use PRS\Config;
use PRS\ConflictException;
use PRS\Database;
use PRS\Repository\AppointmentRepository;
use PRS\Repository\CatalogRepository;
use PRS\Repository\SlotRepository;
use PRS\Validator;

/** P3.1, P3.3, P3.5, P3.6: pieraksta izveide, atcelšana un apskate (PPA BookingService). */
class BookingService
{
    private AppointmentRepository $appointments;
    private SlotRepository $slots;
    private CatalogRepository $catalog;

    public function __construct()
    {
        $this->appointments = new AppointmentRepository();
        $this->slots = new SlotRepository();
        $this->catalog = new CatalogRepository();
    }

    public function listServices(): array
    {
        return $this->catalog->activeServices();
    }

    public function listDoctors(int $serviceId): array
    {
        $earliest = date('Y-m-d H:i:s', time() + Config::get('min_laiks_pirms_pieraksta_h') * 3600);
        return $this->catalog->doctorsForService($serviceId, $earliest);
    }

    /**
     * P3.3 Pieraksta izveide. Konkurences kontrole: laiks tiek bloķēts (SELECT … FOR UPDATE) un
     * pārbaudīts transakcijā; UNIQUE (laiks_id) nodrošina, ka laiku nevar iegūt divi lietotāji.
     * @return array izveidotā pieraksta dati apstiprinājumam
     */
    public function create(int $patientId, int $userId, ?int $slotId, int $serviceId, ?string $notes): array
    {
        $notes = $notes === null ? null : trim($notes);
        if ($slotId === null || $slotId <= 0) {
            throw new ConflictException('Izvēlieties brīvu laiku.', 422);
        }
        if ($serviceId <= 0) {
            throw new ConflictException('Izvēlieties pakalpojumu.', 422);
        }
        if ($e = Validator::maxLength($notes, 250, 'Piezīmes')) {
            throw new ConflictException($e, 422);
        }
        $patient = $this->catalog->patient($patientId);
        if (!$patient) {
            throw new ConflictException('Pacients nav atrasts.', 404);
        }
        $service = $this->catalog->service($serviceId);
        if (!$service || $service['statuss'] !== 'aktivs') {
            throw new ConflictException('Pakalpojums nav pieejams.', 422);
        }

        $pdo = Database::pdo();
        $pdo->beginTransaction();
        try {
            $slot = $this->slots->lockSlot($slotId);
            if (!$slot || $slot['statuss'] !== 'brivs') {
                throw new ConflictException('Izvēlētais laiks jau ir aizņemts. Lūdzu, izvēlieties citu laiku.', 409);
            }
            if (!$this->catalog->doctorProvidesService((int) $slot['arsts_id'], $serviceId)) {
                throw new ConflictException('Izvēlētais ārsts nesniedz šo pakalpojumu.', 422);
            }
            $earliest = date('Y-m-d H:i:s', time() + Config::get('min_laiks_pirms_pieraksta_h') * 3600);
            if ($slot['sakums'] <= $earliest) {
                throw new ConflictException('Laiks ir pārāk tuvu – pierakstu var izveidot vismaz ' . Config::get('min_laiks_pirms_pieraksta_h') . ' stundas pirms vizītes.', 409);
            }
            $start = $slot['sakums'];
            $end = date('Y-m-d H:i:s', strtotime($start) + (int) $service['ilgums_min'] * 60);
            if (strtotime($end) > strtotime($slot['beigas'])) {
                throw new ConflictException('Laiks ir īsāks par pakalpojuma ilgumu.', 409);
            }
            if ($this->appointments->patientOverlapCount($patientId, $start, $end) > 0) {
                throw new ConflictException('Jums jau ir aktīvs pieraksts, kas pārklājas ar šo laiku.', 409);
            }
            if (!$this->slots->markTaken($slotId)) {
                throw new ConflictException('Izvēlētais laiks jau ir aizņemts. Lūdzu, izvēlieties citu laiku.', 409);
            }
            $id = $this->appointments->insert([
                'pacients_id' => $patientId,
                'arsts_id' => (int) $slot['arsts_id'],
                'pakalpojums_id' => $serviceId,
                'laiks_id' => $slotId,
                'vizites_sakums' => $start,
                'vizites_beigas' => $end,
                'kabinets_id' => (int) $slot['kabinets_id'],
                'piezimes' => $notes === '' ? null : $notes,
                'izveidoja_lietotajs_id' => $userId,
            ]);
            $pdo->commit();
        } catch (\PDOException $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            if ($e->getCode() === '23000') { // UNIQUE pārkāpums – laiku jau paņēmis cits
                throw new ConflictException('Izvēlētais laiks jau ir aizņemts. Lūdzu, izvēlieties citu laiku.', 409);
            }
            throw $e;
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            throw $e;
        }

        $details = $this->appointments->details($id);
        NotificationStub::send('izveide', $patient['epasts'], sprintf(
            'Pieraksts apstiprināts: %s, %s %s, %s, kab. %s.',
            $details['pakalpojums'], $details['arsta_vards'], $details['arsta_uzvards'], $details['vizites_sakums'], $details['kabinets']
        ));
        return $details;
    }

    /**
     * P3.5 Pieraksta atcelšana. Pacients drīkst atcelt tikai savu pierakstu un tikai līdz termiņam;
     * administrators atceļ ar obligātu iemeslu.
     */
    public function cancel(int $appointmentId, string $role, ?int $actorPatientId, int $actorUserId, ?string $reason): void
    {
        $reason = $reason === null ? null : trim($reason);
        $pdo = Database::pdo();
        $pdo->beginTransaction();
        try {
            $a = $this->appointments->lock($appointmentId);
            if (!$a) {
                throw new ConflictException('Pieraksts nav atrasts.', 404);
            }
            if ($role === 'pacients') {
                if ($actorPatientId === null || (int) $a['pacients_id'] !== $actorPatientId) {
                    throw new ConflictException('Piekļuve liegta: šis pieraksts nepieder jums.', 403);
                }
            } elseif ($role !== 'administrators') {
                throw new ConflictException('Piekļuve liegta.', 403);
            }
            if ($a['statuss'] !== 'aktivs') {
                throw new ConflictException('Pieraksts jau nav aktīvs.', 409);
            }
            if ($role === 'pacients') {
                $hours = Config::get('atcelsanas_termins_h');
                if (strtotime($a['vizites_sakums']) - time() < $hours * 3600) {
                    throw new ConflictException("Pierakstu var atcelt ne vēlāk kā {$hours} stundas pirms vizītes. Lūdzu, sazinieties ar reģistratūru.", 409);
                }
            } else {
                if ($e = Validator::required($reason, 'Atcelšanas iemesls')) {
                    throw new ConflictException($e, 422);
                }
                if ($e = Validator::maxLength($reason, 250, 'Atcelšanas iemesls')) {
                    throw new ConflictException($e, 422);
                }
            }
            $this->appointments->cancel($appointmentId, $reason === '' ? null : $reason, $actorUserId);
            if ($a['laiks_id'] !== null) {
                $this->slots->markFree((int) $a['laiks_id']); // laiks atkal pieejams citiem
            }
            $pdo->commit();
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            throw $e;
        }

        $patient = $this->catalog->patient((int) $a['pacients_id']);
        NotificationStub::send('atcelsana', $patient['epasts'] ?? '-', 'Pieraksts uz ' . $a['vizites_sakums'] . ' ir atcelts.');
    }

    /** P3.6 Pierakstu saraksts: viena pacienta (pacients) vai visi (administrators). */
    public function list(?int $patientId): array
    {
        return $this->appointments->list($patientId);
    }
}
