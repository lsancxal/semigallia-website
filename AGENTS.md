# Agent notes

This is the local development project for the Semigallia club website.

## WSL

WSL 3.0.5.0 is installed and is the latest web release as of 9 December 2026. `%UserProfile%\.wslconfig` sets `networkingMode=nat`, `vmIdleTimeout=-1`, and `instanceIdleTimeout=-1`. Those settings apply only after `wsl --shutdown`. Start the site again with `docker compose up -d` inside Ubuntu.

## Current local site

WordPress is installed. The Semigallia theme and the Semigallia Core plugin are activated. The header, navigation, language switcher, and hero are implemented and waiting for review. Do not start the About section until that review is approved.

- Latvian and English copy for this stage is edited in Appearance → Customize → Semigallia header and hero. English text is still a placeholder.
- The language switcher uses `?lang=en`. Polylang is not installed yet.

- Do not modify the production site at https://semigallia.lv/ or its hosting account.
- WordPress core and MariaDB data stay in Docker volumes. Commit the theme, the club plugin, and project configuration only.
- Never commit `.env`, database dumps, or API keys.
- The public landing page design is not started. Wait for the logo and an explicit request before implementing the visual design.
- Keep member data in the `semigallia-core` plugin, not in the theme, when that feature is built.
- Latvian and English are required later. Do not install a language or Instagram plugin until that choice is reviewed.
- Place the temporary group photo at `wp-content/themes/semigallia/assets/images/hero.webp` when the file is available.
- Run Docker Compose from WSL Ubuntu. The Docker CLI is not installed on Windows.
- `docker compose down` keeps named volumes. `docker compose down -v` deletes the local database and WordPress files.
