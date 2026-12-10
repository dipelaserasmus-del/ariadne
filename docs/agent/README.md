# Knowledge base (for whoever works on ΑΡΙΑΔΝΗ's code)

Read [CLAUDE.md](../../CLAUDE.md) first (the rules), then this. The plan and the owner's decisions are in ΘΗΣΕΑΣ's
repository (`docs/plan/BACKLOG.md`, *AR00–AR04*).

| Area | Read | Code |
|---|---|---|
| The year package (the contract with ΘΗΣΕΑΣ) | [ARCHIVE-PACKAGE.md](../ARCHIVE-PACKAGE.md) | `resources/archive-format/1/`, `App\Archive\Format`, `App\Archive\PackageChecker` |
| Reading the archive | [ARCHITECTURE.md](ARCHITECTURE.md) | `App\Archive\Archive`, `App\Archive\Package` |
| Search | [ARCHITECTURE.md](ARCHITECTURE.md#search) | `App\Archive\Search` |
| Pages and files | [ARCHITECTURE.md](ARCHITECTURE.md#pages) | `App\Http\Controllers\ArchiveController`, `resources/views/` |
| The checks (each year; the archive and its second copy, AR03) | the system operator's [maintenance](../manual/sysops/maintenance.md), [ARCHITECTURE.md](ARCHITECTURE.md#the-check-of-both-copies-ar03) | `App\Console\Commands\CheckCommand` (`ariadne:check`), `App\Archive\CopyCheck`, `App\Console\Commands\CheckCopiesCommand` (`ariadne:check-copies`), `routes/console.php` |
| Running it | the [system operator's manual](../manual/sysops/index.md) | `Dockerfile`, `docker-compose.yml`, `docker/`, `ariadne.sh` |
| Tests | [ARCHITECTURE.md](ARCHITECTURE.md#tests) | `tests/`, `e2e/` |
| What cost time before | [PITFALLS.md](PITFALLS.md) | |
| The manual (user, administrator, system operator), in English and in Greek (`docs/manual/el/`, GR03) | [../manual/README.md](../manual/README.md) · the Greek words: ΘΗΣΕΑΣ's [GLOSSARY-EL.md](https://github.com/dipelaserasmus-del/electronic_protocol/blob/master/docs/agent/GLOSSARY-EL.md) | both editions alike: `python3 tools/manual_parity.py` (CI *manual*) |
| The manual in the repository's wiki, both editions, after each merge (GR03) | ΘΗΣΕΑΣ's [MANUAL-WIKI.md](https://github.com/dipelaserasmus-del/electronic_protocol/blob/master/docs/MANUAL-WIKI.md) | `tools/manual_wiki.py` and `tests/wiki/` (copies of ΘΗΣΕΑΣ's), `.github/workflows/wiki.yml` |
