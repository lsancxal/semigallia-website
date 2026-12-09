# Semigallia website

Local WordPress development for the Semigallia historical reenactment club.

The production site at [semigallia.lv](https://semigallia.lv/) is not part of this project and must not be changed from here.

This phase prepares the repository, the custom theme and plugin folders, and a local WordPress + MariaDB stack. The landing page design is not implemented yet.

## Stack

| Piece | Version |
| --- | --- |
| WordPress image | `wordpress:7.1.5-php8.3-apache` |
| MariaDB image | `mariadb:11.8.10` (11.8 LTS line) |
| PHP | 8.3 |
| Web server | Apache |
| Compose file | `compose.yaml` |
| Local URL | http://localhost:8080 |

Docker Engine 29.2.1 and Docker Compose v5.0.2 run inside WSL Ubuntu. Windows does not have a Docker CLI. Run the commands below in that Ubuntu environment.

`%UserProfile%\.wslconfig` uses `networkingMode=nat` and `vmIdleTimeout=-1`. Mirrored networking on this computer was shutting Ubuntu down while the WordPress containers were running, which made the browser report that localhost refused the connection.

This WSL version also stops Docker after the last Ubuntu terminal closes. Keep one session open while you use the site:

```bash
wsl -d Ubuntu -- bash -lc "exec sleep infinity"
```

A session is already running for the current setup. After a Windows restart, run that command again, then `docker compose up -d`.

## First-time setup

From Ubuntu:

```bash
cd /mnt/c/Users/Sandra/Desktop/semigallia-website
cp .env.example .env
```

Replace both `change-me` passwords in `.env`. Use the same database password for `WORDPRESS_DB_PASSWORD` and `MARIADB_PASSWORD`. A local `.env` is already created on this machine and is ignored by Git.

Start the stack:

```bash
docker compose up -d
docker compose ps
```

Open http://localhost:8080. The official WordPress image writes the database settings into `wp-config.php`, so the installer asks for the site title and an administrator account. Choose that administrator yourself. It is not stored in Git.

After installation:

1. In Appearance → Themes, activate **Semigallia**.
2. In Plugins, activate **Semigallia Core**.

The theme shows a short scaffold message. Navigation, the hero, member cards, and Instagram are later work.

## Start and stop

Run these from the project directory in Ubuntu.

```bash
docker compose start
docker compose stop
docker compose restart
docker compose ps
docker compose logs -f wordpress
```

`docker compose down` stops and removes the containers. It leaves the named volumes `semigallia_db_data` and `semigallia_wordpress_data` in place.

`docker compose down -v` deletes those volumes, including the local database, WordPress core, and uploads. Do not use it unless you intend to wipe the local site.

The database port is not published. WordPress is published on port 8080 inside Ubuntu, and Windows opens it at http://localhost:8080.

## What Git stores

| Path | Role |
| --- | --- |
| `wp-content/themes/semigallia/` | Custom theme. Design files are still a scaffold. |
| `wp-content/plugins/semigallia-core/` | Club functionality plugin. Member profiles come later. |
| `compose.yaml` | Local WordPress and MariaDB services. |
| `.env.example` | Harmless environment template. |
| `.env` | Local secrets. Not committed. |

WordPress core, `wp-config.php`, uploads, and the database live in Docker volumes.

## Backups

Create a database dump from Ubuntu, in the project directory:

```bash
mkdir -p backups
docker compose exec -T db sh -c 'mariadb-dump -u"$MARIADB_USER" -p"$MARIADB_PASSWORD" --single-transaction --routines "$MARIADB_DATABASE"' > "backups/semigallia-$(date +%F).sql"
```

Copy uploads and other generated WordPress files out of the volume:

```bash
docker compose exec -T wordpress tar -C /var/www/html -czf - wp-content/uploads > "backups/uploads-$(date +%F).tar.gz"
```

Dump files and the `backups/` contents are ignored by Git except `backups/.gitkeep`.

Restore a dump into the running database:

```bash
docker compose exec -T db sh -c 'mariadb -u"$MARIADB_USER" -p"$MARIADB_PASSWORD" "$MARIADB_DATABASE"' < backups/semigallia-YYYY-MM-DD.sql
```

Stop the stack before moving or copying the Docker volumes themselves.

## Images and updates

The image tags are pinned on purpose. Do not switch them to `latest`. Before changing a tag, back up the database and read the WordPress and MariaDB release notes. Update one service at a time:

```bash
docker compose pull
docker compose up -d
```

## Group photo

The temporary hero image is not in the repository yet. When the file is available, save it as:

`wp-content/themes/semigallia/assets/images/hero.webp`

Keep every person in the frame. Do not crop the group photo to create the hero image.

## GitHub

The proposed private repository is `semigallia-website`, with the description “Semigallia historical reenactment club website”. It was not created in this setup step. SSH authentication on this machine already succeeds as GitHub user `lsancxal`, and `lsancxal/semigallia-website` did not exist at setup time. Creating the repository and pushing the first commit still needs your permission.
