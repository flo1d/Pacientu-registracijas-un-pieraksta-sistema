<?php
namespace PRS;

/** Ievades datu pārbaude (PPA C1). Visas metodes atgriež kļūdas tekstu vai null, ja dati ir derīgi. */
class Validator
{
    public static function required($value, string $label): ?string
    {
        if ($value === null || trim((string) $value) === '') {
            return "Lauks „{$label}” ir obligāts.";
        }
        return null;
    }

    public static function date(?string $value, string $label): ?string
    {
        $d = \DateTime::createFromFormat('Y-m-d', (string) $value);
        if (!$d || $d->format('Y-m-d') !== $value) {
            return "Lauks „{$label}” nav derīgs datums (gggg-mm-dd).";
        }
        return null;
    }

    public static function time(?string $value, string $label): ?string
    {
        if (!preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', (string) $value)) {
            return "Lauks „{$label}” nav derīgs laiks (hh:mm).";
        }
        return null;
    }

    /** Intervāls / ilgums: vesels skaitlis 5–120 ar soli 5 (PPS). */
    public static function interval($value, string $label): ?string
    {
        if (!preg_match('/^\d+$/', (string) $value)) {
            return "Lauks „{$label}” jābūt veselam skaitlim no 5 līdz 120 ar soli 5.";
        }
        $n = (int) $value;
        if ($n < 5 || $n > 120 || $n % 5 !== 0) {
            return "Lauks „{$label}” jābūt veselam skaitlim no 5 līdz 120 ar soli 5.";
        }
        return null;
    }

    public static function maxLength(?string $value, int $max, string $label): ?string
    {
        if (self::length((string) $value) > $max) {
            return "Lauks „{$label}” nedrīkst būt garāks par {$max} simboliem.";
        }
        return null;
    }

    /** Simbolu skaits UTF-8 tekstā (darbojas arī bez mbstring paplašinājuma). */
    private static function length(string $s): int
    {
        return function_exists('mb_strlen') ? mb_strlen($s, 'UTF-8') : (int) preg_match_all('/./us', $s);
    }
}
