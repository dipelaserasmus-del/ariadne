<?php

namespace App\Archive;

/**
 * Search in every year of the archive (or one): words in the register fields (every word must be found, as the start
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
     * @param  array{q?: ?string, year?: ?int, from?: ?string, to?: ?string, folder?: ?string}  $c
     * @return array{rows: list<array<string, mixed>>, total: int, capped: bool}
     */
    public static function run(array $packages, array $c): array
    {
        $words = self::words((string) ($c['q'] ?? ''));
        $number = preg_match('/^\s*(\d{1,7})(?:\s*\/\s*(\d{4}))?\s*$/', (string) ($c['q'] ?? ''), $m) ? [(int) $m[1], isset($m[2]) ? (int) $m[2] : null] : null;
        $from = self::date($c['from'] ?? null);
        $to = self::date($c['to'] ?? null);
        $folder = trim((string) ($c['folder'] ?? ''));
        if (! $words && ! $from && ! $to && $folder === '') {
            return ['rows' => [], 'total' => 0, 'capped' => false];
        }

        $rows = [];
        $capped = false;
        foreach ($packages as $year => $p) {
            if (! empty($c['year']) && (int) $c['year'] !== $year) {
                continue;
            }
            if ($number && $number[1] !== null && $number[1] !== $year) {
                continue;
            }
            $where = [];
            $bind = [];
            if ($number) {
                // a number alone («123» or «123/2019»): that protocol, plus the words «123» in the text
                $where[] = '(p.number = ? OR p.number IN (SELECT rowid FROM protocols_fts WHERE protocols_fts MATCH ?))';
                $bind[] = $number[0];
                $bind[] = self::match([(string) $number[0]]);
            } elseif ($words) {
                $where[] = 'p.number IN (SELECT rowid FROM protocols_fts WHERE protocols_fts MATCH ?)';
                $bind[] = self::match($words);
            }
            if ($from) {
                $where[] = 'p.date >= ?';
                $bind[] = $from;
            }
            if ($to) {
                $where[] = 'p.date <= ?';
                $bind[] = $to;
            }
            if ($folder !== '') {
                $where[] = 'p.folder = ?';
                $bind[] = $folder;
            }
            $found = $p->rows('SELECT p.number, p.date, p.folder, p.subject, COALESCE(p.in_authority, p.out_to) AS from_to,
                    (SELECT COUNT(*) FROM attachments a WHERE a.number = p.number AND a.deleted_at IS NULL) AS files
                FROM protocols p WHERE '.implode(' AND ', $where).' ORDER BY p.date DESC, p.number DESC LIMIT '.(self::PER_YEAR + 1), $bind);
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
