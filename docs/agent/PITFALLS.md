# Pitfalls (what cost time before)

- **SQLite's full-text search does not fold Greek.** FTS5's `unicode61` (even `remove_diacritics 2`) did not match
  «ΑΙΤΗΣΗ» to «Αίτηση». The package stores the text folded (`protocols.search`) and the query is folded the same way
  (`Format::fold`); never let FTS5 fold.
- **What the user types is not an FTS query.** `"`, `*`, `AND`, `NEAR(` would be FTS syntax (or an error): `Search::words()`
  strips the signs and the operators; `match()` quotes each word.
- **Opening `year.sqlite`.** Always `PackageChecker::open()` (`mode=ro&immutable=1`); a plain `new PDO('sqlite:…')` may
  try to create a journal next to the file, which fails on the read-only archive (and must never happen).
- **Greek in a test's expected text.** The plural moves the accent: «αποτέλεσμα» is not a part of «αποτελέσματα».
  Match both (`/(αποτέλεσμα|αποτελέσματα)/`).
- **Where this repository lives on the owner's computer for Claude**: `electronic_protocol/.claude/worktrees/ariadne`
  (ignored by ΘΗΣΕΑΣ's repository); git commands outside the project folder are refused in Claude's sessions there.
- **The contract job fails until ΘΗΣΕΑΣ's master has the same format files**: a format change is merged there first,
  then copied here.
- **This repository needs its own git identity** on the owner's computer (it is not under ΘΗΣΕΑΣ's config): without
  `git config user.name / user.email` in it, a `git merge` fails with «unable to auto-detect email address», and a
  filtered output (`| grep CONFLICT`) hides it. Set once, in this repository only.
- **Test archives stay out of git.** `storage/archive` and `storage/archive-copy` (folders for trying ΑΡΙΑΔΝΗ) are in
  `.gitignore`; a branch made before the line was added committed a demo copy with `git add -A` (AR04, removed in
  AR03). Look at `git status` before committing on an older branch.
