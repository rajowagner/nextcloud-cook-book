# Markdown Cookbook — Install & Test Plan

Plan for getting the **mdcookbook** Nextcloud app running. Two phases:

1. **Phase 1 (now):** test the app on a throwaway local Nextcloud on the Windows 10
   machine — no domain, no TLS.
2. **Phase 2 (later):** stand up a real Nextcloud AIO instance with the domain +
   automatic Let's Encrypt, then migrate data and install the app there.

Background facts that drove this plan:

- The app requires **Nextcloud 30–32** and **PHP 8.1–8.4** (`appinfo/info.xml`,
  `composer.json`). The existing hand-built Nextcloud runs **PHP 7.2.24** (~NC 15-era),
  so the app cannot run on it — a modern instance is required regardless.
- The app is **not on the App Store** (private v0.1.0). It installs manually by dropping
  the folder into a Nextcloud `custom_apps/` directory.
- The frontend (`js/`, `css/`) is **already built** and committed. The only missing piece
  is the PHP runtime dependency `symfony/yaml`, which lives in `vendor/` and is created by
  **Composer**. Composer must run with **PHP 8.1+**, which we get from inside the
  Nextcloud container (the host has only PHP 7.2).
- App id / folder name must be **`mdcookbook`** (matches `<id>` in `info.xml`).

---

## Phase 1 — Local test on Windows 10

### Prerequisites

- **Docker Desktop for Windows** (WSL2 backend). One-time install; does not touch the
  existing PHP/Apache stack.

### Step 1 — Install Docker Desktop

1. Download from https://www.docker.com/products/docker-desktop/ and install.
2. Keep the **"Use WSL 2 instead of Hyper-V"** option enabled.
3. Reboot if prompted, launch Docker Desktop, wait until it says **"Engine running"**.
4. Verify in PowerShell:
   ```powershell
   docker --version
   docker compose version
   ```

### Step 2 — Create the test Nextcloud

Create a working folder outside the app repo, e.g. `C:\Users\Rainer\nextcloud-test\`, and
put this `docker-compose.yml` in it:

```yaml
# docker-compose.yml — local throwaway Nextcloud (SQLite, fine for testing)
services:
  nextcloud:
    image: nextcloud:31-apache
    container_name: nc-test
    ports:
      - "8080:80"
    volumes:
      - nc_data:/var/www/html
    restart: unless-stopped
volumes:
  nc_data:
```

Start it:
```powershell
cd C:\Users\Rainer\nextcloud-test
docker compose up -d
```

Open http://localhost:8080, create an **admin** account (e.g. admin / a password),
finish the setup wizard.

### Step 3 — Stage a clean copy of the app

`docker cp` of the whole repo would drag in `node_modules` (~189 MB), `.git`, `.idea`,
etc. Copy only the runtime files into a staging folder. From the app repo root:

```powershell
$stage = "$env:TEMP\mdcookbook-deploy"
Remove-Item $stage -Recurse -Force -ErrorAction SilentlyContinue
New-Item -ItemType Directory $stage | Out-Null
foreach ($d in 'appinfo','lib','js','css','img','templates') {
  Copy-Item $d -Destination $stage -Recurse
}
Copy-Item composer.json,composer.lock -Destination $stage -ErrorAction SilentlyContinue
```

(`composer.lock` may not exist yet — that's fine.)

### Step 4 — Copy the app into the container and build `vendor/`

```powershell
# place the app under custom_apps with the required folder name
docker exec nc-test mkdir -p /var/www/html/custom_apps/mdcookbook
docker cp "$env:TEMP\mdcookbook-deploy\." nc-test:/var/www/html/custom_apps/mdcookbook

# build vendor/ (symfony/yaml) using the container's PHP 8
docker exec nc-test sh -c "cd /var/www/html/custom_apps/mdcookbook && php -r \"copy('https://getcomposer.org/installer','composer-setup.php');\" && php composer-setup.php && php -r \"unlink('composer-setup.php');\" && php composer.phar install --no-dev && rm -f composer.phar"

# ownership so Nextcloud (www-data) can read it
docker exec nc-test chown -R www-data:www-data /var/www/html/custom_apps/mdcookbook
```

### Step 5 — Confirm custom_apps is recognized, then enable

```powershell
# sanity check: custom_apps should be a writable apps path
docker exec --user www-data nc-test php occ config:system:get apps_paths

# enable the app
docker exec --user www-data nc-test php occ app:enable mdcookbook
```

If `app:enable` reports a version incompatibility, the test image is outside the app's
`max-version` (32). Either pin the image lower in `docker-compose.yml` (e.g.
`nextcloud:30-apache`) and recreate, or bump `max-version` in `appinfo/info.xml`.

### Step 6 — Use it

Reload http://localhost:8080. A **Cookbook** entry appears in the top navigation.
Recipes are stored as Markdown files under `/Recipes` in Files.

### Teardown

```powershell
cd C:\Users\Rainer\nextcloud-test
docker compose down -v        # -v also deletes the test data volume
```

---

## Phase 2 — Production AIO + migration (later)

Outline only; do after the app is validated.

1. On the target server, **install Docker**.
2. Point a **(sub)domain** at the server's public IP; open ports **80** and **443**.
3. Run the **AIO mastercontainer**; open `https://server:8080` admin UI.
4. Enter the domain — **AIO obtains the Let's Encrypt cert automatically** (built-in
   Caddy). No manual `certbot`.
5. Start the stack; create users / restore data (migrate from the old hand-built
   install — files + DB export, or re-upload).
6. Install the cookbook app the same way as Phase 1, but against the
   `nextcloud-aio-nextcloud` container:
   ```bash
   docker exec nextcloud-aio-nextcloud mkdir -p /var/www/html/custom_apps/mdcookbook
   docker cp ./mdcookbook-deploy/. nextcloud-aio-nextcloud:/var/www/html/custom_apps/mdcookbook
   # build vendor/ with the container PHP 8, chown www-data, occ app:enable mdcookbook
   ```
7. Retire the old PHP 7.2 install once data is verified in the new instance.

### Caveats to remember

- A Nextcloud **major upgrade past 32** will disable the app until `max-version` in
  `info.xml` is bumped and it's re-enabled.
- `custom_apps` lives on AIO's persistent volume, so the app survives container
  recreation; but always keep this repo as the source of truth and redeploy from it.
