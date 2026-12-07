<?php

namespace Tests\Support;

use App\Archive\Format;
use PDO;

/**
 * A small archive of invented data: year packages of format 1 (docs/ARCHIVE-PACKAGE.md), written by hand as ΘΗΣΕΑΣ
 * writes them. 2019: protocols 1, 2, 4 (3 deleted), files live, in the trash, of the deleted protocol, one lost;
 * 2020: protocol 1. The same shape as ΘΗΣΕΑΣ's tests/Support/YearPackageSample.php.
 */
final class ArchiveSample
{
    public static function write(string $root): void
    {
        self::year($root, 2019, [
            [1, '2019-01-07', 'Φ.2.1', 'Αίτηση άδειας ΕΚΠΑΙΔΕΥΤΙΚΟΎ', 'Δ/νση Π.Ε. Δοκιμής', null],
            [2, '2019-01-08', 'Φ.11', 'Πρόσκληση σε σύσκεψη <b>&</b>', null, 'Δήμος Δοκιμής'],
            [4, '2019-03-15', 'Φ.2.1', 'Αναστολή λειτουργίας σχολικών μονάδων', 'Περιφέρεια Δοκιμής', null],
        ], true);
        self::year($root, 2020, [
            [1, '2020-02-03', 'Φ.2.1', 'Αίτηση μετάθεσης', 'Δ/νση Π.Ε. Δοκιμής', null],
        ], false);
        file_put_contents("$root/index.html", '<!DOCTYPE html><title>archive</title>');
        @mkdir("$root/.2021.partial");
    }

