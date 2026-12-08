# Configuration (`.env`)

| Key | Default | What |
|---|---|---|
| `ARCHIVE_DIR` | empty (`storage/archive` in ΑΡΙΑΔΝΗ's folder) | The archive folder, as Ubuntu sees it: the same as ΘΗΣΕΑΣ's `ARCHIVE_DIR`. Mounted read-only; the application sees it as `/archive`. |
| `ARCHIVE_COPY_DIR` | empty (`storage/archive-copy`) | The **second copy** of the archive, on another disk, e.g. `/mnt/f/protocol-archive`. Read-only (`/archive-copy`). Checked with the archive. |
| `ARCHIVE_CHECK_DAYS` | `7` | Every how many days the archive and its second copy are checked in full. |
| `ARCHIVE_CHECK_FROM`, `ARCHIVE_CHECK_TO` | `20`, `7` | The hours the check may start (the evening and the night, so the disks are not busy during work). Twice as late, it starts at any hour. |
| `ARCHIVE_CHECK_NOTIFY` | empty | E-mail addresses (comma between them) told when a check finds problems. |
| `MAIL_MAILER`, `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD`, `MAIL_FROM_ADDRESS` | `log` | The mail server for those e-mails, e.g. the same as ΘΗΣΕΑΣ's (`MAIL_MAILER=smtp`). `log`: written to the log only. |
| `APP_URL` | `http://localhost:8088` | The address the users type. |
| `ARIADNE_PORT` | `8088` | The port on this computer. |
| `APP_KEY` | made by `./ariadne.sh up` | The application's own key. Keep it. |
| `APP_ENV` / `APP_DEBUG` | `production` / `false` | Never `true` on the office's server: errors would show technical details. |
| `APP_TIMEZONE`, `APP_LOCALE` | `Europe/Athens`, `el` | |
| `LOG_CHANNEL`, `LOG_LEVEL` | `daily`, `warning` | The application's messages, in its container (`./ariadne.sh logs` shows the containers'). |
| `SESSION_DRIVER`, `CACHE_STORE`, `QUEUE_CONNECTION`, `DB_*` | files, files, `sync`, an in-memory SQLite | No database server. Leave them. |

After a change: `./ariadne.sh up`.

**ΘΗΣΕΑΣ asks ΑΡΙΑΔΝΗ** (AR05): when ΘΗΣΕΑΣ's setting *Αναζήτηση και στην ΑΡΙΑΔΝΗ* is on, ΘΗΣΕΑΣ's server
asks `/search/count` how many protocols a search finds in each old year. Only numbers per year come back, never a
protocol's text; but the search words are in the address, so they are written to nginx's access log
(`./ariadne.sh logs`). Nothing to set in ΑΡΙΑΔΝΗ: ΘΗΣΕΑΣ's server must reach ΑΡΙΑΔΝΗ's address (see ΘΗΣΕΑΣ's manual).

**On a network share** (a NAS): mount it in Ubuntu first (e.g. under `/mnt/nas/protocol-archive`) and put that path in
`ARCHIVE_DIR`. Reading only is enough for ΑΡΙΑΔΝΗ; ΘΗΣΕΑΣ needs to write there.
