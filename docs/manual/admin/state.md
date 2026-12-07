# The state of the archive

*Κατάσταση* (top right) shows the archive folder and every year in it.

![The state of the archive](../img/status.png)

- *διαθέσιμος (μόνο για ανάγνωση)*: ΑΡΙΑΔΝΗ finds the folder. If it says *δεν βρίσκεται*, the disk or the share is
  not connected: ask the system operator.
- One row per year: protocols, files, size, when ΘΗΣΕΑΣ wrote it, its format.
- A **yellow row** is a year that cannot be read, and why:
  - *Μορφή πακέτου N: χρειάζεται νεότερη έκδοση της ΑΡΙΑΔΝΗΣ*: ΘΗΣΕΑΣ wrote it in a newer format: the system operator
    updates ΑΡΙΑΔΝΗ (`./ariadne.sh update`).
  - *Το πακέτο λέει έτος X, ο φάκελος Y*: a folder was renamed or copied in the wrong place: put it back as it was.
  - *Λείπει το year.sqlite* / *δεν διαβάζεται*: the folder is not a whole package (a copy that stopped half-way, a
    damaged disk): copy that year again from the second copy, or write it again from ΘΗΣΕΑΣ if it is still there.

A year being written by ΘΗΣΕΑΣ (a folder named `.2019.partial`) is not shown until it is complete.

The page reads only what each year says about itself. A **full check** of every file is done by the system operator
(`./ariadne.sh check`), see [Keep the archive safe](safety.md).
