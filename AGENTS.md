# Cobble & Candle

Roots Sage 11 theme (Blade, Acorn, Tailwind v4, Vite) for a multi-location restaurant group. The repo root is the theme folder `wp-content/themes/cobbleandcandle`. Owner: Matt Hummel (https://matthummel.com).

The build spec is `docs/mockups/HANDOFF.md` (static mockups in `docs/mockups/`). Project rules: `.cursor/rules/cobbleandcandle-project.mdc`.

## Local

- WordPress Studio site: `~/Studio/cobbleandcandle` (theme symlinked as `cobbleandcandle`). Use `studio wp … --path ~/Studio/cobbleandcandle`.
- `composer install`, then `npm install` and `npm run build` (required: no Vite manifest = white screen). `npm run dev` for HMR.
- Core plugin blocks: `cd plugins/cobbleandcandle-core && npm install && npm run build` (`@wordpress/scripts`, output `build/`, gitignored). Without it the blocks have no editor (the generic no-build editor was retired in 1.11.0) and the Interactivity store is missing. `pack-theme.sh` refuses to pack without it.
- Vite `base` is `/wp-content/themes/cobbleandcandle/public/build/`; keep it in sync with the folder name.
- After Blade edits: `studio wp acorn view:clear --path ~/Studio/cobbleandcandle`.
- Mockups: `cd docs/mockups && python3 -m http.server 8765`.

## Standards

- PHP style: `vendor/bin/pint`. WordPress review: `wp-review` (CI: `python3 .github/scripts/wp-review`).
- Checklist: `.github/review-checklist.md`. Branch + PR; never push to `main`.
- Rules: `.cursor/rules/*.mdc` is the source; run `sync-rules` to mirror into `.claude/`.

## Deploy

Merging to `main` runs `.github/workflows/deploy-theme.yml`: Composer (no dev) + `npm run build`, then the GitHub Release `theme-latest` gets `cobbleandcandle.zip`. Install that zip on the site, press **Update Cobble & Candle Core** if the dashboard shows it (any release that raises `CORE_MIN_VERSION`, such as 1.10.0), then purge the cache. `docs/`, `.claude/`, and other dev files are left out of the zip. If the host answers the upload with `413` (the demo site's nginx refuses bodies over about 1 MB; measure with `scripts/probe-upload-limit.py`), upload the zip with File Manager or SFTP and extract it in `wp-content/themes/` instead (docs/guide/troubleshooting.md).

The demo bar (business-type and style switchers, "Get this theme", the creator strip) is the separate plugin `plugins/cobbleandcandle-demo-bar`, zipped by `.github/scripts/pack-demo-bar.sh` into `cobbleandcandle-demo-bar.zip` (on the Release and `theme-latest`, never in the theme zip, never on Freemius). Install it on the demo site only. The theme must not contain any demo bar code.

## Gotchas

- Requires WordPress 6.9 (block bindings on custom block attributes). Open-now status, the location switcher and the Full Menu filters use the Interactivity API: shared store `cobbleandcandle/site` in `plugins/cobbleandcandle-core/js/site-store.js` (module `@cobbleandcandle/site`). Never give it client-side state defaults; they overwrite the server state. Alpine is gone (1.10.0): every interactive block has a store in the Core plugin (`js/*.js` shared modules, `blocks/<name>/view.js`). Values a getter computes in JS need a `wp_interactivity_state()` closure in the Blade view too, or the server renders them as missing.

- WordPress caches the theme's `patterns/` file list. After adding or renaming a pattern file locally:
  `studio wp eval 'wp_get_theme()->delete_pattern_cache();' --path ~/Studio/cobbleandcandle`
  (or set `define('WP_DEVELOPMENT_MODE', 'theme');` in the local `wp-config.php`).
- Core-block styling that must beat WordPress global styles lives in `resources/css/core-blocks.css`,
  which is imported **without** a CSS layer. Layered rules always lose to WordPress's unlayered CSS.
- Demo content: `studio wp cobbleandcandle seed --path ~/Studio/cobbleandcandle` (Core plugin active).
- Blocks that read the current page (Page Hero, Location Details, Event Details) use `App\context_post()`:
  the queried object on the front end, the global post in the editor preview (`?post_id=` is passed by
  `plugins/cobbleandcandle-core/blocks/_shared/server-preview.js`). Interactivity directives in block views need a `data-wp-interactive` ancestor in the block itself, and the block needs `supports.interactivity`.
- Location and Events pages are post type archives (`/locations/`, `/events/`), rendered by
  `templates/archive-cobble_location.html` and `archive-cobble_event.html`. A Page with the same slug is shadowed.
- Forms post to `admin-post.php` handlers in the Core plugin (`cobble_inquiry`, `cobble_reservation`, `cobble_contact`)
  and redirect back with `?inquiry=` / `?reservation=` / `?contact=` = sent | invalid | expired | error.
  Locally a valid submission shows "error" unless a mail catcher is set up.
- OpenTable / Resy booking modes load the location's "Provider booking page" URL in an iframe only after
  the guest clicks; with no URL the panel falls back to call-to-book.
- Translations: `WP="studio wp --path ~/Studio/cobbleandcandle" npm run translate:pot` builds
  `resources/lang/cobbleandcandle.pot` (PHP, patterns, Blade via compiled views, and block.json
  defaults via the generated `resources/lang/block-strings.php`) and the plugin's `.pot`.
  Block settings left at their default render translated; `/reservations/`-style defaults resolve
  to the real page (`App\page_link`). Patterns use `esc_html__()` and `\App\page_link()`.
- Theme JS/CSS are enqueued (handles `cobbleandcandle`, `cobbleandcandle-editor`) and loaded as ES
  modules (`script_loader_tag`); Vite `base` is `./` so fonts resolve in any install path.

## Cursor Cloud specific instructions

Standards come from the Cursor playbook plugin (matthummel-pa/ai-dev-standards-playbook). Do not copy those rules into this repo. When a playbook rule and a project rule disagree, follow this repo for the text domain, local commands, target size, theme switch, and deploy.

The Build runs the playbook `cloud-install.sh`, then `composer install` and `npm ci`. Studio is not on the image. Run pint, phpcs, and `npm run build`. Do not install WordPress unless the task asks. The facts above stay in force.
