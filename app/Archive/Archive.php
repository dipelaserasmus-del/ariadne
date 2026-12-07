<?php

namespace App\Archive;

use PDO;
use Throwable;

/**
 * The archive folder (config archive.root, the host's ARCHIVE_DIR mounted read-only): one package per year, in a
 * folder named by the year. Folders that are not a four-digit year (a «.2019.partial» being written by ΘΗΣΕΑΣ, the
 * archive's own index.html) are ignored. A year folder that cannot be read, or is of a format this application does
 * not know, is listed as a problem, never guessed.
 */
final class Archive
{
    public static function root(): string
    {
        return rtrim((string) config('archive.root'), '/');
    }

    /**
     * @return array{years: array<int, Package>, problems: array<int, string>, ready: bool}
     */
    public static function scan(): array
    {
        $root = self::root();
        $years = [];
        $problems = [];
        if (! is_dir($root) || ! is_readable($root)) {
            return ['years' => [], 'problems' => [], 'ready' => false];
        }
        foreach (scandir($root) ?: [] as $name) {
            if (! preg_match('/^\d{4}$/', $name) || ! is_dir("$root/$name")) {
                continue;
            }
            $year = (int) $name;
            $problem = self::problem("$root/$name");
            if ($problem !== null) {
                $problems[$year] = $problem;

                continue;
            }
            $years[$year] = new Package($year, "$root/$name");
        }
        krsort($years);
        krsort($problems);

        return ['years' => $years, 'problems' => $problems, 'ready' => true];
    }

    public static function year(int $year): ?Package
    {
        return self::scan()['years'][$year] ?? null;
    }

    /** Why a year folder cannot be read (null: it can), without reading its files */
    public static function problem(string $dir): ?string
    {
        if (is_link($dir)) {
            return 'Ο φάκελος είναι σύνδεσμος (symlink), όχι πακέτο.';
        }
        if (! is_file("$dir/year.sqlite")) {
            return 'Λείπει το year.sqlite: δεν είναι πακέτο έτους.';
        }
        try {
            $db = PackageChecker::open("$dir/year.sqlite");
            $format = (int) $db->query('PRAGMA user_version')->fetchColumn();
            if (! in_array($format, Format::READS, true)) {
                return "Μορφή πακέτου $format: χρειάζεται νεότερη έκδοση της ΑΡΙΑΔΝΗΣ για να διαβαστεί.";
            }
            $year = $db->query("SELECT value FROM package WHERE key = 'year'")->fetchColumn();
            if ((int) $year !== (int) basename($dir)) {
                return 'Το πακέτο λέει έτος '.$year.', ο φάκελος '.basename($dir).'.';
            }
        } catch (Throwable $e) {
            return 'Το year.sqlite δεν διαβάζεται: '.$e->getMessage();
        }

        return null;
    }

    /** The office's name, from the newest package (every page's heading) */
    public static function organization(array $years): ?string
    {
        foreach ($years as $p) {
            if ($name = $p->organization()) {
                return $name;
            }
        }

        return null;
    }
}
