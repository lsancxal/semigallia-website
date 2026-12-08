# Agent notes

This is the local development project for the Semigallia club website.

- Do not modify the production site at https://semigallia.lv/ or its hosting account.
- WordPress core and MariaDB data stay in Docker volumes. Commit the theme, the club plugin, and project configuration only.
- Never commit `.env`, database dumps, or API keys.
- The public landing page design is not started. Wait for the logo and an explicit request before implementing the visual design.
- Keep member data in the `semigallia-core` plugin, not in the theme, when that feature is built.
- Latvian and English are required later. Do not install a language or Instagram plugin until that choice is reviewed.
- Place the temporary group photo at `wp-content/themes/semigallia/assets/images/hero.webp` when the file is available.
- Run Docker Compose from WSL Ubuntu. The Docker CLI is not installed on Windows.
- `docker compose down` keeps named volumes. `docker compose down -v` deletes the local database and WordPress files.
