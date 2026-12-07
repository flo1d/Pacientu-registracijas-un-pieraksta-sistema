<?php
namespace PRS;

/** Sistēmas parametri no tabulas Parametri (PPA C1.1, PPS 1. tabula). */
class Config
{
    private static ?array $cache = null;

    private const DEFAULTS = [
        'min_laiks_pirms_pieraksta_h' => 2,
        'atcelsanas_termins_h' => 24,
        'planosanas_dienas' => 90,
        'atgadinajuma_h' => 24,
    ];

    public static function get(string $name): int
    {
        if (self::$cache === null) {
            self::$cache = [];
            foreach (Database::all('SELECT nosaukums, vertiba FROM Parametri') as $r) {
                self::$cache[$r['nosaukums']] = (int) $r['vertiba'];
            }
        }
        return self::$cache[$name] ?? self::DEFAULTS[$name];
    }
}
