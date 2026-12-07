# Install

The same computer set-up as ΘΗΣΕΑΣ: Docker Desktop and Ubuntu (WSL) on Windows, or Docker on Linux. See ΘΗΣΕΑΣ's
system operator's manual, *Install a new server*, steps 1–2, if they are not there yet.

1. In Ubuntu, in your home folder:

   ```bash
   git clone https://github.com/dipelaserasmus-del/ariadne.git
   cd ariadne
   ./ariadne.sh up
   ```

   The first time it makes `.env` from `.env.example`, with its own key, and says so.
2. In `.env` (see [Configuration](configuration.md)):
   - `ARCHIVE_DIR`: **the same folder as ΘΗΣΕΑΣ's `ARCHIVE_DIR`**, e.g. `/mnt/e/protocol-archive`;
   - `APP_URL`: the address the users will type, e.g. `http://192.168.1.10:8088`;
   - `ARIADNE_PORT`: the port, `8088` unless it is taken.
3. Start it again: `./ariadne.sh up`. Open the address: the years of the archive (none yet, if ΘΗΣΕΑΣ has written none).
4. `./ariadne.sh status`: the containers, the archive folder, and a quick check of every year.
5. Tell the office the address. There is no account to make: everyone on the network can read it.

ΑΡΙΑΔΝΗ reads the archive **read-only**: even a bug could not change it.
