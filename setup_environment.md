# SETUP_ENVIRONMENT.md

This document describes how to set up the local development environment for **mdev_theme_simple**, a custom Moodle theme, using Docker Compose.

The goal is to provide a **clean, repeatable, and interview-ready setup** that works across machines.

---

## 1. Prerequisites

Make sure you have the following installed on your machine:

- Docker Desktop (includes Docker Engine + Docker Compose v2)

Verify:

```bash
docker --version
docker compose version
git --version
```

---

## 2. Project Structure

After cloning the repository, your root directory should look like this:

```text
mdev_theme_simple/
├── docker-compose.yml
├── .env.example
├── .env
├── moodle/        # Moodle core (git clone)
   └── theme/      # Custom theme lives inside moodle/theme/
├── moodledata/    # Moodle data directory
    
```

> ⚠️ `moodledata/` and `.env` should **not** be committed to version control.

---

## 3. Environment Variables

### 3.1 Create `.env`

Copy the example file:

```bash
cp .env.example .env
```

Default values (development):

```

```

---

## 4. Clone Moodle Core

The Moodle container bind-mounts the `./moodle` directory. This directory **must contain Moodle core**, otherwise Apache will return a 403 error.

From the project root:

```bash
rm -rf ./moodle
git clone -b MOODLE_405_STABLE https://github.com/moodle/moodle.git moodle
```

Verify:

```bash
ls moodle/index.php
```

---

## 5. Start Docker Containers

Bring the stack up:

```bash
docker compose up -d
```

Check containers:

```bash
docker compose ps
```

You should see:
- `db` (MariaDB)
- `moodle` (Apache + PHP + Node + Grunt)

---

## 6. Access Moodle

Open in your browser:

👉 http://localhost:8081

You should see the Moodle installation screen.

Database settings during install:

- **DB host**: `db`
- **DB name**: `moodle`
- **DB user**: `moodle`
- **DB password**: `moodle`

---

## 7. Node, Grunt, and Frontend Builds

Node.js, npm, and Grunt are already included in the Moodle Docker image.

To verify:

```bash
docker compose exec moodle bash -lc "node -v && npm -v && grunt --version"
```

### Build assets (SCSS + AMD JS)

```bash
make build
```

This runs:
- `grunt css`
- `grunt amd`

Node modules are stored in a **named Docker volume** and are not committed.

---


---

## 8. Next Steps

- Enable the custom theme in Moodle admin
- Create `theme/mdev_theme_simple`
- Implement layouts, templates, and modular SCSS
- Map UI to the provided prototype designs

---

This setup prioritises:
- Reproducibility
- Clean separation of concerns
- Alignment with Moodle development best practices

