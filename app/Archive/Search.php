<?php

namespace App\Archive;

/**
 * Search in every year of the archive (or one, or the years asked for): words in the register fields (every word must be found, as the start
 * of a word; accents, capitals and final ς do not matter: Format::fold), a protocol number, dates, a folder. Each
 * year is its own SQLite file: the search runs in each and the results are merged, newest first.
 */
final class Search
{
    /** Results kept from each year before merging (a narrower search finds the rest) */
    public const PER_YEAR = 2000;

    public const PAGE = 50;

    /**
     * @param  array<int, Package>  $packages
     * @param  array{q?: ?string, year?: ?int, from?: ?string, to?: ?string, folder?: ?string, years?: ?string}  $c
     * @return array{rows: list<array<string, mixed>>, total: int, capped: bool}
     */
    public static function run(array $packages, array $c): array
    {
        $n = self::criteria($c);
        if ($n === null) {
            return ['rows' => [], 'total' => 0, 'capped' => false];
        }

        $rows = [];
        $capped = false;
        foreach ($packages as $year => $p) {
            $cond = self::conditions($n, $year);
            if ($cond === null) {
                continue;
            }
            [$where, $bind] = $cond;
            $found = $p->rows('SELECT p.number, p.date, p.folder, p.subject, COALESCE(p.in_authority, p.out_to) AS from_to,
                    (SELECT COUNT(*) FROM attachments a WHERE a.number = p.number AND a.deleted_at IS NULL) AS files
                FROM protocols p WHERE '.$where.' ORDER BY p.date DESC, p.number DESC LIMIT '.(self::PER_YEAR + 1), $bind);
            if (count($found) > self::PER_YEAR) {
                $capped = true;
                array_pop($found);
            }
            foreach ($found as $r) {
                $rows[] = ['year' => $year] + $r;
            }
        }
        usort($rows, fn ($a, $b) => [$b['date'] ?? '', $b['year'], $b['number']] <=> [$a['date'] ?? '', $a['year'], $a['number']]);

        return ['rows' => $rows, 'total' => count($rows), 'capped' => $capped];
    }

    /**
     * AR05: how many protocols the same search finds in each year, for ΘΗΣΕΑΣ's box under its own results. One
     * COUNT(*) per year: no attachments, no order, no PER_YEAR cap. Years with none are left out. Past the time budget
     * (seconds, checked before each year) it stops and says complete=false: ΘΗΣΕΑΣ then shows no box.
     *
     * @param  array<int, Package>  $packages
     * @param  array{q?: ?string, year?: ?int, from?: ?string, to?: ?string, folder?: ?string, years?: ?string}  $c
     * @return array{years: array<int, int>, complete: bool}
     */
    public static function count(array $packages, array $c, float $budget = 0.8): array
    {
        $n = self::criteria($c);
        if ($n === null) {
            return ['years' => [], 'complete' => true];
        }

        $start = hrtime(true);
        $years = [];
        foreach ($packages as $year => $p) {
            $cond = self::conditions($n, $year);
            if ($cond === null) {
                continue;
            }
            if ((hrtime(true) - $start) / 1e9 >= $budget) {
                return ['years' => [], 'complete' => false];
            }
            [$where, $bind] = $cond;
            $count = (int) ($p->rows('SELECT COUNT(*) AS n FROM protocols p WHERE '.$where, $bind)[0]['n'] ?? 0);
            if ($count > 0) {
                $years[$year] = $count;
            }
        }
        ksort($years);

        return ['years' => $years, 'complete' => true];
    }

    /**
     * The search as given, made ready once for every year: null when there is nothing to search (no words, dates or
     * folder; or a «years» list given with no valid year in it).
     *
     * @return array{words: list<string>, number: ?array{0: int, 1: ?int}, from: ?string, to: ?string, folder: string, year: ?int, years: ?list<int>}|null
     */
    private static function criteria(array $c): ?array
    {
        $words = self::words((string) ($c['q'] ?? ''));
        $number = preg_match('/^\s*(\d{1,7})(?:\s*\/\s*(\d{4}))?\s*$/', (string) ($c['q'] ?? ''), $m) ? [(int) $m[1], isset($m[2]) ? (int) $m[2] : null] : null;
        $from = self::date($c['from'] ?? null);
        $to = self::date($c['to'] ?? null);
        $folder = trim((string) ($c['folder'] ?? ''));
        $years = self::years($c['years'] ?? null);
        if ((! $words && ! $from && ! $to && $folder === '') || $years === []) {
            return null;
        }

        return ['words' => $words, 'number' => $number, 'from' => $from, 'to' => $to, 'folder' => $folder,
            'year' => ! empty($c['year']) ? (int) $c['year'] : null, 'years' => $years];
    }

    /**
     * The WHERE of one year: [sql, bindings], or null when the search skips that year.
     *
     * @return array{0: string, 1: list<int|string>}|null
     */
    private static function conditions(array $n, int $year): ?array
    {
        if ($n['year'] !== null && $n['year'] !== $year) {
            return null;
        }
        if ($n['years'] !== null && ! in_array($year, $n['years'], true)) {
            return null;
        }
        $number = $n['number'];
        if ($number && $number[1] !== null && $number[1] !== $year) {
            return null;
        }
        $where = [];
        $bind = [];
        if ($number) {
            // a number alone («123» or «123/2019»): that protocol, plus the words «123» in the text
            $where[] = '(p.number = ? OR p.number IN (SELECT rowid FROM protocols_fts WHERE protocols_fts MATCH ?))';
            $bind[] = $number[0];
            $bind[] = self::match([(string) $number[0]]);
        } elseif ($n['words']) {
            $where[] = 'p.number IN (SELECT rowid FROM protocols_fts WHERE protocols_fts MATCH ?)';
            $bind[] = self::match($n['words']);
        }
        if ($n['from']) {
            $where[] = 'p.date >= ?';
            $bind[] = $n['from'];
        }
        if ($n['to']) {
            $where[] = 'p.date <= ?';
            $bind[] = $n['to'];
        }
        if ($n['folder'] !== '') {
            $where[] = 'p.folder = ?';
            $bind[] = $n['folder'];
        }

        return [implode(' AND ', $where), $bind];
    }

    /**
     * AR05: «years=2015,2016» limits the search to those years (ΘΗΣΕΑΣ sends the years it no longer holds). At most
     * 50, each four digits; others are dropped. Null: not given (every year). An empty list: given, none valid.
     *
     * @return list<int>|null
     */
    public static function years(?string $value): ?array
    {
        if ($value === null || trim($value) === '') {
            return null;
        }
        $years = [];
        foreach (array_slice(explode(',', $value), 0, 50) as $y) {
            if (preg_match('/^\d{4}$/', trim($y))) {
                $years[] = (int) trim($y);
            }
        }

        return array_values(array_unique($years));
    }

    /** @return list<string> the words, folded, without FTS5's own signs */
    public static function words(string $q): array
    {
        $q = preg_replace('/["*^():{}\[\]+]/u', ' ', Format::fold($q)) ?? '';

        return array_values(array_filter(preg_split('/\s+/u', $q) ?: [], fn ($w) => $w !== '' && ! in_array(strtoupper($w), ['AND', 'OR', 'NOT', 'NEAR'], true)));
    }

    /** Every word as the start of a word: «"αιτησ"* "αδεια"*» */
    public static function match(array $words): string
    {
        return implode(' ', array_map(fn ($w) => '"'.str_replace('"', '', $w).'"*', $words));
    }

    private static function date(?string $value): ?string
    {
        return $value !== null && preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) ? $value : null;
    }
}
