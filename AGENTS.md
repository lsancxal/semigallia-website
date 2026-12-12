# Agent notes

This is the local development project for the Semigallia club website.

## WSL

WSL 3.0.5.0 is installed and is the latest web release as of 9 December 2026. `%UserProfile%\.wslconfig` sets `networkingMode=nat`, `vmIdleTimeout=-1`, and `instanceIdleTimeout=-1`. Those settings apply only after `wsl --shutdown`. Start the site again with `docker compose up -d` inside Ubuntu.

## Current local site

WordPress is installed. The Semigallia theme and the Semigallia Core plugin are activated. The header, navigation, language switcher, hero, About section, Club Members section, Events section, Instagram section, and Contacts section are implemented. The hero and About section are approved. Do not start the next section until the Contacts section is approved.

- Hero and About copy is edited in the WordPress admin under Semigallia → Hero sadaļa and Semigallia → Par Semigallia. Club members are edited under Semigallia → Kluba biedri. Events are edited under Semigallia → Pasākumi. Instagram copy, visibility, profile URL, and the Smash Balloon feed id are edited under Semigallia → Instagram. Contacts copy, the shared photograph, and the shared contact details are edited under Semigallia → Kontakti. Each of those list pages includes Pogu teksti for that section’s expand and collapse labels. Navigation labels are edited under Semigallia → Navigācija. Section headings are edited on each section’s existing page: Hero and About already include Sadaļas virsraksts, and the member and event lists include it above Pogu teksti. A heading change does not change the navigation label. Header copy remains in Appearance → Customize. English text is still a placeholder.
- The Semigallia satura pārvaldnieks role can edit that content, member records, event records, and media, but not themes, plugins, users, or site settings. Do not commit an account password.
- Fictional local members are created only from Semigallia → Testa biedri while `WP_ENVIRONMENT_TYPE` is `local`. That page is not registered in other environments.
- Semigallia administration submenu items stay in Latvian alphabetical order automatically. Do not set menu positions or priorities to order them. A newly registered submenu under Semigallia is included after all submenu items are registered. The top-level Semigallia menu still opens Hero sadaļa.
- Every homepage section administration screen uses the shared visibility settings component, with the checkbox at the top and its own Saglabāt redzamību button. Saving visibility must not change that section’s other fields. Reuse the component instead of adding another visibility form.
- Multilingual administration forms keep the same field order and structure in both language columns. The Latvian event name is the WordPress post title, edited in the Latvian card as Pasākuma nosaukums (LV), not in a separate title box.
- Shared administration components should be reused rather than duplicated.
- The official color palette is in `docs/design-specification.md`. Use those CSS variables only. Do not add new shades. `--color-olive-section` is the Instagram section background from the approved mockup.
- The language switcher uses `?lang=lv` and `?lang=en`. An explicit choice is stored in the first-party `semigallia_lang` cookie and reused when a later request does not name a language. Latvian is the fallback. Polylang is not installed yet. When WordPress cannot serve the standalone 503 page, the web server must choose `503.html` or `503-en.html` from that same query value and cookie, without a redirect, and mark the response `Cache-Control: private, no-store` and `Vary: Cookie`.
- Homepage titles, meta descriptions, and the social image are edited under Semigallia → SEO iestatījumi. The crawlable homepage URLs are `/?lang=lv` and `/?lang=en`. Do not canonicalize the English homepage to the Latvian one. Production must leave Settings → Reading → “Discourage search engines from indexing this site” unchecked. `development` and `staging` environments send `noindex` and disallow crawling; the local environment does not.
- Static files under `wp-content` use `Cache-Control: public, max-age=604800`. The same files use `public, max-age=31536000, immutable` when the URL contains `ver=`, which theme assets do through the file modification time. Do not apply that policy to HTML, `wp-admin`, the REST API, or maintenance responses. Production hosting needs the same static-file rules. The local copy is in `docker/apache/favicon.conf`.

- Do not modify the production site at https://semigallia.lv/ or its hosting account.
- WordPress core and MariaDB data stay in Docker volumes. Commit the theme, the club plugin, and project configuration only.
- Never commit `.env`, database dumps, or API keys.
- The public landing page design is not started. Wait for the logo and an explicit request before implementing the visual design.
- Keep member data in the `semigallia-core` plugin, not in the theme, when that feature is built.
- Latvian and English are required later. Do not install a language plugin until that choice is reviewed. The free Smash Balloon Social Photo Feed plugin (`instagram-feed`) is the approved Instagram source. It lives in the WordPress Docker volume, not in Git. See `docs/instagram.md`.
- Place the temporary group photo at `wp-content/themes/semigallia/assets/images/hero.webp` when the file is available.
- Run Docker Compose from WSL Ubuntu. The Docker CLI is not installed on Windows.
- `docker compose down` keeps named volumes. `docker compose down -v` deletes the local database and WordPress files.

## Visual fidelity

The approved design mockups in `docs/design/` are the authoritative visual reference for the website.

The mockups are not merely a source of inspiration. They must be reproduced as accurately as technically possible.

### Before implementing a section

Analyze the corresponding design reference and identify:

- Section dimensions and aspect ratio.
- Relative widths of content areas.
- Horizontal and vertical alignment.
- Element positions and proportions.
- Margins, padding, and spacing.
- Typography, font weight, font size, and line height.
- Background colors and textures.
- Image dimensions, cropping, and positioning.
- Gradient direction, opacity, and transition boundaries.
- Decorative elements, including their shape, size, color, and position.
- Border widths and corner radii.

Do not independently redesign, simplify, or reinterpret approved visual elements.

### Implementation rules

- Use the approved color palette from `docs/design-specification.md`.
- Preserve the original visual hierarchy and element proportions.
- Match the typography as closely as possible.
- Do not replace decorative ornaments with generic or simplified alternatives.
- Do not introduce additional gradients, shadows, borders, or visual effects unless they exist in the reference.
- Do not excessively crop, zoom, blur, or fade images.
- Preserve the balance between content and negative space.
- Use responsive layouts that preserve the approved design intent at different viewport sizes.
- If an exact visual asset is unavailable, report it and request approval before using a substitute.

### Mandatory visual verification

After implementing or modifying a section:

1. Capture a screenshot of the actual rendered website using a browser.
2. Compare the screenshot with the approved reference at equivalent viewport widths and display scales.
3. Inspect typography, colors, spacing, proportions, alignment, image cropping, gradients, and decorative elements.
4. Identify and correct visible discrepancies.
5. Repeat the screenshot comparison after corrections.
6. Verify desktop, tablet, and mobile layouts.
7. Present the final screenshot to the user for approval.

Do not consider a section complete merely because it is functional or visually similar.

If an exact reproduction is not technically possible, explain the limitation and propose alternatives. Do not silently substitute your own design decisions.

Wait for explicit user approval before implementing the next website section.

### Comparing an implementation with a mockup

When comparing an implementation against an approved design mockup, always normalize both images to equivalent viewport widths before evaluating visual fidelity.

Measure and compare relative element dimensions and positions as percentages of the viewport or section width.

Do not rely exclusively on absolute pixel values when the design reference and implementation screenshots have different resolutions.

Never silently replace the approved full-width layout with a narrow centered content container.

The approved mockup takes precedence over generic layout conventions and personal design preferences, except where accessibility or technical limitations require an explicitly approved adjustment.
