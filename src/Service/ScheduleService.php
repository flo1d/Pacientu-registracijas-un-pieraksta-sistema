<?php
namespace PRS\Service;

use PRS\ConflictException;
use PRS\Database;
use PRS\Repository\CatalogRepository;
use PRS\Repository\ScheduleRepository;
use PRS\Repository\SlotRepository;
use PRS\Validator;

/** P2.4 Ārsta darba grafika izveide: saglabā grafiku un izveido no tā brīvos laikus (PPA ScheduleService). */
class ScheduleService
{
    private ScheduleRepository $schedules;
    private SlotRepository $slots;
    private CatalogRepository $catalog;

    public function __construct()
    {
        $this->schedules = new ScheduleRepository();
        $this->slots = new SlotRepository();
        $this->catalog = new CatalogRepository();
    }

    /**
     * @param array $in arsts_id, kabinets_id, datums_no, datums_lidz, laiks_no, laiks_lidz, intervals_min,
     *                  partraukums_no, partraukums_lidz, nedelas_dienas (masīvs 1–7, tukšs = visas dienas)
     * @return int izveidoto laiku skaits
     */
    public function create(array $in): int
    {
        $g = $this->validate($in);

        $pdo = Database::pdo();
        $pdo->beginTransaction();
        try {
            $generated = $this->generateSlots($g);
            if (count($generated) === 0) {
                throw new ConflictException('Grafiks nesatur nevienu laiku (pārbaudiet datumus, nedēļas dienas un laiku).', 422);
            }

            // Pārklāšanās pārbaude pirms saglabāšanas (viss vienā transakcijā)
            $conflicts = [];
            foreach ($generated as [$start, $end]) {
                if ($this->slots->doctorOverlap($g['arsts_id'], $start, $end)) {
                    $conflicts[] = "Ārstam jau ir grafiks laikā " . substr($start, 0, 16) . '–' . substr($end, 11, 5) . '.';
                } elseif ($this->slots->roomOverlap($g['kabinets_id'], $g['arsts_id'], $start, $end)) {
                    $conflicts[] = "Kabinets šajā laikā jau ir aizņemts (" . substr($start, 0, 16) . '–' . substr($end, 11, 5) . ').';
                }
            }
            if ($conflicts) {
                $isRoom = str_starts_with($conflicts[0], 'Kabinets');
                $msg = $isRoom
                    ? 'Grafiks nav saglabāts: kabinets pārklājas ar cita ārsta grafiku.'
                    : 'Grafiks nav saglabāts: grafiks pārklājas ar ārsta esošo grafiku.';
                throw new ConflictException($msg, 409, array_slice($conflicts, 0, 5));
            }

            $scheduleId = $this->schedules->insert($g);
            foreach ($generated as [$start, $end]) {
                $this->slots->insert($scheduleId, $g['arsts_id'], $g['kabinets_id'], $start, $end);
            }
            $pdo->commit();
            return count($generated);
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    /** Ievades pārbaude (PPS P2.4); atgriež normalizētus datus vai izmet ConflictException(422). */
    private function validate(array $in): array
    {
        $errors = [];
        $get = fn($k) => isset($in[$k]) ? trim((string) $in[$k]) : '';

        foreach ([
            'arsts_id' => 'Ārsts', 'kabinets_id' => 'Kabinets', 'datums_no' => 'Datums no', 'datums_lidz' => 'Datums līdz',
            'laiks_no' => 'Darba laika sākums', 'laiks_lidz' => 'Darba laika beigas', 'intervals_min' => 'Pieņemšanas intervāls (min)',
        ] as $k => $label) {
            if ($e = Validator::required($get($k), $label)) {
                $errors[] = $e;
            }
        }
        if ($errors) {
            throw new ConflictException('Lūdzu, aizpildiet obligātos laukus.', 422, $errors);
        }

        if ($e = Validator::date($get('datums_no'), 'Datums no')) $errors[] = $e;
        if ($e = Validator::date($get('datums_lidz'), 'Datums līdz')) $errors[] = $e;
        if ($e = Validator::time($get('laiks_no'), 'Darba laika sākums')) $errors[] = $e;
        if ($e = Validator::time($get('laiks_lidz'), 'Darba laika beigas')) $errors[] = $e;
        if ($e = Validator::interval($get('intervals_min'), 'Pieņemšanas intervāls')) $errors[] = $e;
        if ($errors) {
            throw new ConflictException('Ievadīti nederīgi dati.', 422, $errors);
        }

        $today = date('Y-m-d');
        if ($get('datums_no') < $today) $errors[] = 'Datums no nedrīkst būt pagātnē.';
        if ($get('datums_lidz') < $get('datums_no')) $errors[] = 'Datums līdz nedrīkst būt agrāk par datumu no.';
        if ($get('laiks_lidz') <= $get('laiks_no')) $errors[] = 'Darba laika beigām jābūt vēlāk par darba laika sākumu.';

        $bNo = $get('partraukums_no');
        $bLidz = $get('partraukums_lidz');
        if (($bNo === '') !== ($bLidz === '')) {
            $errors[] = 'Pārtraukumam jānorāda gan sākums, gan beigas.';
        } elseif ($bNo !== '') {
            if ($e = Validator::time($bNo, 'Pārtraukuma sākums')) $errors[] = $e;
            if ($e = Validator::time($bLidz, 'Pārtraukuma beigas')) $errors[] = $e;
            if (!$errors && ($bLidz <= $bNo || $bNo < $get('laiks_no') || $bLidz > $get('laiks_lidz'))) {
                $errors[] = 'Pārtraukumam jābūt darba laika robežās un beigām vēlāk par sākumu.';
            }
        }

        $doctor = $this->catalog->doctor((int) $get('arsts_id'));
        if (!$doctor || $doctor['statuss'] !== 'aktivs') $errors[] = 'Izvēlētais ārsts nav atrasts vai nav aktīvs.';
        if (!$this->catalog->roomExists((int) $get('kabinets_id'))) $errors[] = 'Izvēlētais kabinets nav atrasts.';

        if ($errors) {
            throw new ConflictException('Ievadīti nederīgi dati.', 422, $errors);
        }

        $days = [];
        foreach ((array) ($in['nedelas_dienas'] ?? []) as $d) {
            $d = (int) $d;
            if ($d >= 1 && $d <= 7) $days[] = $d;
        }
        $days = array_values(array_unique($days));
        sort($days);

        return [
            'arsts_id' => (int) $get('arsts_id'),
            'kabinets_id' => (int) $get('kabinets_id'),
            'datums_no' => $get('datums_no'),
            'datums_lidz' => $get('datums_lidz'),
            'nedelas_dienas' => $days ? implode(',', $days) : null,
            'laiks_no' => $get('laiks_no') . ':00',
            'laiks_lidz' => $get('laiks_lidz') . ':00',
            'intervals_min' => (int) $get('intervals_min'),
            'partraukums_no' => $bNo !== '' ? $bNo . ':00' : null,
            'partraukums_lidz' => $bLidz !== '' ? $bLidz . ':00' : null,
        ];
    }

    /** Ģenerē laiku sarakstu [[sakums, beigas], …] no grafika parametriem. */
    private function generateSlots(array $g): array
    {
        $out = [];
        $days = $g['nedelas_dienas'] ? array_map('intval', explode(',', $g['nedelas_dienas'])) : [1, 2, 3, 4, 5, 6, 7];
        $now = date('Y-m-d H:i:s');
        $step = $g['intervals_min'] * 60;

        for ($d = new \DateTime($g['datums_no']); $d->format('Y-m-d') <= $g['datums_lidz']; $d->modify('+1 day')) {
            if (!in_array((int) $d->format('N'), $days, true)) {
                continue;
            }
            $date = $d->format('Y-m-d');
            $t = strtotime("$date {$g['laiks_no']}");
            $dayEnd = strtotime("$date {$g['laiks_lidz']}");
            $bS = $g['partraukums_no'] ? strtotime("$date {$g['partraukums_no']}") : null;
            $bE = $g['partraukums_lidz'] ? strtotime("$date {$g['partraukums_lidz']}") : null;

            for (; $t + $step <= $dayEnd; $t += $step) {
                $end = $t + $step;
                if ($bS !== null && $t < $bE && $end > $bS) {
                    continue; // laiks pārklājas ar pārtraukumu
                }
                $start = date('Y-m-d H:i:s', $t);
                if ($start <= $now) {
                    continue; // pagātnes laiki netiek veidoti
                }
                $out[] = [$start, date('Y-m-d H:i:s', $end)];
            }
        }
        return $out;
    }

    public function all(): array
    {
        return $this->schedules->all();
    }
}
