<?php

declare(strict_types=1);

namespace NesraVomigarbi\EinbuergerungstestDeutschland;

use InvalidArgumentException;

/**
 * Official Einbürgerungstest / Leben in Deutschland question catalogue (460 questions) and Destatis naturalisation statistics 2025 as CSV.
 * Dataset DOI: 10.5281/zenodo.24777935. License: CC BY 4.0.
 */
final class Dataset
{
    public const VERSION = '1.0.0';
    public const DOI = '10.5281/zenodo.24777935';
    public const CONCEPT_DOI = '10.5281/zenodo.24777934';
    public const HOMEPAGE = 'https://einbuergerungstest-pruefung.de/en/';
    public const QUESTIONS_TABLE = 'einbuergerungstest_fragen_offiziell';
    public const TABLES = ['antraege_verfahren_einbuergerungen_2025_laender', 'bevoelkerung_auslaender_einbuergerungen_1961_2025', 'einbuergerungen_2025_alter_geschlecht', 'einbuergerungen_2025_aufenthaltsdauer', 'einbuergerungen_2025_bundesland_staatsangehoerigkeit_geschlecht', 'einbuergerungen_2025_rechtsgrund', 'einbuergerungen_bundeslaender_2021_2025', 'einbuergerungen_staatsangehoerigkeit_2021_2025', 'einbuergerungstest_fakten', 'einbuergerungstest_fragen_offiziell', 'einbuergerungstest_fragenkatalog_uebersicht', 'lid_test_ergebnisse_2009_2025', 'quellen', 'verfahrenserledigungen_2025_laender_art'];

    /** @var array<string, list<array<string, string>>> */
    private static array $cache = [];

    public static function dataDir(): string
    {
        return dirname(__DIR__) . '/data';
    }

    public static function rawCsv(string $name): string
    {
        $name = preg_replace('/\.csv$/', '', $name);
        if (!in_array($name, self::TABLES, true)) {
            throw new InvalidArgumentException("unknown table: $name");
        }
        return (string) file_get_contents(self::dataDir() . "/$name.csv");
    }

    /** @return list<array<string, string>> */
    public static function table(string $name): array
    {
        $name = (string) preg_replace('/\.csv$/', '', $name);
        if (!isset(self::$cache[$name])) {
            self::rawCsv($name);
            $fh = fopen(self::dataDir() . "/$name.csv", 'r');
            $header = fgetcsv($fh, null, ',', '"', '');
            $rows = [];
            while (($r = fgetcsv($fh, null, ',', '"', '')) !== false) {
                if ($r === [null]) {
                    continue;
                }
                $rows[] = array_combine($header, array_pad(array_map('strval', $r), count($header), ''));
            }
            fclose($fh);
            self::$cache[$name] = $rows;
        }
        return self::$cache[$name];
    }

    /** @return list<array<string, string>> */
    public static function questions(?string $bundesland = null): array
    {
        $rows = self::table(self::QUESTIONS_TABLE);
        if ($bundesland === null) {
            return $rows;
        }
        $key = mb_strtolower(trim($bundesland));
        if (in_array($key, ['bundesweit', 'allgemein', 'i'], true)) {
            return array_values(array_filter($rows, fn ($r) => $r['teil'] === 'I'));
        }
        $sel = array_values(array_filter($rows, fn ($r) => mb_strtolower($r['bundesland']) === $key));
        if ($sel === []) {
            throw new InvalidArgumentException("unknown Bundesland: $bundesland");
        }
        return $sel;
    }

    /** @return array<string, string>|null */
    public static function question(string $frageId): ?array
    {
        foreach (self::table(self::QUESTIONS_TABLE) as $r) {
            if ($r['frage_id'] === $frageId) {
                return $r;
            }
        }
        return null;
    }

    /** @return list<string> */
    public static function bundeslaender(): array
    {
        $l = array_values(array_unique(array_filter(array_column(self::table(self::QUESTIONS_TABLE), 'bundesland'))));
        sort($l);
        return $l;
    }
}