    /** @param list<array{0: int, 1: string, 2: string, 3: string, 4: ?string, 5: ?string}> $protocols */
    public static function year(string $root, int $year, array $protocols, bool $extras): void
    {
        $dir = "$root/$year";
        @mkdir($dir, 0777, true);
        $db = new PDO("sqlite:$dir/year.sqlite", null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
        $db->exec(Format::schemaSql());
        foreach (['format' => '1', 'year' => (string) $year, 'created_at' => ($year + 5).'-01-15T21:30:00+02:00',
            'application' => 'Ηλεκτρονικό Πρωτόκολλο ΘΗΣΕΑΣ', 'version' => 'test', 'organization' => 'Σχολείο Δοκιμής'] as $k => $v) {
            $db->prepare('INSERT INTO package VALUES (?, ?)')->execute([$k, $v]);
        }
        $db->exec("INSERT INTO columns VALUES (1, 'number', 'Αρ. πρωτοκόλλου'), (2, 'date', 'Ημ/νία πρωτοκόλλου'), (3, 'folder', 'Φάκελος'),
            (4, 'subject', 'Θέμα'), (5, 'in_authority', 'Αρχή έκδοσης'), (6, 'out_to', 'Απευθύνεται'), (7, 'registered_by', 'Καταχωρίστηκε από'),
            (8, 'registered_at', 'Καταχωρίστηκε')");
        $s = $db->prepare('INSERT INTO protocols (number, date, folder, subject, in_authority, out_to, registered_by, registered_at, page, search)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
        foreach ($protocols as [$n, $date, $folder, $subject, $from, $to]) {
            $s->execute([$n, $date, $folder, $subject, $from, $to, 'Μαρία Παπαδοπούλου', $date.'T09:00:00+02:00',
                sprintf('protocols/%05d.html', $n), Format::fold(implode(' ', array_filter([$folder, $subject, $from, $to, 'Μαρία Παπαδοπούλου'])))]);
        }
        $db->exec("INSERT INTO protocols_fts (protocols_fts) VALUES ('rebuild')");
        $db->exec("INSERT INTO users VALUES ('Μαρία Παπαδοπούλου', 'maria')");
        $db->exec("INSERT INTO folders VALUES ('Φ.2.1', 'Άδειες', 5, NULL, NULL)");
        $db->exec("INSERT INTO history (at, user, action, label, number) VALUES ('$year-01-07T09:00:00+02:00', 'Μαρία Παπαδοπούλου', 'protocol.created', 'Πρωτόκολλο: Δημιουργία', {$protocols[0][0]})");

        $files = [[$protocols[0][0], null, 'Αίτηση: άδεια?.pdf', "files/$year-01/".sprintf('%05d', $protocols[0][0]).'/1-Αίτηση- άδεια-.pdf', "%PDF-1.4 $year\n", 'application/pdf', null]];
        if ($extras) {
            $db->exec("INSERT INTO deleted_protocols VALUES (1, 1, '2019-02-01', 'Καταχωρίστηκε κατά λάθος', 'Φ.11', 'Νίκος Γεωργίου', 'Μαρία Παπαδοπούλου', '2019-02-01T10:00:00+02:00', '{}')");
            // the deleted protocol had number 1 too (given again): its history is its own
            $db->exec("INSERT INTO history (at, user, action, label, number, deleted_protocol) VALUES ('2019-02-01T10:00:00+02:00', 'Νίκος Γεωργίου', 'protocol.trashed', 'Πρωτόκολλο: Στον κάδο', 1, 1)");
            $db->exec("INSERT INTO missing_files VALUES (4, NULL, 'χαμένο.pdf', '2019-03-15T09:00:00+02:00', NULL)");
            $files[] = [4, null, 'Απόφαση.docx', 'files/2019-03/00004/1-Απόφαση.docx', "PK docx\n", 'application/vnd.openxmlformats-officedocument.wordprocessingml.document', null];
            $files[] = [4, null, 'παλιό.pdf', 'files/2019-03/00004/2-παλιό.pdf', "%PDF old\n", 'application/pdf', '2019-03-16T08:00:00+02:00'];
            $files[] = [null, 1, 'λάθος.pdf', 'files/deleted/1/1-λάθος.pdf', "%PDF wrong\n", 'application/pdf', null];
            $files[] = [2, null, 'σελίδα.html', 'files/2019-01/00002/1-σελίδα.html', "<script>alert(1)</script>\n", 'text/html', null];
        }
        $a = $db->prepare('INSERT INTO attachments (id, number, deleted_protocol, name, path, mime, size, sha256, deleted_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)');
        $manifestFiles = [];
        foreach ($files as $i => [$n, $deleted, $name, $path, $content, $mime, $deletedAt]) {
            @mkdir(dirname("$dir/$path"), 0777, true);
            file_put_contents("$dir/$path", $content);
            $a->execute([$i + 1, $n, $deleted, $name, $path, $mime, strlen($content), hash('sha256', $content), $deletedAt]);
            $manifestFiles[] = ['path' => $path, 'size' => strlen($content), 'sha256' => hash('sha256', $content), 'attachment' => $i + 1, 'number' => $n];
        }
        $counts = fn (string $sql) => (int) $db->query($sql)->fetchColumn();
        $c = ['protocols' => $counts('SELECT COUNT(*) FROM protocols'), 'assignments' => 0, 'attachments' => count($files),
            'deleted_attachments' => $counts('SELECT COUNT(*) FROM attachments WHERE deleted_at IS NOT NULL OR deleted_protocol IS NOT NULL'),
            'deleted_protocols' => $counts('SELECT COUNT(*) FROM deleted_protocols'), 'missing_files' => $counts('SELECT COUNT(*) FROM missing_files'),
            'history' => $counts('SELECT COUNT(*) FROM history'), 'folders' => 1, 'users' => 1, 'files' => count($files), 'bytes' => array_sum(array_column($manifestFiles, 'size'))];
        $numbers = array_column($protocols, 0);
        $db = null;

        @mkdir("$dir/protocols");
        foreach ($numbers as $n) {
            file_put_contents(sprintf("$dir/protocols/%05d.html", $n), "<!DOCTYPE html><title>$n</title>");
        }
        foreach (['index.html' => '<!DOCTYPE html>', 'README.txt' => "Αρχείο $year\n", 'register.csv' => "\u{FEFF}Αρ. πρωτοκόλλου\n"] as $f => $content) {
            file_put_contents("$dir/$f", $content);
        }
        $missing = array_values(array_diff(range(min($numbers), max($numbers)), $numbers));
        $manifest = ['format' => 1, 'kind' => 'year-package', 'year' => $year, 'created_at' => ($year + 5).'-01-15T21:30:00+02:00',
            'generator' => ['application' => 'Ηλεκτρονικό Πρωτόκολλο ΘΗΣΕΑΣ', 'version' => 'test', 'organization' => 'Σχολείο Δοκιμής'],
            'counts' => $c, 'numbers' => ['first' => min($numbers), 'last' => max($numbers), 'missing' => $missing],
            'dates' => ['first' => min(array_column($protocols, 1)), 'last' => max(array_column($protocols, 1))],
            'database' => ['path' => 'year.sqlite', 'size' => filesize("$dir/year.sqlite"), 'sha256' => hash_file('sha256', "$dir/year.sqlite")],
            'files' => $manifestFiles];
        file_put_contents("$dir/manifest.json", json_encode($manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
        self::writeSums($dir);
    }

    public static function writeSums(string $dir): void
    {
        $lines = [];
        $it = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($dir, \FilesystemIterator::SKIP_DOTS));
        foreach ($it as $f) {
            $rel = substr($f->getPathname(), strlen($dir) + 1);
            if ($f->isFile() && $rel !== 'SHA256SUMS') {
                $lines[$rel] = hash_file('sha256', $f->getPathname()).'  '.$rel;
            }
        }
        ksort($lines, SORT_STRING);
        file_put_contents("$dir/SHA256SUMS", implode("\n", $lines)."\n");
    }
}
