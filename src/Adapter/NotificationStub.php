<?php
namespace PRS\Adapter;

/**
 * SMS/e-pasta adaptera imitācija (PPA: MailAdapter, SmsAdapter).
 * Prototipā paziņojumi netiek sūtīti, bet tiek ierakstīti žurnāla datnē logs/pazinojumi.log.
 */
class NotificationStub
{
    public static function send(string $type, string $recipient, string $text): void
    {
        $dir = dirname(__DIR__, 2) . '/logs';
        if (!is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }
        $line = sprintf("[%s] %s -> %s: %s\n", date('Y-m-d H:i:s'), $type, $recipient, $text);
        @file_put_contents($dir . '/pazinojumi.log', $line, FILE_APPEND | LOCK_EX);
    }
}
