<?php

namespace App\Archive;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * AR03 (owner, 2026-12-07): the archive and its **second copy** checked, every file of every year, on a schedule and
 * when the system operator asks (`ariadne:check-copies`, ./ariadne.sh check-copies). Once a year has left ΘΗΣΕΑΣ the
 * archive is its only copy: the second copy, on another disk, is the safety copy, so both are read in full and
 * compared. Read-only: only the result is written, in the application's own storage (storage/app/checks).
 *
 * For each year: the archive's package checked (PackageChecker, full); the copy's year present, the same package
 * (its SHA256SUMS identical to the archive's), and checked in full too. A year only in the copy is a problem as well
 * (the archive may have lost it).
 */
final class CopyCheck
{
    private const DIR = 'checks';

    public function __construct(private PackageChecker $checker) {}

    public static function copyRoot(): ?string
    {
        $root = rtrim((string) config('archive.copy_root'), '/');

        return $root !== '' ? $root : null;
    }

    /**
     * @return array{started_at: string, finished_at: string, ok: bool, copy: ?string, copy_ready: bool,
     *     years: array<int, array{archive: string, copy: string, problems: list<string>}>, problems: list<string>}
     */
    public function run(bool $quick = false): array
    {
        $started = CarbonImmutable::now();
        $this->write('running.json', ['started_at' => $started->toIso8601String()]);
        try {
            $result = $this->check($quick);
        } finally {
            @unlink(self::path('running.json'));
        }
        $result['started_at'] = $started->toIso8601String();
        $result['finished_at'] = CarbonImmutable::now()->toIso8601String();
        $result['quick'] = $quick;
        $this->write('last.json', $result);
        if (! $quick) {
            // review of AR03: the schedule and the warning go by full checks; a quick one (sizes only) never stands in
            $this->write('last-full.json', $result);
        }
        $history = self::read('history.json') ?? [];
        array_unshift($history, ['finished_at' => $result['finished_at'], 'ok' => $result['ok'], 'quick' => $quick]);
        $this->write('history.json', array_slice($history, 0, 24));
        if (! $result['ok']) {
            $this->notify($result);
        }

        return $result;
    }

    private function check(bool $quick): array
    {
        $root = Archive::root();
        $copy = self::copyRoot();
        $problems = [];
        $years = [];
        $scan = Archive::scan();
        if (! $scan['ready']) {
            return ['ok' => false, 'copy' => $copy, 'copy_ready' => false, 'years' => [], 'problems' => ["Ο φάκελος του αρχείου ($root) δεν βρίσκεται."]];
        }
        $copyReady = $copy !== null && is_dir($copy) && is_readable($copy);
        if ($copy === null) {
            $problems[] = 'Δεν έχει οριστεί δεύτερο αντίγραφο του αρχείου (ARCHIVE_COPY_DIR).';
        } elseif (! $copyReady) {
            $problems[] = "Ο φάκελος του δεύτερου αντιγράφου ($copy) δεν βρίσκεται.";
        }

        foreach (array_keys($scan['years'] + $scan['problems']) as $year) {
            $entry = ['archive' => 'ok', 'copy' => $copyReady ? 'ok' : 'none', 'problems' => []];
            if (isset($scan['problems'][$year])) {
                $entry['archive'] = 'failed';
                $entry['problems'][] = 'Αρχείο: '.$scan['problems'][$year];
            } else {
                $r = $this->checker->check("$root/$year", ! $quick);
                if (! $r['ok']) {
                    $entry['archive'] = 'failed';
                    foreach (array_slice($r['problems'], 0, 10) as $p) {
                        $entry['problems'][] = 'Αρχείο: '.$p;
                    }
                }
            }
            if ($copyReady) {
                $this->checkCopy("$root/$year", "$copy/$year", $quick, $entry);
            }
            $years[$year] = $entry;
        }
        if ($copyReady) {
            foreach (scandir($copy) ?: [] as $name) {
                if (preg_match('/^\d{4}$/', $name) && is_dir("$copy/$name") && ! isset($years[(int) $name])) {
                    // review of AR03: the copy is what the year would be put back from: checked too
                    $entry = ['archive' => 'missing', 'copy' => 'ok', 'problems' => ["Το $name υπάρχει μόνο στο δεύτερο αντίγραφο: λείπει από το αρχείο."]];
                    $r = $this->checker->check("$copy/$name", ! $quick);
                    if (! $r['ok']) {
                        $entry['copy'] = 'failed';
                        foreach (array_slice($r['problems'], 0, 10) as $p) {
                            $entry['problems'][] = 'Δεύτερο αντίγραφο: '.$p;
                        }
                    }
                    $years[(int) $name] = $entry;
                }
            }
        }
        krsort($years);
        $ok = $problems === [] && ! array_filter($years, fn ($y) => $y['problems'] !== []);

        return ['ok' => $ok, 'copy' => $copy, 'copy_ready' => $copyReady, 'years' => $years, 'problems' => $problems];
    }

    private function checkCopy(string $archive, string $copy, bool $quick, array &$entry): void
    {
        if (! is_dir($copy)) {
            $entry['copy'] = 'missing';
            $entry['problems'][] = 'Δεύτερο αντίγραφο: το έτος λείπει.';

            return;
        }
        $mine = @file_get_contents("$archive/SHA256SUMS");
        $theirs = @file_get_contents("$copy/SHA256SUMS");
        if ($mine !== false && $theirs !== false && $mine !== $theirs) {
            $entry['copy'] = 'different';
            $entry['problems'][] = 'Δεύτερο αντίγραφο: είναι άλλο πακέτο από του αρχείου (παλαιότερο ή νεότερο): αντιγράψτε το έτος ξανά.';

            return;
        }
        $r = $this->checker->check($copy, ! $quick);
        if (! $r['ok']) {
            $entry['copy'] = 'failed';
            foreach (array_slice($r['problems'], 0, 10) as $p) {
                $entry['problems'][] = 'Δεύτερο αντίγραφο: '.$p;
            }
        }
    }

    /**
     * Whether the scheduled check should run now: the last one older than ARCHIVE_CHECK_DAYS (default 7), in the
     * evening or at night (ARCHIVE_CHECK_FROM to ARCHIVE_CHECK_TO, default 20:00–07:00) so the office's disk is not
     * busy during work; at any hour once it is twice as late (a server switched off at night).
     */
    public static function due(?CarbonImmutable $now = null): bool
    {
        $now ??= CarbonImmutable::now();
        if (self::running() !== null) {
            return false;
        }
        $last = self::lastFull();
        $days = max(1, (int) config('archive.check_days', 7));
        if ($last !== null) {
            $age = CarbonImmutable::parse($last['finished_at'])->diffInHours($now, true);
            if ($age < $days * 24) {
                return false;
            }
            if ($age >= 2 * $days * 24) {
                return true;
            }
        } else {
            // review of AR03: never checked in full: from the first time the schedule asked, a server never on at
            // night is checked during the day once it is twice as late
            $since = self::read('since.json')['since'] ?? null;
            if ($since === null) {
                (new self(new PackageChecker))->write('since.json', ['since' => $now->toIso8601String()]);
            } elseif (CarbonImmutable::parse($since)->diffInHours($now, true) >= 2 * $days * 24) {
                return true;
            }
        }
        $from = (int) config('archive.check_from', 20);
        $to = (int) config('archive.check_to', 7);
        $h = (int) $now->format('G');

        return $from <= $to ? ($h >= $from && $h < $to) : ($h >= $from || $h < $to);
    }

    /** @return array<string, mixed>|null the last finished check */
    public static function last(): ?array
    {
        return self::read('last.json');
    }

    /** @return array<string, mixed>|null the last full check (every file read: the one the schedule and the warning go by) */
    public static function lastFull(): ?array
    {
        return self::read('last-full.json');
    }

    /** @return array{started_at: string}|null a check running now (null after a day: one cut off by a restart) */
    public static function running(): ?array
    {
        $r = self::read('running.json');
        if ($r === null || CarbonImmutable::parse($r['started_at'])->diffInHours(CarbonImmutable::now(), true) > 24) {
            return null;
        }

        return $r;
    }

    /** @return list<array{finished_at: string, ok: bool, quick: bool}> */
    public static function history(): array
    {
        return self::read('history.json') ?? [];
    }

    /** The warning every page shows (null: none): the last check found problems, or none for too long */
    public static function warning(): ?string
    {
        $last = self::last();
        $full = self::lastFull();
        $days = max(1, (int) config('archive.check_days', 7));
        // review of AR03: a quick check never clears what a full one found (it does not read the contents)
        if (($last !== null && ! $last['ok']) || ($full !== null && ! $full['ok'])) {
            return 'Ο τελευταίος έλεγχος του αρχείου βρήκε προβλήματα.';
        }
        if ($full === null || CarbonImmutable::parse($full['finished_at'])->diffInDays(CarbonImmutable::now(), true) > 3 * $days) {
            return 'Το αρχείο δεν έχει ελεγχθεί πρόσφατα.';
        }

        return null;
    }

    private function notify(array $result): void
    {
        $to = array_values(array_filter(array_map('trim', explode(',', (string) config('archive.notify')))));
        if ($to === []) {
            return;
        }
        $lines = array_merge($result['problems'], ...array_map(fn ($y, $e) => array_map(fn ($p) => "$y: $p", $e['problems']), array_keys($result['years']), $result['years']));
        try {
            Mail::raw("Ο έλεγχος του αρχείου των παλαιών ετών (ΑΡΙΑΔΝΗ) βρήκε προβλήματα:\n\n- ".implode("\n- ", array_slice($lines, 0, 50))
                ."\n\nΔείτε τη σελίδα «Κατάσταση» της ΑΡΙΑΔΝΗΣ και το εγχειρίδιο του διαχειριστή (Keep the archive safe).",
                fn ($m) => $m->to($to)->subject('ΑΡΙΑΔΝΗ: ο έλεγχος του αρχείου βρήκε προβλήματα'));
        } catch (Throwable $e) {
            Log::error('ΑΡΙΑΔΝΗ: the check e-mail was not sent', ['error' => $e->getMessage()]);
        }
    }

    private static function path(string $name): string
    {
        return rtrim((string) (config('archive.checks_dir') ?: storage_path('app/'.self::DIR)), '/').'/'.$name;
    }

    private static function read(string $name): ?array
    {
        $data = json_decode((string) @file_get_contents(self::path($name)), true);

        return is_array($data) ? $data : null;
    }

    private function write(string $name, array $data): void
    {
        @mkdir(dirname(self::path($name)), 0775, true);
        file_put_contents(self::path($name).'.tmp', json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
        rename(self::path($name).'.tmp', self::path($name));
    }
}
