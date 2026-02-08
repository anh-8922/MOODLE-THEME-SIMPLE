# SETUP_ENVIRONMENT.md

This document describes how to set up the local development environment for **mdev_theme_simple**, a custom Moodle theme, using Docker Compose.

---

## 1. Prerequisites

Make sure you have the following installed on your machine:

- Docker Desktop (includes Docker Engine + Docker Compose v2)

Verify:

```bash
docker --version
docker compose version
```

---

## 2. Project Structure

After cloning the repository, your root directory should look like this:

```text
mdev_theme_simple/
├── docker-compose.yml
├── .env
├── mdev_simple/       # Custom theme (mounted into Moodle via Docker)
├── moodle/            # Moodle core (git clone, not committed)
└── moodledata/        # Moodle data directory (not committed)
```

> The theme folder `mdev_simple/` is bind-mounted into `moodle/theme/mdev_simple` at runtime via `docker-compose.yml`. You do **not** need to copy it manually.

---

## 3. Environment Variables

Create a `.env` file in the project root with the following values:

```
PROJECT_NAME=mdev_theme_simple

MOODLE_WWWROOT=http://localhost:8081
MOODLE_DOCKER_PHP_VERSION=8.2

DB_TYPE=mariadb
DB_HOST=db
DB_NAME=moodle
DB_USER=moodle
DB_PASSWORD=<your_password>
DB_ROOT_PASSWORD=<your_root_password>

MOODLE_PORT=8081

MOODLE_CODE_PATH=./moodle
MOODLE_DATA_PATH=./moodledata
```

> `.env` should **not** be committed to version control.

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

Check containers:

```bash
docker compose ps
```

You should see:
- `mdev_theme_simple-db` (MariaDB)
- `mdev_theme_simple-web` (Apache + PHP)
- `mdev_theme_simple-node` (Node.js)

---

## 6. Access Moodle

Open in your browser: http://localhost:8081

You should see the Moodle installation screen.

Database settings during install:

- **DB host**: `db`
- **DB name**: `moodle`
- **DB user**: `moodle`
- **DB password**: (value from your `.env`)

---

## 7. Enable the Theme

After Moodle installation:

1. Go to **Site administration > Appearance > Themes > Theme selector**
2. Select **mdev_simple**
3. Purge caches if needed: **Site administration > Development > Purge all caches**

---

## 8. Node and Frontend Builds

Node.js and npm are available in the `node` container:

```bash
docker compose exec node bash -lc "node -v && npm -v"
```

Node modules are stored in a **named Docker volume** and are not committed.
