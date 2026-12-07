# Keep the archive safe

The archive is the **only copy** of a year once that year is removed from ΘΗΣΕΑΣ. Keep it like the backups:

- **Not encrypted** (your choice): anyone who can open the folder can read it. Keep it on a disk or share that only
  the office can reach.
- **A second copy**, on another disk, updated after each new year (the system operator can do it with one command, see
  the [system operator's manual](../sysops/maintenance.md#a-second-copy)).
- **It is checked by itself**: every 7 days, at night, ΑΡΙΑΔΝΗ reads every file of every year in both copies and
  compares it with the year's list of fingerprints (`SHA256SUMS`); the result is on *Κατάσταση*
  ([what each result means](state.md#the-check-of-the-archive-and-its-second-copy)), and every page warns when it
  found a problem. Read it now and then; the system operator can check at once with `./ariadne.sh check-copies`.
- **Never change anything** inside the archive folder by hand: no renaming, no new files, no edits. ΑΡΙΑΔΝΗ cannot
  change it (it only reads), and each year's fingerprints show any change.
