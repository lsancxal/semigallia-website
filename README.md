# Semigallia website

Local WordPress development for the Semigallia historical reenactment club.

The production site at [semigallia.lv](https://semigallia.lv/) is not part of this project and must not be changed from here.

The local site is installed. The Semigallia theme and the Semigallia Core plugin are active. The homepage currently includes the header, navigation, language switcher, hero, About, club members, events, Instagram, sponsors, contacts, footer, and a Back to Top button. Hero and About are approved.

English homepage text is still largely a placeholder. Polylang is not installed. The language switcher uses `?lang=lv` and `?lang=en`. An explicit choice is stored in the first-party `semigallia_lang` cookie. Latvian is the fallback. The crawlable homepage addresses are `/?lang=lv` and `/?lang=en`.

## Stack

| Piece | Version |
| --- | --- |
| WordPress image | `wordpress:7.2.0-php8.5-apache` |
| MariaDB image | `mariadb:11.8.10` (11.8 LTS line) |
| PHP | 8.5 |
| Web server | Apache |
| Compose file | `compose.yaml` |
| Local URL | http://localhost:8080 |

Docker Engine and Docker Compose run inside WSL Ubuntu. Windows does not have a Docker CLI. Run the commands below in that Ubuntu environment.

`%UserProfile%\.wslconfig` sets `networkingMode=nat`, `vmIdleTimeout=-1`, and `instanceIdleTimeout=-1`. Those settings apply only after `wsl --shutdown`. After a Windows restart, start Ubuntu and run `docker compose up -d` from the project directory.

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

Open http://localhost:8080. On a new volume, the WordPress installer asks for the site title and an administrator account. Choose that administrator yourself. It is not stored in Git.

After a fresh installation:

1. In Appearance → Themes, activate **Semigallia**.
2. In Plugins, activate **Semigallia Core**.
3. Install and activate the free **Smash Balloon Social Photo Feed** plugin (`instagram-feed`). It lives in the WordPress Docker volume, not in Git. See `docs/instagram.md`.

The current local volume already has WordPress, the theme, Semigallia Core, and the Instagram plugin installed.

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

`docker compose down -v` deletes those volumes, including the local database, WordPress core, uploads, and the Instagram plugin. Do not use it unless you intend to wipe the local site.

The database port is not published. WordPress is published on port 8080 inside Ubuntu, and Windows opens it at http://localhost:8080.

The WordPress container health check requests `http://127.0.0.1/` from inside the container and can report `unhealthy` even while http://localhost:8080 returns the site.

## Content administration

Club content is edited in the WordPress admin under **Semigallia**. The editor guide is `docs/satura-parvaldiba.md`.

| Screen | What it edits |
| --- | --- |
| Hero sadaļa | Hero heading, text, buttons, and photograph |
| Par Semigallia | About heading and text |
| Navigācija | Navigation labels |
| Kluba biedri | Member records, section heading, and expand labels |
| Pasākumi | Event records, section heading, and expand labels |
| Instagram | Instagram copy, visibility, profile URL, and feed id |
| Mūsu draugi | Sponsor logos, website addresses, order, visibility, and section heading |
| Kontakti | Contacts copy, photograph, and contact details |
| SEO iestatījumi | Homepage titles, meta descriptions, and social image |
| Kļūdu lapas | Error and maintenance page copy |
| Mājaslapas iestatījumi | Maintenance mode, loader preview, the Back to Top button, and the related public labels |

Header brand and tagline remain in Appearance → Customize. Each homepage section can be shown or hidden from its own administration screen. Saving visibility does not change that section’s other fields.

The **Semigallia satura pārvaldnieks** role can edit homepage content, member records, event records, and media. It cannot edit themes, plugins, users, or site settings. SEO settings, error pages, and Mājaslapas iestatījumi require an administrator.

Fictional local members are created only from **Semigallia → Testa biedri** while `WP_ENVIRONMENT_TYPE` is `local`. That page is not registered in other environments.

The Back to Top button is enabled by default. An administrator can hide it with **Rādīt pogu atgriešanai lapas sākumā** on Mājaslapas iestatījumi. The same screen stores the button label and the loader status text in Latvian and English.

## What Git stores

| Path | Role |
| --- | --- |
| `wp-content/themes/semigallia/` | Custom theme, section styles, and front-end scripts. |
| `wp-content/plugins/semigallia-core/` | Club content, members, events, sponsors, contacts, SEO, and site settings. |
| `compose.yaml` | Local WordPress and MariaDB services. |
| `docker/` | Local PHP upload limits and Apache cache and maintenance rules. |
| `docs/` | Design notes, content administration, Instagram setup, and image caching. |
| `.env.example` | Harmless environment template. |
| `.env` | Local secrets. Not committed. |

WordPress core, `wp-config.php`, uploads, the database, and the Smash Balloon plugin live in Docker volumes. Generated front-page stylesheets in `wp-content/themes/semigallia/assets/css/build/` are also ignored.

Never commit `.env`, database dumps, API keys, or account passwords.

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

## Images, caching, and updates

The image tags are pinned on purpose. Do not switch them to `latest`. Before changing a tag, back up the database and read the WordPress and MariaDB release notes. Update one service at a time:

```bash
docker compose pull
docker compose up -d
```

Recreating the WordPress container updates PHP and Apache. WordPress core already stored in the named volume stays unchanged until those files are copied from the new image, excluding `wp-content` and `wp-config.php`, and the database upgrade is run.

The hero photograph is chosen in **Semigallia → Hero sadaļa**. Saving a JPEG, PNG, or WebP upload also prepares WebP versions for the public page. The original upload is kept.

Local static files under `wp-content` use `Cache-Control: public, max-age=604800`. The same files use `public, max-age=31536000, immutable` when the URL contains `ver=`. That policy is not applied to HTML, `wp-admin`, the REST API, or maintenance responses. The local rules are in `docker/apache/favicon.conf`. Production hosting needs the same static-file rules.

`development` and `staging` environments send `noindex` and disallow crawling. The local environment does not. Production must leave **Settings → Reading → Discourage search engines from indexing this site** unchecked.

## Checks

From Ubuntu, install the WordPress coding standards once, then run them against the theme and the club plugin. The ruleset keeps the project’s existing four-space indentation, spaced parentheses, and array alignment. The current theme and plugin still report existing findings, mostly Yoda conditions and incomplete doc comments, so `phpcs` exits with a non-zero status until those are cleaned up:

```bash
docker run --rm -v "$PWD":/app -w /app composer:2 install
docker run --rm -v "$PWD":/app -w /app composer:2 php vendor/bin/phpcs
```

The focused tests need the running WordPress container:

```bash
docker compose cp tests/run.php wordpress:/tmp/semigallia-tests.php
docker compose exec -T wordpress php /tmp/semigallia-tests.php
```

GitHub Actions runs a PHP 8.5 syntax check for the theme, the club plugin, and the focused tests. The WordPress tests still run locally, because they need the installed site.

## GitHub

The repository is [lsancxal/semigallia-website](https://github.com/lsancxal/semigallia-website). The current branch is `main`.

WSL Ubuntu can push to that repository over SSH. Windows Git on this machine currently reaches GitHub, but it does not offer an SSH key that GitHub accepts, so pushes from PowerShell fail with `Permission denied (publickey)`.
