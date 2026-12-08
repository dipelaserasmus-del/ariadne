# Architecture

ΑΡΙΑΔΝΗ is a small Laravel 13 application that **reads** year packages (format 1) from a folder and shows them. No
database server, no sessions that matter, no users, no front-end build.

## Reading the archive
- `config('archive.root')` = `/archive` in the containers (`ARCHIVE_ROOT`; the host's `ARCHIVE_DIR` mounted `:ro`).
- `Archive::scan()`: every folder named by four digits is a year; `Archive::problem()` says why one cannot be read
  (a link, no `year.sqlite`, a format not in `Format::READS`, a package of another year), never guessing. Other names
  (`.2019.partial`, `index.html`) are ignored. Scanned on each request: a few folders, cheap.
- `Package`: one year. `db()` opens `year.sqlite` with `PackageChecker::open()` (`mode=ro&immutable=1`: no lock, no
  journal, fine on a read-only disk or a share). Reads `package`, `columns` (the Greek labels), `protocols`,
  `attachments`, `missing_files`, `deleted_protocols`, `history`. `file($id)`: the path from the row, `safe()`,
  `realpath` inside the package, not a link; else null (404).

## Search
`Search::run($packages, $criteria)`: per year, `protocols_fts` (FTS5 over the already folded `protocols.search`) with
each word as a prefix phrase (`"word"*`, FTS signs stripped first), or a number (`123`, `123/2019`), dates, folder;
at most `PER_YEAR` rows a year, merged newest first, then paged (`PAGE` = 50). `criteria()` makes the search ready
once, `conditions($n, $year)` gives each year's WHERE (or skips the year): `run()` and `count()` share them, so they
always find the same protocols. `years=2015,2016` (AR05; at most 50, each four digits, others dropped; given but
none valid: nothing found) limits both to those years: ΘΗΣΕΑΣ sends the years it no longer holds, and the form keeps
them as a hidden field. `Search::count($packages, $criteria, $budget)` (AR05): one `COUNT(*)` a year (no attachments,
no order, no cap), years with none left out; the time is checked before each year and past the budget
(`archive.count_budget`, 0.8 s, below ΘΗΣΕΑΣ's 1 s wait) it stops with `complete=false`.

## Pages
`ArchiveController`: `/` (years), `/search`, `/search/count`, `/status`, `/{year}`, `/{year}/register/{month}`, `/{year}/deleted`,
`/{year}/protocol/{number}`, `/{year}/file/{id}`. Every route a GET. Files: `response()->file()` with the original
name (`filename*=UTF-8''…`), inline for PDF / pictures / text, a download otherwise; `nosniff` and a sandboxing CSP,
so a stored HTML never runs. Views: Blade with `public/css/bootstrap.min.css` (5.3, local) and `ariadne.css` (print:
A4, no menus); `App\Archive\Show` formats dates (`dd/mm/yyyy`), times and sizes. Errors in Greek (`errors/`); a 500
never shows the exception. `/search/count` (AR05), for ΘΗΣΕΑΣ's server, never for browsers (no CORS): the same
parameters as `/search`, only numbers back:
`{"format":1,"ready":true,"complete":true,"years":{"2015":9}}` (`ready=false`: the archive folder missing;
`complete=false`: the time budget ran out), `Cache-Control: no-store`, `nosniff`. Only `scan()` and `Search::count()`:
no organization, no folders, no view.

## The contract
`resources/archive-format/1/` and `docs/ARCHIVE-PACKAGE.md` are ΘΗΣΕΑΣ's, unchanged (CI job *contract* compares them
with its master). `PackageChecker` is ΘΗΣΕΑΣ's `App\Services\Archive\PackageChecker` with this namespace; `Format` is
the subset of its `PackageFormat` a reader needs, `fold` the same as its `TagList::fold`.

## The check of both copies (AR03)
`CopyCheck::run()`: every year of the archive (`PackageChecker`, full) and of the second copy (`archive.copy_root`,
`/archive-copy`): present, the same package (`SHA256SUMS` byte for byte), whole; a year only in the copy is a problem
too. The result in `archive.checks_dir` (default `storage/app/checks`, the Docker volume `ariadne-data`): `last.json`,
`history.json`, `running.json` while it runs (forgotten after a day). `due()`: every `check_days`, between
`check_from` and `check_to` o'clock, at any hour once twice as late. `ariadne:check-copies [--quick] [--if-due]`, asked
hourly by the `scheduler` container (`routes/console.php`). `warning()`: the line every page shows. An e-mail
(`Mail::raw`) to `archive.notify` on problems. The web pages stay GET-only: a check is started only by the schedule or
the system operator.

## Running
`Dockerfile` (Ubuntu 26.04, PHP 8.5 FPM, the code and `composer install --no-dev` inside the image), `docker-compose.yml`
(`app` with the archive and its copy `:ro` and the volume `ariadne-data`, `scheduler` the same image running
`schedule:work`, `nginx:stable` serving `public/` and passing the rest), `ariadne.sh` (the operator's commands). CI (`.github/workflows/ci.yml`): PHPUnit on PHP 8.4 / 8.5, the image, the contract.

## Tests
`tests/Support/ArchiveSample.php` writes an invented archive (2019 with every kind of file, 2020, a `.partial`).
`ArchiveTest`: the pages, search, files, safety, read-only (every route GET; the archive byte for byte unchanged after
every page). `SearchCountTest` (AR05): the counts per year add up to `/search`'s total for every search, `years=`,
empty and FTS-sign searches, `ready` / `complete`, the headers. `CheckCommandTest`. `CopyCheckTest` (AR03): both copies (damage, a missing year, another package, no second copy, a
copy-only year), `due()` and quick versus full checks, the e-mail, nothing changed in either copy. `e2e/` (Playwright) against a running copy: `APP_URL`, `EVIDENCE` / `MANUAL` for
screenshots.
