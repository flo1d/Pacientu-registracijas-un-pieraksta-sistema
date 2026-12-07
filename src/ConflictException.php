<?php
namespace PRS;

/**
 * Izņēmums biznesa noteikumu pārkāpumiem (konflikts, nederīga ievade, piekļuve liegta).
 * $status: 409 konflikts / noteikuma pārkāpums, 422 nederīga ievade, 403 piekļuve liegta, 404 nav atrasts.
 */
class ConflictException extends \RuntimeException
{
    public int $status;
    /** @var string[] */
    public array $details;

    public function __construct(string $message, int $status = 409, array $details = [])
    {
        parent::__construct($message);
        $this->status = $status;
        $this->details = $details;
    }
}
