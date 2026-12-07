# System operator's manual

ΑΡΙΑΔΝΗ runs in Docker, like ΘΗΣΕΑΣ, usually on the same computer (not necessarily). It needs only the **archive
folder** that ΘΗΣΕΑΣ writes, which it reads without the right to change it. It has no database of its own.

| Question | Page |
|---|---|
| How do I install it? | [Install](install.md) |
| What goes in `.env`? | [Configuration](configuration.md) |
| How do I update it, check the archive, copy it to a second disk, read its messages? | [Maintenance](maintenance.md) |
| Something does not work. | [Maintenance → Troubleshooting](maintenance.md#troubleshooting) |

## The commands

```bash
./ariadne.sh up              # start (the first time it makes .env)
./ariadne.sh down            # stop
./ariadne.sh update          # the newest version, then start again
./ariadne.sh status          # running? where is the archive? which years? (a quick check)
./ariadne.sh check [year]    # every file of the archive against its fingerprints (slow)
./ariadne.sh check-copies    # the archive and its second copy, every file, now (also done by itself, weekly)
./ariadne.sh logs            # the containers' messages
./ariadne.sh help
```
