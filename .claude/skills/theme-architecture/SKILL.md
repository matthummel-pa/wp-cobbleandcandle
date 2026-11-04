---
name: theme-architecture
description: Theme vs companion plugin split, integration categories for the setup wizard and settings, and packaging and escaping rules. Use when adding an integration, a setup step, a settings field, or changing the zip build
---

# Theme architecture and packaging

## Separation of concerns
- The theme owns typography, design, layouts and the look. It does not own booking engines, payment processing or ticket logic.
- Domain logic lives in the Core plugin (`plugins/cobbleandcandle-core/`): post types, form handlers, webhooks, calendar sync. `functions.php` only boots Acorn and the preflight check.
- Test on a Studio site or staging before committing: `studio wp plugin install`, `studio wp theme list`, `studio wp theme status`. Do not rely on a `wp theme validate` command; check `theme.json` and patterns with `node` JSON parsing and `php -l`.

## Integration categories
Group third-party settings in the setup wizard and the Theme Settings → More settings page by these categories. Put the logic in the Core plugin and keep the theme to presentation.

1. **Bookings and reservations.** Companion plugin with custom post types. Vectors: Calendly (webhooks, inline embed), Google Calendar (availability sync with service tokens), Amelia or WooCommerce Bookings hooks, OpenTable and Resy (embed after the guest clicks).
2. **Food menus and digital ordering.** Block patterns plus a secure async cart. Vectors: WooCommerce for native ordering, OpenTable for table management embeds, Toast or Square for Restaurants (webhook-driven catalog pull).
3. **Events and ticketing.** Calendar templates, event taxonomies, schema.org `Event`. Vectors: Eventbrite (ticket sync, transaction webhooks), The Events Calendar endpoint wrappers, Zoom or Google Meet links for hybrid events.
4. **Tours and excursions.** Multi-day timeline blocks, operator manifests, map blocks. Vectors: Bokun, FareHarbor, Google Maps or Mapbox.

This repo covers 1 (OpenTable, Resy, iCal, signed webhook), 2 (menu import, order links) and 3 (Event schema, Eventbrite links). Category 4 is not built. Do not add a category that no one has asked for.

Third-party widgets load only after the guest clicks or consents (project hard constraint). Verify each vendor's API and URLs against its own docs before writing code.

## Packaging
- Build the zip with `.github/scripts/pack-theme.sh`. It must leave out `.git`, `.github`, `.cursor`, `.claude`, `node_modules`, `docs`, `tests`, `.env*`, `sass-cache`, logs and other dev files. CI checks the zip contents before a release.
- Required-plugin prompts: this theme installs the bundled Core plugin from the zip itself (no download, so a host upload limit does not matter): once after activation, on the first admin page an administrator opens (`install_core_plugin()` in `app/admin.php`), with the notice and its button as the fallback. It never replaces a running plugin without a click, and offers an update when the plugin is older than `CORE_MIN_VERSION`. Do not add TGM Plugin Activation on top of it.
- Never ship secrets. API keys and webhook secrets are stored in options, never in files, and are masked in the UI.

## Sanitizing and escaping
- Sanitize on input: `sanitize_text_field()`, `esc_url_raw()`, `absint()`, an allowlist check for choices, and `wp_kses_post()` only where HTML is allowed.
- Escape on output: `esc_html()`, `esc_attr()`, `esc_url()`, `wp_kses_post()`. In Blade use `{{ }}`; `{!! !!}` only for values already escaped or built by WordPress (nonce fields, `wp_kses` output, `$wrapper` attributes).
- Every form and admin action needs a nonce and a capability check.
- Setup wizard and settings fields go through `register_setting()` with a `sanitize_callback`.
