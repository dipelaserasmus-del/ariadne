# CLAUDE.md — working rules for ΑΡΙΑΔΝΗ

ΑΡΙΑΔΝΗ: the **read-only** archive of old protocol years of «Ηλεκτρονικό Πρωτόκολλο ΘΗΣΕΑΣ». Laravel 13, PHP 8.4+,
no database server, no front-end build. It reads **year packages** that ΘΗΣΕΑΣ writes into an archive folder.

**The plan lives in ΘΗΣΕΑΣ's repository** (`dipelaserasmus-del/electronic_protocol`): `docs/plan/BACKLOG.md`
(*AR00–AR04*, the owner's decisions of 2026-12-07), `docs/plan/tasks.toml`, `docs/plan/HANDOFF.md`, `OWNER-TODO.md`.
Each task of this repository closes there too (its report `docs/reports/<ID>.md`, the tracker, the logs).

Knowledge base: [docs/agent/README.md](docs/agent/README.md) (architecture, pitfalls); the manual: [docs/manual/](docs/manual/README.md)
(user, administrator, system operator) — keep it true in the same PR as a change users or operators see, **in both
editions**: English (`docs/manual/`) and Greek (`docs/manual/el/`, with ΘΗΣΕΑΣ's `docs/agent/GLOSSARY-EL.md`);
`python3 tools/manual_parity.py` must print OK (CI).

## Rules that never bend
- **Read-only.** Every route is a GET; nothing writes to the archive (mounted `:ro` at `/archive`); `year.sqlite` is
  opened `mode=ro&immutable=1`. A test (`ArchiveTest::test_read_only_…`) proves it: keep it.
- **The format is the contract.** `resources/archive-format/1/` and `docs/ARCHIVE-PACKAGE.md` are copies of ΘΗΣΕΑΣ's,
  unchanged; CI's *contract* job compares them with ΘΗΣΕΑΣ's master. A change of the format starts in ΘΗΣΕΑΣ, then is
  copied here. `app/Archive/PackageChecker.php` is ΘΗΣΕΑΣ's `App\Services\Archive\PackageChecker` with this
  namespace: change both together.
- **A format this application does not know is refused with a message, never guessed** (`Format::READS`). Years are
  kept for ever: once a format is read, it is read for ever.
- **A file is served by its row, never by a path from the address**: the path comes from `year.sqlite`, must be inside
  the package, never a link; stored HTML/SVG never runs (CSP sandbox, attachment).
- **Search folds** text exactly as ΘΗΣΕΑΣ does (`Format::fold`: NFD, marks removed, lower case, ς → σ).
- **Real data never reaches Claude or GitHub**: tests use invented packages (`tests/Support/ArchiveSample.php`).
- The repository is **public**; no model names in commits, PRs or code. Date stamps in the owner's files in Greek time.
- No sign-in (owner, 2026-12-07): the archive is for every user of the office network.

## Workflow
Branch `task/<ID>-<slug>`, tests first, a PR to `master`, CI green, review comments answered, then merge; the task's
documents in ΘΗΣΕΑΣ's repository in the same step. Browser tests: `e2e/` (Playwright) against a running copy
(`APP_URL`), `EVIDENCE=<ID>` / `MANUAL=1` for screenshots.

## Commands
```bash
./ariadne.sh up | down | update | status | check [year] | check-copies | logs | help
vendor/bin/phpunit
cd e2e && APP_URL=http://localhost:8088 npx playwright test
```
