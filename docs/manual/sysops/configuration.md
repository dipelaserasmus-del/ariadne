# Configuration (`.env`)

| Key | Default | What |
|---|---|---|
| `ARCHIVE_DIR` | empty (`storage/archive` in ΑΡΙΑΔΝΗ's folder) | The archive folder, as Ubuntu sees it: the same as ΘΗΣΕΑΣ's `ARCHIVE_DIR`. Mounted read-only; the application sees it as `/archive`. |
| `APP_URL` | `http://localhost:8088` | The address the users type. |
| `ARIADNE_PORT` | `8088` | The port on this computer. |
| `APP_KEY` | made by `./ariadne.sh up` | The application's own key. Keep it. |
| `APP_ENV` / `APP_DEBUG` | `production` / `false` | Never `true` on the office's server: errors would show technical details. |
| `APP_TIMEZONE`, `APP_LOCALE` | `Europe/Athens`, `el` | |
| `LOG_CHANNEL`, `LOG_LEVEL` | `daily`, `warning` | The application's messages, in its container (`./ariadne.sh logs` shows the containers'). |
| `SESSION_DRIVER`, `CACHE_STORE`, `QUEUE_CONNECTION`, `DB_*` | files, files, `sync`, an in-memory SQLite | No database server. Leave them. |

After a change: `./ariadne.sh up`.

**On a network share** (a NAS): mount it in Ubuntu first (e.g. under `/mnt/nas/protocol-archive`) and put that path in
`ARCHIVE_DIR`. Reading only is enough for ΑΡΙΑΔΝΗ; ΘΗΣΕΑΣ needs to write there.
