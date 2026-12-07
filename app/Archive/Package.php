<?php

namespace App\Archive;

use PDO;

/**
 * One year package of the archive (docs/ARCHIVE-PACKAGE.md), read-only: its year.sqlite is opened read-only and
 * immutable (no lock, no journal: the archive is mounted read-only and may be a network share). Nothing here writes.
 */
final class Package
{
    private ?PDO $db = null;

    /** @var array<string, string>|null */
    private ?array $meta = null;

    public function __construct(public readonly int $year, public readonly string $dir) {}

    public function db(): PDO
    {
        return $this->db ??= PackageChecker::open($this->dir.'/year.sqlite');
    }

    /** @return array<string, string> the package table: format, year, created_at, application, version, organization */
    public function meta(): array
    {
        return $this->meta ??= $this->db()->query('SELECT key, value FROM package')->fetchAll(PDO::FETCH_KEY_PAIR);
    }

    public function organization(): ?string
    {
        return $this->meta()['organization'] ?? null;
    }

    /** @return array<string, string> column => Greek label, in the register's order */
    public function labels(): array
    {
        return $this->db()->query('SELECT name, label FROM columns ORDER BY position')->fetchAll(PDO::FETCH_KEY_PAIR);
    }

    /** @return array{protocols: int, files: int, bytes: int, deleted: int, missing: int, first: ?string, last: ?string} */
    public function summary(): array
    {
        $one = fn (string $sql) => $this->db()->query($sql)->fetchColumn();

        return [
            'protocols' => (int) $one('SELECT COUNT(*) FROM protocols'),
            'files' => (int) $one('SELECT COUNT(*) FROM attachments'),
            'bytes' => (int) $one('SELECT COALESCE(SUM(size), 0) FROM attachments'),
            'deleted' => (int) $one('SELECT COUNT(*) FROM deleted_protocols'),
            'missing' => (int) $one('SELECT COUNT(*) FROM missing_files'),
            'first' => $one('SELECT MIN(date) FROM protocols') ?: null,
            'last' => $one('SELECT MAX(date) FROM protocols') ?: null,
        ];
    }

    /** @return array<string, mixed>|null */
    public function protocol(int $number): ?array
    {
        $s = $this->db()->prepare('SELECT * FROM protocols WHERE number = ?');
        $s->execute([$number]);

        return $s->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    /** @return array{previous: ?int, next: ?int} */
    public function neighbours(int $number): array
    {
        $prev = $this->db()->prepare('SELECT MAX(number) FROM protocols WHERE number < ?');
        $prev->execute([$number]);
        $next = $this->db()->prepare('SELECT MIN(number) FROM protocols WHERE number > ?');
        $next->execute([$number]);
        $p = $prev->fetchColumn();
        $n = $next->fetchColumn();

        return ['previous' => $p === null || $p === false ? null : (int) $p, 'next' => $n === null || $n === false ? null : (int) $n];
    }

    /** @return list<array<string, mixed>> */
    public function rows(string $sql, array $bind = []): array
    {
        $s = $this->db()->prepare($sql);
        $s->execute($bind);

        return $s->fetchAll(PDO::FETCH_ASSOC);
    }

    /** @return list<array<string, mixed>> a protocol's files (live first, then those in the trash) */
    public function files(int $number): array
    {
        return $this->rows('SELECT * FROM attachments WHERE number = ? ORDER BY deleted_at IS NOT NULL, id', [$number]);
    }

    /** @return list<string> the months that have protocols, «YYYY-MM» (and «undated») */
    public function months(): array
    {
        return array_map(fn ($r) => $r['m'], $this->rows("SELECT DISTINCT COALESCE(substr(date, 1, 7), 'undated') m FROM protocols ORDER BY m"));
    }

    /** @return list<array<string, mixed>> */
    public function month(string $month): array
    {
        return $month === 'undated'
            ? $this->rows('SELECT * FROM protocols WHERE date IS NULL ORDER BY number')
            : $this->rows('SELECT * FROM protocols WHERE substr(date, 1, 7) = ? ORDER BY number', [$month]);
    }

    /**
     * A file of the package by its row: the path comes from year.sqlite, never from the address, and must stay inside
     * the package (no «..», no link).
     *
     * @return array{path: string, name: string, mime: ?string, size: int}|null
     */
    public function file(int $id): ?array
    {
        $rows = $this->rows('SELECT path, name, mime, size FROM attachments WHERE id = ?', [$id]);
        if (! $rows) {
            return null;
        }
        $row = $rows[0];
        if (! PackageChecker::safe((string) $row['path'])) {
            return null;   // a path that would leave the package: never served
        }
        $full = $this->dir.'/'.$row['path'];
        $real = realpath($full);
        $root = realpath($this->dir);
        if ($real === false || $root === false || ! str_starts_with($real, $root.DIRECTORY_SEPARATOR) || is_link($full)) {
            return null;
        }

        return ['path' => $real, 'name' => (string) $row['name'], 'mime' => $row['mime'] ?: null, 'size' => (int) $row['size']];
    }
}
