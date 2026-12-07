# Keep the archive safe

The archive is the **only copy** of a year once that year is removed from ΘΗΣΕΑΣ. Keep it like the backups:

- **Not encrypted** (your choice): anyone who can open the folder can read it. Keep it on a disk or share that only
  the office can reach.
- **A second copy**, on another disk, updated after each new year (the system operator can do it with one command, see
  the [system operator's manual](../sysops/maintenance.md#a-second-copy)).
- **Check it now and then**: `./ariadne.sh check` reads every file of every year and compares it with the year's list
  of fingerprints (`SHA256SUMS`): *✓ … όλα σωστά*, or which file changed. A changed or missing file is copied back
  from the second copy.
- **Never change anything** inside the archive folder by hand: no renaming, no new files, no edits. ΑΡΙΑΔΝΗ cannot
  change it (it only reads), and each year's fingerprints show any change.
