<?php
namespace PRS\Service;

use PRS\Config;
use PRS\ConflictException;
use PRS\Repository\CatalogRepository;
use PRS\Repository\SlotRepository;
use PRS\Validator;

/** P3.2 Brīvo laiku apskate (PPA SlotService::freeSlots). */
class SlotService
{
    private SlotRepository $slots;
    private CatalogRepository $catalog;

    public function __construct()
    {
        $this->slots = new SlotRepository();
        $this->catalog = new CatalogRepository();
    }

    /**
     * Brīvie laiki izvēlētajam ārstam un datumam.
     * Netiek rādīti laiki, kas ir tuvāk par minimālo termiņu (parametrs) vai īsāki par pakalpojuma ilgumu.
     */
    public function freeSlots(int $doctorId, int $serviceId, string $date): array
    {
        if ($e = Validator::date($date, 'Datums')) {
            throw new ConflictException($e, 422);
        }
        if ($date < date('Y-m-d')) {
            throw new ConflictException('Datumam jābūt nākotnē (šodien vai vēlāk).', 422);
        }
        $maxDays = Config::get('planosanas_dienas');
        if ($date > date('Y-m-d', strtotime("+{$maxDays} days"))) {
            throw new ConflictException("Pierakstīties var ne vairāk kā {$maxDays} dienas uz priekšu.", 422);
        }
        $service = $this->catalog->service($serviceId);
        if (!$service || $service['statuss'] !== 'aktivs') {
            throw new ConflictException('Pakalpojums nav pieejams.', 422);
        }
        if (!$this->catalog->doctorProvidesService($doctorId, $serviceId)) {
            throw new ConflictException('Izvēlētais ārsts nesniedz šo pakalpojumu.', 422);
        }
        $earliest = date('Y-m-d H:i:s', time() + Config::get('min_laiks_pirms_pieraksta_h') * 3600);
        $next = date('Y-m-d', strtotime($date . ' +1 day'));
        return $this->slots->freeSlots($doctorId, "$date 00:00:00", "$next 00:00:00", $earliest, (int) $service['ilgums_min']);
    }
}
