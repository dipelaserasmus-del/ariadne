# Maintenance

## Update

```bash
./ariadne.sh update
```

Gets the newest version (`git pull`) and builds and starts it again. Needed when ΘΗΣΕΑΣ starts writing a newer package
format: ΑΡΙΑΔΝΗ then says *Μορφή πακέτου N: χρειάζεται νεότερη έκδοση* on *Κατάσταση* until it is updated.

## Check the archive

```bash
./ariadne.sh check              # every year: every file against its fingerprints (hours for many years)
./ariadne.sh check 2019         # one year
./ariadne.sh check 2019 --quick # sizes only (minutes)
```

*✓ 2019: … όλα σωστά* or *✗ 2019:* with the files that changed or are missing. It only reads. With no application,
from a year's folder: `sha256sum -c --quiet SHA256SUMS` (Linux), or the PowerShell line in its `README.txt` (Windows).

## A second copy

The archive is the only copy of a year once ΘΗΣΕΑΣ no longer has it. Set `ARCHIVE_COPY_DIR` in `.env` to a folder on
another disk ([Configuration](configuration.md)), then `./ariadne.sh up`. After each new year, copy the folder there,
e.g. on Windows:

```
robocopy E:\protocol-archive F:\protocol-archive /MIR
```

(`/MIR` makes `F:` the same as `E:`, deleting on `F:` what is not on `E:`: check the two paths before you run it.) Then
check both at once:

```bash
./ariadne.sh check-copies          # every file of the archive and of the copy (slow)
./ariadne.sh check-copies --quick  # sizes only
```

ΑΡΙΑΔΝΗ also does it by itself (the `ariadne-scheduler` container), every `ARCHIVE_CHECK_DAYS` days at night; the result
is on *Κατάσταση*, and e-mailed to `ARCHIVE_CHECK_NOTIFY` when it finds problems. If the copy has an older package of a
year (*άλλο πακέτο*), copy that year again.

## What to back up

Nothing of ΑΡΙΑΔΝΗ itself but `.env` (its key): the archive folder is the data, and it has its second copy. The results
of the checks are kept in the Docker volume `ariadne-data` (only for *Κατάσταση*; losing them loses nothing else).

## Troubleshooting

| What you see | What to do |
|---|---|
| The page does not open | `./ariadne.sh status`: are the three containers (`ariadne-app`, `ariadne-scheduler`, `ariadne-nginx`) *Up*? If not, `./ariadne.sh up`; `./ariadne.sh logs` for the reason. Is the port free (`ARIADNE_PORT`)? |
| *Ο φάκελος του αρχείου δεν βρίσκεται* | The disk or share of `ARCHIVE_DIR` is not connected, or the path is wrong. Connect it, then `./ariadne.sh up`. |
| A year is missing | Is its folder (`2019`) in the archive folder? While ΘΗΣΕΑΣ writes it, it is `.2019.partial` and not shown. |
| A yellow row on *Κατάσταση* | Read its reason: a newer format (update), a wrong folder name (rename it back), a half copy (copy it again from the second copy). |
| *Κατάσταση* says *Ένας έλεγχος τρέχει* for days | A check cut off by a restart is forgotten after a day; `./ariadne.sh logs` for the reason. |
| `./ariadne.sh check` finds a changed file | Copy that file (or the whole year's folder) back from the second copy, then check again. |
