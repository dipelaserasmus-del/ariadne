<?php

namespace App\Http\Controllers;

use App\Archive\Archive;
use App\Archive\Package;
use App\Archive\Search;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;

/**
 * ΑΡΙΑΔΝΗ's pages: the years of the archive, the search across them, a year with its register by month, a protocol
 * with its files and history, a file (shown in the browser when it can be, otherwise downloaded), the deleted
 * protocols of a year, the archive's state. Read-only.
 */
class ArchiveController extends Controller
{
    public function home()
    {
        $scan = Archive::scan();

        return view('home', $scan + ['organization' => Archive::organization($scan['years']), 'folders' => $this->folders($scan['years'])]);
    }

    public function search(Request $request)
    {
        $scan = Archive::scan();
        $criteria = $this->criteria($request);
        $result = Search::run($scan['years'], $criteria);
        $page = max(1, $request->integer('page', 1));
        $paginator = new LengthAwarePaginator(array_slice($result['rows'], ($page - 1) * Search::PAGE, Search::PAGE),
            $result['total'], Search::PAGE, $page, ['path' => route('search'), 'query' => array_filter($criteria)]);

        return view('search', $scan + ['organization' => Archive::organization($scan['years']), 'criteria' => $criteria,
            'results' => $paginator, 'capped' => $result['capped'], 'folders' => $this->folders($scan['years'])]);
    }

    /**
     * AR05: how many protocols a search finds in each year, as JSON, for ΘΗΣΕΑΣ's server (never for browsers: no
     * CORS). The same parameters as /search; only numbers come back, never a protocol's text.
     * {"format":1,"ready":true,"complete":true,"years":{"2015":9}}: ready=false when the archive folder is missing,
     * complete=false when the time budget ran out (archive.count_budget).
     */
    public function count(Request $request)
    {
        // AR05 review: the budget counts from here, opening the packages included, so ΑΡΙΑΔΝΗ stops about when ΘΗΣΕΑΣ
        // (1 s) stops waiting, even with many years on a slow disk
        $start = hrtime(true);
        $scan = Archive::scan();
        $left = max(0.0, (float) config('archive.count_budget', 0.8) - (hrtime(true) - $start) / 1e9);
        $result = $scan['ready'] ? Search::count($scan['years'], $this->criteria($request), $left)
            : ['years' => [], 'complete' => true];

        return response()->json(['format' => 1, 'ready' => $scan['ready'], 'complete' => $result['complete'], 'years' => (object) $result['years']])
            ->header('Cache-Control', 'no-store')
            ->header('X-Content-Type-Options', 'nosniff');
    }

    public function year(int $year)
    {
        $p = $this->package($year);

        return view('year', ['p' => $p, 'summary' => $p->summary(), 'months' => $p->months(), 'organization' => $p->organization()]);
    }

    public function month(int $year, string $month)
    {
        $p = $this->package($year);
        abort_unless(in_array($month, $p->months(), true), 404);

        return view('month', ['p' => $p, 'month' => $month, 'rows' => $p->month($month), 'months' => $p->months(), 'organization' => $p->organization()]);
    }

    public function deleted(int $year)
    {
        $p = $this->package($year);

        return view('deleted', ['p' => $p, 'organization' => $p->organization(),
            'deleted' => $p->rows('SELECT * FROM deleted_protocols ORDER BY number, id'),
            'files' => collect($p->rows('SELECT * FROM attachments WHERE deleted_protocol IS NOT NULL ORDER BY id'))->groupBy('deleted_protocol'),
            'missing' => collect($p->rows('SELECT * FROM missing_files WHERE deleted_protocol IS NOT NULL'))->groupBy('deleted_protocol')]);
    }

    public function protocol(int $year, int $number)
    {
        $p = $this->package($year);
        $row = $p->protocol($number);
        abort_if($row === null, 404, "Δεν υπάρχει πρωτόκολλο $number/$year στο αρχείο.");

        return view('protocol', ['p' => $p, 'row' => $row, 'labels' => $p->labels(), 'files' => $p->files($number),
            'missing' => $p->rows('SELECT * FROM missing_files WHERE number = ?', [$number]),
            // a deleted protocol whose number was given again keeps its own history (format 1: history.deleted_protocol)
            'history' => $p->rows('SELECT * FROM history WHERE number = ? AND deleted_protocol IS NULL ORDER BY at, id', [$number]),
            'deletedAs' => $p->rows('SELECT * FROM deleted_protocols WHERE number = ? ORDER BY id', [$number]),
            'neighbours' => $p->neighbours($number), 'organization' => $p->organization()]);
    }

    /** A file: shown in the browser (PDF, pictures, text) or downloaded, under the name the users saw */
    public function file(int $year, int $id)
    {
        $file = $this->package($year)->file($id);
        abort_if($file === null, 404, 'Το αρχείο δεν βρίσκεται στο πακέτο.');
        $inline = in_array($file['mime'], ['application/pdf', 'image/jpeg', 'image/png', 'image/gif', 'image/webp', 'text/plain'], true);

        return response()->file($file['path'], [
            'Content-Type' => $file['mime'] ?: 'application/octet-stream',
            'Content-Disposition' => ($inline ? 'inline' : 'attachment').'; filename*=UTF-8\'\''.rawurlencode($file['name']),
            'X-Content-Type-Options' => 'nosniff',
            // a stored HTML or SVG never runs as a page of this application
            'Content-Security-Policy' => "default-src 'none'; img-src 'self' data:; style-src 'unsafe-inline'; sandbox",
        ]);
    }

    public function status()
    {
        $scan = Archive::scan();
        $years = [];
        foreach ($scan['years'] as $y => $p) {
            $years[$y] = ['summary' => $p->summary(), 'meta' => $p->meta()];
        }

        return view('status', $scan + ['summaries' => $years, 'organization' => Archive::organization($scan['years']), 'root' => Archive::root(),
            'copyRoot' => \App\Archive\CopyCheck::copyRoot(), 'check' => \App\Archive\CopyCheck::last(), 'full' => \App\Archive\CopyCheck::lastFull(), 'checking' => \App\Archive\CopyCheck::running(),
            'history' => \App\Archive\CopyCheck::history(), 'checkDays' => max(1, (int) config('archive.check_days', 7))]);
    }

    /** The search's parameters, cut to their sizes (the same for /search and /search/count) */
    private function criteria(Request $request): array
    {
        return [
            'q' => mb_substr((string) $request->query('q', ''), 0, 200),
            'year' => $request->integer('year') ?: null,
            'from' => (string) $request->query('from', ''),
            'to' => (string) $request->query('to', ''),
            'folder' => mb_substr((string) $request->query('folder', ''), 0, 50),
            // AR05: only these years (ΘΗΣΕΑΣ's link sends the years it no longer holds)
            'years' => mb_substr((string) $request->query('years', ''), 0, 300),
        ];
    }

    private function package(int $year): Package
    {
        $p = Archive::year($year);
        abort_if($p === null, 404, "Το έτος $year δεν υπάρχει στο αρχείο.");

        return $p;
    }

    /** @return list<string> the folders used in the archive, for the search's list */
    private function folders(array $years): array
    {
        $all = [];
        foreach ($years as $p) {
            foreach ($p->rows('SELECT DISTINCT folder FROM protocols WHERE folder IS NOT NULL') as $r) {
                $all[$r['folder']] = true;
            }
        }
        $list = array_keys($all);
        natsort($list);

        return array_values($list);
    }
}
