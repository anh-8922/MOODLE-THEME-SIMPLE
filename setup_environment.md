# Setup Environment

Step-by-step guide to set up the local development environment for **MDev Simple**, a custom Moodle Boost child theme, using Docker Compose.

---

## 1. Prerequisites

- **Docker Desktop** (includes Docker Engine + Docker Compose v2)
- **Git**

Verify:

```bash
docker --version
docker compose version
git --version
```

---

## 2. Project Structure

After setup, the project root will look like this:

```text
mdev_theme_simple/
├── docker-compose.yml          # Docker services (web, db, node)
├── .env                        # Environment variables (not committed)
├── mdev_simple/                # Custom theme plugin (bind-mounted into Moodle)
├── moodle/                     # Moodle core (git clone, not committed)
├── moodledata/                 # Moodle data directory (created by Docker)
├── backup-moon101.mbz          # Demo course backup
├── README.md                   # Project documentation
└── SETUP_ENVIRONMENT.md        # This file
```

> The `mdev_simple/` folder is **bind-mounted** into `moodle/theme/mdev_simple` at runtime via `docker-compose.yml`. You do **not** need to copy it manually — any changes you make in `mdev_simple/` are immediately reflected inside the container.

---

## 3. Environment Variables

Create a `.env` file in the project root:

```
PROJECT_NAME=mdev_theme_simple

MOODLE_WWWROOT=http://localhost:8081
MOODLE_DOCKER_PHP_VERSION=8.2

DB_TYPE=mariadb
DB_HOST=db
DB_NAME=moodle
DB_USER=moodle
DB_PASSWORD=moodle_pass
DB_ROOT_PASSWORD=root_pass

MOODLE_PORT=8081

MOODLE_CODE_PATH=./moodle
MOODLE_DATA_PATH=./moodledata
```

> Replace `moodle_pass` and `root_pass` with your own passwords. The `.env` file should **not** be committed to version control.

---

## 4. Clone Moodle Core

From the project root:

```bash
git clone -b MOODLE_405_STABLE https://github.com/moodle/moodle.git moodle
```

Verify:

```bash
ls moodle/index.php
```

---

## 5. Start Docker Containers

```bash
docker compose up -d
```

Check containers are running:

```bash
docker compose ps
```

You should see three containers:
- `mdev_theme_simple-db` — MariaDB database
- `mdev_theme_simple-web` — Apache + PHP (Moodle)
- `mdev_theme_simple-node` — Node.js (for grunt/AMD builds)

---

## 6. Install Moodle

Open http://localhost:8081 in your browser. You will see the Moodle installation wizard.

Database settings during install:

| Field | Value |
|---|---|
| DB type | MariaDB |
| DB host | `db` |
| DB name | `moodle` |
| DB user | `moodle` |
| DB password | *(value from your `.env`)* |

Follow the wizard to complete the installation (create admin account, set site name, etc.).

---

## 7. Enable the Theme

1. Go to **Site administration > Appearance > Themes > Theme selector**.
2. Click **Change theme** and select **MDev Simple**.
3. Purge caches: **Site administration > Development > Purge all caches**.

Or via CLI:

```bash
docker compose exec moodle php admin/cli/purge_caches.php
```

---

## 8. Restore the Demo Course

A course backup (`backup-moon101.mbz`) is included in the project root. Restoring it will create the "MOON 101 — Introduction to Lunar Science" course with all section images, activities, and content needed to see the theme in action.

### Via the Moodle UI

1. Go to **Site administration > Courses > Restore course**.
2. Click **Choose a file** and upload `backup-moon101.mbz`.
3. Click **Restore**.
4. Follow the restore wizard:
   - Select **Restore as a new course**.
   - Choose a category (e.g., "Miscellaneous").
   - Keep default settings and click through to **Perform restore**.
5. Navigate to the restored course. You should see the card grid layout with section images.

### Via CLI (alternative)

```bash
# Copy the backup file into the container
docker compose cp backup-moon101.mbz moodle:/tmp/backup-moon101.mbz

# Run the restore
docker compose exec moodle php admin/cli/restore_backup.php \
    --file=/tmp/backup-moon101.mbz \
    --categoryid=1
```

---

## 9. Node.js and Frontend Builds

Node.js and npm are available in the `node` container for building AMD modules with grunt.

```bash
# Check versions
docker compose exec node bash -lc "node -v && npm -v"

# Install grunt CLI (first time only)
docker compose exec node bash -lc "npm install -g grunt-cli && npm install"

# Build all AMD modules
docker compose exec node bash -lc "grunt amd"

# Build only the theme's AMD modules
docker compose exec node bash -lc "grunt amd --root=theme/mdev_simple"
```

> Node modules are stored in a **named Docker volume** (`nodemodules`) and are not committed to the repository. The volume is shared between the `moodle` and `node` containers.

---

## 10. Development Workflow

1. Edit files in `mdev_simple/` — changes are immediately available inside the container via the bind mount.
2. For **CSS changes**: purge Moodle's theme cache or use the developer settings to disable caching.
3. For **JS changes**: rebuild AMD modules with `grunt amd` in the node container, then purge caches.
4. For **template changes**: purge the Moodle theme cache.

### Useful commands

```bash
# Purge all caches
docker compose exec moodle php admin/cli/purge_caches.php

# Access the Moodle container shell
docker compose exec moodle bash

# View Moodle logs
docker compose logs -f moodle

# Stop all containers
docker compose down

# Stop and remove volumes (full reset)
docker compose down -v
```

---

## Troubleshooting

| Issue | Solution |
|---|---|
| CSS not loading after changes | Purge caches: Site admin > Development > Purge all caches |
| Theme not appearing in selector | Check `mdev_simple/version.php` exists and container has the bind mount |
| Favicon 404 | Verify `mdev_simple/pix/favicon.ico` exists |
| JS changes not reflected | Rebuild with `grunt amd` in the node container, then purge caches |
| Containers not starting | Run `docker compose logs` to check for errors |
| Port 8081 in use | Change `MOODLE_PORT` in `.env` and restart containers |
