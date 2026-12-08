<p align="center">
  <img src="docs/assets/readme/banner.svg" alt="Cobble & Candle — a WordPress block theme for restaurants, taverns and inns" width="100%">
</p>

<p align="center">
  <a href="https://github.com/matthummel-pa/wp-cobbleandcandle/releases/tag/theme-latest"><img alt="Version 1.8.0" src="https://img.shields.io/badge/version-1.8.0-C79A55?style=flat-square"></a>
  <img alt="WordPress 6.9+" src="https://img.shields.io/badge/WordPress-6.9%2B-21759B?style=flat-square&logo=wordpress&logoColor=white">
  <img alt="PHP 8.3+" src="https://img.shields.io/badge/PHP-8.3%2B-777BB4?style=flat-square&logo=php&logoColor=white">
  <img alt="Sage 11" src="https://img.shields.io/badge/Sage-11-525DDC?style=flat-square">
  <img alt="Tailwind CSS v4" src="https://img.shields.io/badge/Tailwind-v4-06B6D4?style=flat-square&logo=tailwindcss&logoColor=white">
  <img alt="Vite 8" src="https://img.shields.io/badge/Vite-8-646CFF?style=flat-square&logo=vite&logoColor=white">
  <a href="https://github.com/matthummel-pa/wp-cobbleandcandle/actions/workflows/wp-review.yml"><img alt="WP Review" src="https://github.com/matthummel-pa/wp-cobbleandcandle/actions/workflows/wp-review.yml/badge.svg"></a>
  <a href="https://github.com/matthummel-pa/wp-cobbleandcandle/actions/workflows/phpstan.yml"><img alt="PHPStan" src="https://github.com/matthummel-pa/wp-cobbleandcandle/actions/workflows/phpstan.yml/badge.svg"></a>
  <a href="https://github.com/matthummel-pa/wp-cobbleandcandle/actions/workflows/zip-smoke.yml"><img alt="Zip smoke test" src="https://github.com/matthummel-pa/wp-cobbleandcandle/actions/workflows/zip-smoke.yml/badge.svg"></a>
  <a href="https://github.com/matthummel-pa/wp-cobbleandcandle/actions/workflows/deploy-theme.yml"><img alt="Deploy theme" src="https://github.com/matthummel-pa/wp-cobbleandcandle/actions/workflows/deploy-theme.yml/badge.svg"></a>
  <a href="LICENSE"><img alt="GPL-2.0-or-later" src="https://img.shields.io/badge/license-GPL--2.0--or--later-5C2A22?style=flat-square"></a>
</p>

# Cobble & Candle

**A WordPress block theme for restaurants, taverns and inns, built from scratch on Sage 11.** Menus with diet filters, live "open now" hours per location, native table and room bookings with two-way iCal sync, events, galleries and a full owner dashboard, all editable in the Site Editor. No page builder, no ACF, no jQuery.

Since 1.8.0 the blocks are moving to WordPress's own block APIs: since 1.11.0 all 33 of them have React editors built with `@wordpress/scripts` (toolbar and sidebar controls, media pickers, variations, block bindings and a real deprecation), and since 1.10.0 every interactive part of the front end runs on the **Interactivity API**. Alpine.js is gone. [What changed and how →](#custom-gutenberg-blocks)

Cobble & Candle is the third product theme in my Sage series, after [Acreline](https://github.com/matthummel-pa/wp-acreline) and [Walkridge](https://github.com/matthummel-pa/wp-walkridge), and the first one built as a **block theme** with a companion content plugin. This README is written for two readers: a restaurant owner deciding whether to buy, and a developer or hiring manager who wants to see how the theme was designed, built and shipped.

| Home (Lampwright) | Menu with the Vegetarian filter on |
| --- | --- |
| [![Home page: location switcher, open-now status, hero and the start of the hours strip](docs/marketplace/screenshots/01-home.jpg)](docs/marketplace/screenshots/01-home.jpg) | [![Full Menu with the Vegetarian chip pressed and "30 dishes hidden across the menus"](docs/marketplace/screenshots/15-menu-diet-filter.jpg)](docs/marketplace/screenshots/15-menu-diet-filter.jpg) |
| **Room with live calendar** | **Full Menu block in the editor** |
| [![Room page with photos, check-in details, nightly rate and an availability calendar](docs/marketplace/screenshots/06-room-booking.jpg)](docs/marketplace/screenshots/06-room-booking.jpg) | [![Block editor with the Full Menu block selected: layout buttons in the block toolbar, variations and Layout, Tools and Ordering panels in the sidebar](docs/marketplace/screenshots/e-full-menu.jpg)](docs/marketplace/screenshots/e-full-menu.jpg) |

<p align="center"><a href="docs/marketplace/styles.jpg"><img src="docs/marketplace/styles.jpg" alt="The four style variations: Lampwright, Ember & Arch, Ashlar & Iron and Daylight" width="100%"></a></p>

> The shots above, the editor shots below and the theme's `screenshot.png` were retaken on 7 December 2026 from a running install of 1.8.0 (WordPress 7.1.5, PHP 8.3, the demo content from `wp cobbleandcandle seed`). So was the phone shot `m-home.jpg`. The full set (63 images: desktop, mobile, admin and every style) is in [`docs/marketplace/screenshots/`](docs/marketplace/screenshots/); the ones not named here date from earlier releases.

## At a glance

| | |
| --- | --- |
| **What it is** | A GPL block theme plus the **Cobble & Candle Core** plugin, sold as one zip and installed in two clicks |
| **Product page** | [matthummel.com/wordpress/restaurants/cobble-candle](https://matthummel.com/wordpress/restaurants/cobble-candle/): features, pricing and the live demo |
| **Who it is for** | Independent restaurants, taverns and B&Bs with one to several locations |
| **Stack** | WordPress 6.9+ block theme · Sage 11 · Acorn 6 · Blade · Tailwind CSS v4 · Vite 8 · PHP 8.3 · `@wordpress/scripts` (React block editors) · Interactivity API |
| **Size** | 33 server-rendered blocks plus the AI concierge block · 15 templates · 13 patterns · 4 style variations · 78 Blade views |
| **Custom Gutenberg** | All 33 blocks with React editors (see [the block list](#custom-gutenberg-blocks)) · 5 block variations · 1 block deprecation · a `cobbleandcandle/location` block bindings source · a shared Interactivity API store |
| **Content model** | 7 post types in the plugin (location, dish, event, room, booking, message, ticket) and 3 taxonomies (menu, menu section, gallery); survives a theme switch |
| **Quality gates** | `wp-review` on changed lines · PHPStan level 5 in CI · a zip smoke test that installs the release zip on PHP 8.3–8.5 with WordPress 6.9 and the latest release · Laravel Pint · CodeRabbit review on PRs · Lighthouse SEO and accessibility 100 and zero axe-core violations in four styles (measured at 1.0.0) |
| **Ship** | Merge to `main` → GitHub Actions builds the theme and the Core plugin's blocks and publishes `cobbleandcandle.zip` on the `theme-latest` release |
| **Built** | 1.0.0 on 2–3 October 2026 (37 pull requests); 1.8.0, the React block pilot, on 7 December 2026 |

## Contents

- [Why I built it](#why-i-built-it)
- [Features](#features)
- [Custom Gutenberg blocks](#custom-gutenberg-blocks)
- [Architecture](#architecture)
- [How it was built](#how-it-was-built)
- [Engineering practices](#engineering-practices)
- [What I learned](#what-i-learned)
- [Local development](#local-development)
- [Deploy](#deploy)
- [Repo map](#repo-map)
- [Related repos](#related-repos)
- [Credits and license](#credits-and-license)

## Why I built it

Marketplace restaurant themes almost always ship a page builder, static opening hours, a third-party booking widget and no structured data. Owners end up editing in Elementor, pasting hours into a text block, and paying a monthly fee for a reservation iframe. Cobble & Candle takes the opposite position:

- **Content outlives the theme.** Locations, menus, events, rooms and bookings live in a plugin, so a redesign never destroys a menu.
- **Hours are data.** Each location has weekly windows and holiday exceptions. The theme computes "Open now · until 10 pm" client-side from the site timezone, so a cached page is still right.
- **Bookings are native.** Table requests and room bookings are posts with statuses, emails and a dashboard, or you can point the button at OpenTable, Resy or a phone number.
- **The Site Editor is enough.** Every page is blocks and templates; the four styles are `theme.json` variations, not separate themes.

| | Cobble & Candle | Typical marketplace restaurant theme |
| --- | --- | --- |
| Editing | Site Editor, 33 purpose-built blocks | Elementor or a page builder |
| "Open now" and holiday hours | Live, per location | Static text |
| Diet filters and allergen key | Built in | Rare |
| Table bookings | Native form, OpenTable/Resy, or call | Third-party widget only |
| Rooms with availability and iCal sync | Built in | Separate booking plugin |
| Restaurant / Menu / HotelRoom schema | Built in, joins Yoast and Rank Math graphs | Usually none |
| Accessibility | WCAG 2.2 AA tested, RTL | Rarely tested |

## Features

<details open>
<summary><strong>For guests</strong></summary>

- **Three demos in one theme**: Restaurant, Tavern and B&B home pages, each paired with a style (Lampwright, Ashlar & Iron, Daylight). A page declares its kind and gets the matching look, call to action and mobile bar order.
- **Menus** with tabs, sections, prices and sizes, chef's picks, diet tags and an allergen key. Diet chips, an "avoid allergens" filter and search narrow the menu without a reload (Interactivity API), and the menu follows the guest's chosen location. List or photo layout, print buttons. Menus are real indexable text.
- **Live hours**: "Open now", "Opens at 5 pm", "Closed for the holiday", per location, with 12/24-hour display. Worked out in PHP for the first paint, then kept current in the browser so cached pages stay right.
- **Locations explorer** with a remembered location choice, hours, map link and directions; location-aware header and footer.
- **Reservations**: native request form with seating slots computed from hours, or hand off to OpenTable, Resy or a phone call.
- **Rooms & stays**: nightly and weekend prices, minimum stay, amenities, a live availability calendar and a booking request. **Stay & dine** adds a dinner table on the first night.
- **Events** with Event schema, an archive and a home strip; **gallery grid and mosaic** with a keyboard-friendly lightbox; **reviews**, **private dining**, **story**, **timeline** and **values** blocks for the About page.
- **Mobile bar** with Call, Directions, Book (or Stay) always one thumb away.
- **AI House Concierge** (off by default): an "Ask the house" chat that answers only from the site's own menus, hours, rooms and events, with a daily question limit. Needs WordPress 7.0 and a connected AI provider.
</details>

<details>
<summary><strong>For owners</strong></summary>

- **Setup wizard** (Settings → Theme Settings): seven steps from a fresh install to a working site, including an optional Eventbrite connection, with one-click demo import. No WP-CLI needed.
- **Branded admin screens** for Locations, Menus, Dishes, Events, Rooms, Bookings and Messages; dishes edit in the block editor with a Price & details panel.
- **Menu CSV import and export** with a preview step; nothing is ever deleted by an import.
- **Bookings dashboard**: dates, guests, totals, dinner add-on, status; Confirm or Cancel sends the guest email. Phone bookings can be added by hand.
- **Messages**: every table request, inquiry and contact message is saved in the dashboard as well as emailed, so a mail outage never loses a guest.
- **Status & logs** (Tools → Cobble & Candle status): health checks (PHP, WordPress, permalinks, timezone, HTTPS, cron), test email, event log, system report for support.
- **Brand settings**: logo, brand line, year established, currency, social profiles, clock format. The crest uses the owner's initial and year, so every site gets its own mark.
- **AI helpers you review first** (optional, WordPress 7.0 and an AI provider): fill missing dish descriptions, diet tags and allergens during a menu import, turn a sentence into holiday-hours rows, and draft a reply to a guest. Nothing is saved or sent until you say so.
- **Privacy**: bookings and messages join WordPress's personal-data export and erase tools; old messages are deleted automatically (default 12 months).
</details>

<details>
<summary><strong>Search, accessibility, languages</strong></summary>

- **AI search and assistants.** `/llms.txt`, `/llms-full.txt` and one-subject files (`/llms-menu.txt`, `/llms-rooms.txt`, `/llms-events.txt`) generated from your live places, hours, menus, rooms and events; a robots.txt policy for the published AI crawlers (search and assistant ones, training ones); and eight WordPress Abilities (WordPress 6.9+) for AI assistants, for example through the MCP Adapter. Six only read (venue and open now, menu with diet and allergen filters, events, rooms, room availability, offerings search). The two that send a table or room request are off until the owner turns them on, and go through the same checks, emails and rate limits as the forms. See [docs/guide/ai-search.md](docs/guide/ai-search.md) and [docs/guide/ai.md](docs/guide/ai.md).
- **Schema graph** per page: Restaurant (hours including holidays, geo, cuisine, price range, reservations), Menu → sections → dishes, Event, HotelRoom with nightly offers, BreadcrumbList, Organization, WebSite. Joins the Yoast SEO and Rank Math graphs instead of duplicating them; prints its own meta, Open Graph and Twitter tags when no SEO plugin is active.
- **WCAG 2.2 AA**: Lighthouse accessibility 100 and zero axe-core violations across the demo pages in all four styles. Focus-trapped drawer and lightbox, 44 px targets, reduced motion, visible focus, labelled forms with clear errors.
- **Right-to-left** languages (Arabic, Hebrew, Farsi). Every string translatable; `.pot` files and `wpml-config.xml` ship with the theme; block strings are extracted by a small Node script.
</details>

<details>
<summary><strong>Under the hood</strong></summary>

- Block theme on **Sage 11** (Blade, Acorn 6, Tailwind v4, Vite 8). Blocks are registered by the Core plugin from `block.json` (apiVersion 3); the theme renders them with Blade views, so the plugin stays presentation-free.
- **React block editors** for the converted blocks, built with `@wordpress/scripts`. Every block stays dynamic, so saved pages never hit a block validation error. Details in [Custom Gutenberg blocks](#custom-gutenberg-blocks).
- **Interactivity API** for every interactive part: open-now status, the location switcher, menu filters and tabs, the booking forms and room calendar, the gallery lightbox, the mobile drawer, the journal filters, share buttons and the newsletter form. No Alpine, no jQuery; each store loads only on pages that use it.
- **No page builder, no ACF, no jQuery** on the front end.
- **Fonts are bundled**; pages make no Google Fonts requests.
- **Unique `cobble_` prefix** on every function, hook, option, post type, meta key and handle, with a one-time automatic migration from the earlier `cc_` names (URLs, `.ics` links and the saved-location cookie keep working).
- Caching-friendly: the server renders the first paint with the right status, and the Interactivity store recomputes it every minute in the site's timezone, so LiteSpeed or WP Rocket pages never show stale "open now" text.
</details>

## Custom Gutenberg blocks

All 33 blocks live in the Core plugin as `block.json` files (apiVersion 3) and are rendered on the server by the theme's Blade views. Until 1.8.0 every one of them used a single generic editor: an auto-built sidebar plus a `ServerSideRender` preview. 1.8.0 piloted proper React editors on four blocks, 1.9.0 and 1.10.0 added eleven more, and 1.11.0 converted the last 18 and retired the generic editor. **All 33 blocks now have their own editor**, and every interactive front end runs on the Interactivity API.

| Block | What the editor gives you | Front end |
| --- | --- | --- |
| **Full Menu** | List/photos switch in the block toolbar; Layout, Tools, Ordering, and Allergens and print panels; a live server preview; four variations (Full menu, Photo menu, Simple list, Takeaway menu) | Interactivity API: diet chips (AND logic), "hide dishes containing", search, tabs, section scrollspy, print. Follows the guest's chosen location |
| **Hours Strip** | Tonight note and "All locations" link in the sidebar, live preview | Reads the shared `cobbleandcandle/site` store, so tonight's status, address and phone change with the location switcher |
| **Location Details** | Location chooser (Automatic or a specific place), reserve button label and link; a variation for "own booking page" | Reserve link and label can be bound to location fields |
| **CTA Band** | Heading and buttons typed on the canvas with `InnerBlocks`; HTML anchor support | Rendered by Blade from the inner blocks |
| **Reservations** | Notes and phone-hours line; "Add a location" empty state | Table request form (dates, seatings, party size) as a block store filled by the server; house cards follow the shared site store; booking iframes load only on request |
| **Room Details** | Notes, number of other rooms | Availability calendar, stay picker with minimum and maximum stay, weekend pricing, dinner time; photo strip on the shared gallery store |
| **Gallery Grid** | Photo picker in the toolbar and sidebar, with thumbnails | Shared `cobbleandcandle/gallery` store: category chips and a `<dialog>` lightbox with keyboard and focus return |
| **Site Header** | Reserve and Order buttons, utility bar switch | Mobile drawer: focus trap, inert page, scroll lock, Esc, focus return |
| **Menu Teaser** | Heading, dishes per menu, links, specials board | ARIA tabs with roving tabindex; server-side derived state renders the first tab selected |
| **Events Archive** | Featured event, empty message, regulars, specials board | Type filter chips; server-side derived state |
| **Locations Explorer** | Reserve button; "Add a location" empty state | House buttons drive the shared site store |
| **Mobile Action Bar** | Links, with a note that it only shows on phones | Call and Directions follow the visitor's location |
| **Journal** | Heading and which parts show | Categories, sort, search and paging swap posts in place, with history and focus handling |
| **Post Article** | Which parts show; closing call to action | Reading progress bar; shared share and newsletter stores |
| **Newsletter** | Link to its settings, live preview | Shared `cobbleandcandle/newsletter` store: sends in place, falls back to a normal post |
| **Hero, Story, Reviews, Private Dining** | Copy typed on the canvas as core blocks (`InnerBlocks`), photo picker and the block's own settings in the sidebar | Rendered by Blade around the inner blocks; saved markup is unchanged from before 1.11.0, so no deprecation was needed |
| **Fourteen data blocks** (Signature Dishes, Contact Form, Event Details, Upcoming Events, Gallery Mosaic, Houses, Latest from the Journal, Page Not Found, Page Hero, Press and Diner Quotes, Rooms, Site Footer, Timeline, Values) | Grouped sidebar panels from one shared helper (`blocks/_shared/blocks.js`): media pickers, category and placeholder-art selects, ranges, live server preview | Server-rendered, no JavaScript |

| The Hours Strip and Location Details editors | Variations in the inserter |
| --- | --- |
| [![Hours Strip selected in the editor, with its Tonight note and All locations link settings](docs/marketplace/screenshots/e-hours-strip.jpg)](docs/marketplace/screenshots/e-hours-strip.jpg) | [![Block inserter searched for "menu", showing Full Menu, Photo Menu, Simple Menu and Takeaway Menu](docs/marketplace/screenshots/e-inserter-variations.jpg)](docs/marketplace/screenshots/e-inserter-variations.jpg) |
| [![Location Details selected, with the location chooser and reserve button settings](docs/marketplace/screenshots/e-location-details.jpg)](docs/marketplace/screenshots/e-location-details.jpg) | |

### How they are built

- **`@wordpress/scripts`** builds `plugins/cobbleandcandle-core/blocks/*` into `build/` (`npm run build` in the plugin). A small webpack extension adds the shared stores (site, gallery, share, newsletter) as script modules of their own, so they are never copied into each block's bundle ([`webpack.config.js`](plugins/cobbleandcandle-core/webpack.config.js)).
- **Dynamic by default.** The blocks keep rendering on the server, so a change to the Blade view never invalidates saved content:

  ```js
  // blocks/full-menu/index.js
  registerBlockType( metadata.name, {
  	edit: Edit,
  	// Dynamic: the theme renders it (resources/views/blocks/full-menu.blade.php); view.js runs the filters.
  	save: () => null,
  } );
  ```

- **One real deprecation.** The CTA Band used to save only its inner blocks. To give it an anchor it now saves a wrapper too, and [`deprecated.js`](plugins/cobbleandcandle-core/blocks/cta-band/deprecated.js) upgrades old bands in place the next time the page is opened, with no "unexpected content" warning:

  ```js
  const v1 = {
  	supports: { html: false, align: [ 'full' ] },
  	save() {
  		return <InnerBlocks.Content />;
  	},
  };
  export default [ v1 ];
  ```

- **Block bindings.** [`includes/bindings.php`](plugins/cobbleandcandle-core/includes/bindings.php) registers a `cobbleandcandle/location` source, so a core Paragraph, Heading, Button or Image can show a location's name, address, phone, today's hours or booking link. WordPress 6.9 lets custom blocks opt in too, and Location Details binds its own reserve button:

  ```php
  add_filter( 'block_bindings_supported_attributes_cobbleandcandle/location-details', 'cobble_location_details_bindable' );
  ```

  ```json
  "metadata": { "bindings": { "reserveUrl": { "source": "cobbleandcandle/location", "args": { "key": "booking_url" } } } }
  ```

  The source only reads published, non-protected locations, so a chosen ID never leaks a draft.

- **Interactivity API, server first.** The `cobbleandcandle/site` store ([`js/site-store.js`](plugins/cobbleandcandle-core/js/site-store.js)) owns the current location and each location's open/closed status. PHP fills its state and renders the directives, so the first paint is right with JavaScript off; the store then applies the visitor's saved location and recomputes the status every minute in the site's timezone. The theme's views just bind to it:

  ```blade
  <section {!! $wrapper !!} data-wp-interactive="cobbleandcandle/site" data-wp-init="callbacks.boot">
    <p data-wp-text="state.loc.address">{{ $current['address'] }}</p>
  ```

- **Derived state on the server too.** Where a store computes a value with a getter (Menu Teaser's selected tab, Events Archive's chosen filter), the Blade view registers the same logic as a `wp_interactivity_state()` closure, so WordPress renders the right `aria-selected`, `tabindex` and `hidden` values before any script runs.
- **Shared stores for shared partials.** The share row and the newsletter form appear in several blocks, so their stores (`@cobbleandcandle/share`, `@cobbleandcandle/newsletter`) are script modules of their own that the partial enqueues only when it renders.

## Architecture

<p align="center"><img src="docs/assets/readme/architecture.svg" alt="Architecture diagram: WordPress block templates hand off to Acorn, the App namespace and Blade views with Vite assets; the Core plugin owns content and the Site Editor owns layout; forms, iCal sync and the SEO graph sit beside them; CI reviews, builds and publishes one release zip" width="100%"></p>

**Request path.** WordPress resolves a block template from `templates/`. Each Cobble & Candle block's render callback hands off to a Blade view through Acorn, with helpers from `app/` (current location, kind, brand, menus, hours). Vite builds the Tailwind v4 token sheet and the JS bundle; `theme.json` and the three `styles/*.json` variations map the same tokens for the Site Editor.

**Theme ↔ plugin split.** The rule is simple: *the plugin owns data, the theme owns pixels.*

| Layer | Owns | Lives in |
| --- | --- | --- |
| **Cobble & Candle Core** (plugin) | Post types, meta, settings, forms, emails, bookings, iCal, CSV import, SEO graph, wizard, status page, WP-CLI, uninstall | `plugins/cobbleandcandle-core/` |
| **Theme `app/`** | Reading plugin data safely (every helper returns empty data when the plugin is off), kinds, blocks' render callbacks, placeholder art sprite, brand, style direction | `app/*.php` |
| **Core plugin blocks** | `block.json` per block, React editors for every block, Interactivity view modules, the shared `cobbleandcandle/site` store, the bindings source | `plugins/cobbleandcandle-core/blocks/`, `js/`, `includes/bindings.php` |
| **Theme views** | 78 Blade templates: one per block plus partials | `resources/views/` |
| **Site Editor** | 15 HTML templates, header and footer parts, 13 patterns, 4 style variations | `templates/`, `parts/`, `patterns/`, `styles/`, `theme.json` |

**Extension points.** 17 filters and 3 actions are documented in [docs/guide/developers.md](docs/guide/developers.md): currency and money formatting, booking slot step and last seating, per-form rate limits, trusted client IP behind a proxy, amenity and topic lists, schema nodes, breadcrumb trail, and a `cobble_log` action that any error tracker can hook. One public REST route (`/cobbleandcandle/v1/rooms/{id}/availability`) returns booked nights and prices and never guest data.

## How it was built

The theme went from an empty Sage scaffold to a packaged 1.0.0 in **37 pull requests over two days** (2–3 October 2026). Each PR was small enough to review in one sitting and shipped in roughly this order:

| Phase | PRs | What landed |
| --- | --- | --- |
| **Foundation** | #1–#3 | Sage 11 + wp-dev-kit scaffold; block-theme tokens and three style variations; header and footer blocks; the Core plugin content model with location-aware header and footer |
| **Pages** | #4–#9 | Home blocks and pattern; inquiry form; inner pages (menu, reservations, locations, events, gallery, about, 404); responsive and product-audit fixes |
| **Owner tools** | #10–#13 | Brand settings and live open-now; SEO schema graph and share tags; translation and portability; packaging for sale (bundled plugin, licences, blog template) |
| **Rooms & stays** | #14–#18 | Booking engine; rooms page and room page with live calendar; Stay & dine; mobile Stay button; clean ship zip |
| **Hardening** | #19–#23 | Batched menu query and shared placeholder art; forms that never lose a message, stable choice keys, client-IP filter; crawlable gallery; CSV import/export; branded admin |
| **Operations** | #24–#29 | Daylight style; setup wizard with demo import; RTL; Status & logs with `cobble_log`; dishes in the block editor; marketing README, owner guide, support, security and brand docs |
| **1.0.0** | #30–#37 | Unique `cobble_` prefix with automatic migration; blocks registered in Core and rendered by the theme; three demos with a kind switcher; demo bar; above-the-fold hero |
| **After 1.0** | 1.1–1.7 | Installs that work on hosts with a 1 MB upload limit, the demo bar as its own plugin, footer legal links and payments, AI search files and assistant tools, optional AI helpers and the guest concierge (see [CHANGELOG.md](CHANGELOG.md)) |
| **1.8.0** | #115 | React editors for four blocks, Interactivity API for hours, the location switcher and menu filters, variations, a deprecation and block bindings; WordPress 6.9 minimum |
| **1.9.0–1.11.0** | #117, #119, #120 and batch 3 | Every remaining block on a React editor in three batches, Alpine.js removed, the generic no-build editor retired |

The two `feat!` PRs (#30, #31) were the only breaking changes, both made before 1.0.0 so the public contract (prefix, block ownership) is stable from the first release. The mockups that drove the build are kept in [`docs/mockups/`](docs/mockups/) with the original handoff spec.

## Engineering practices

- **Branch, PR, review.** `main` is release-only. Every change went through a `feat/`, `fix/` or `docs/` branch and a pull request; nothing was pushed to `main` directly.
- **Changed-lines WordPress review.** [`wp-review`](https://github.com/matthummel-pa/wp-dev-kit) runs locally and in CI ([`wp-review.yml`](.github/workflows/wp-review.yml)) on the lines a PR touches: escaping, sanitizing, nonces, `$wpdb->prepare()`, i18n, deprecations and Blade `{!! !!}`.
- **Security by default.** Every form and admin action checks a nonce **and** a capability; the REST route has a permission callback; public forms carry a honeypot and a per-IP rate limit; booking requests lapse after 48 hours; guest data is visible to Editors and Administrators only and never written to the log. See [SECURITY.md](SECURITY.md).
- **Formatting and static analysis.** Laravel Pint for PHP style and PHPStan at level 5 (`phpstan.neon.dist`) on the theme and plugin, run on every pull request by [`phpstan.yml`](.github/workflows/phpstan.yml). CodeRabbit reviews each PR as a second reader.
- **The release zip is tested, not just built.** [`zip-smoke.yml`](.github/workflows/zip-smoke.yml) builds the zip the way a release does, installs it into a clean WordPress (PHP 8.3, 8.4 and 8.5; WordPress 6.9 and the latest release), seeds the demo, loads real pages and wp-admin, and fails on any PHP notice or missing asset. A second job breaks the install on purpose and checks the preflight explains it.
- **Accessibility and SEO as acceptance criteria.** Lighthouse 100 for SEO and accessibility, and zero axe-core violations, were checked in all four styles before packaging.
- **Reproducible release.** [`deploy-theme.yml`](.github/workflows/deploy-theme.yml) installs Composer without dev packages, builds assets with Node 22, packs the theme zip and the companion plugin zip, and publishes both on the `theme-latest` release. `docs/`, `.claude/`, tests and config files are excluded from the zip.
- **Documentation as part of the product.** Owner guide ([docs/guide/](docs/guide/)), [CHANGELOG.md](CHANGELOG.md) in Keep a Changelog format, [CONTRIBUTING.md](CONTRIBUTING.md), [SUPPORT.md](SUPPORT.md), [BRAND.md](BRAND.md) and [CREDITS.md](CREDITS.md).

## What I learned

1. **A block theme and Sage get along.** Acorn boots inside a block theme as happily as a classic one; `block.json` + a Blade render view is a clean split between what the editor knows and what the browser gets.
2. **Put content in a plugin from day one.** Moving post types out of the theme later is painful. Starting with the Core plugin made the "survives a theme switch" promise free.
3. **Compute time-sensitive text in the browser.** "Open now" rendered in PHP is wrong the moment a page cache stores it. Printing hours as JSON and computing status client-side in the site timezone fixed a whole class of bugs.
4. **Prefix early, migrate once.** Renaming `cc_` to `cobble_` before 1.0.0 cost a 263-line migration module and a cookie fallback. Doing it after release would have cost support tickets forever.
5. **Never lose a guest message.** Email fails silently on cheap hosts. Saving every submission as a post first, then emailing, turned "did you get my booking?" from a mystery into a dashboard row.
6. **Rate limits need a real IP.** Behind Cloudflare every visitor shares one address. A `cobble_client_ip` filter with documented proxy guidance was the honest answer; trusting headers by default is a hole.
7. **iCal is simpler than booking APIs.** Two-way `.ics` sync with Airbnb, Booking.com and Vrbo on an hourly cron covers the B&B case without a single OAuth flow.
8. **A wizard beats a README.** The five-step setup with demo import removed most of the install instructions and all of the WP-CLI requirement.
9. **Style variations are cheap; themes are expensive.** Four looks from one `theme.json` and three `styles/*.json` files, all sharing tokens, means one bug fix lands in every style.
10. **RTL is a token problem.** Logical properties and a direction-aware sprite made RTL support a day's work rather than a fork.
11. **Status pages pay for themselves.** Health checks for permalinks, timezone, HTTPS and cron answer the first three support questions before they are asked.
12. **Join the SEO graph, do not fight it.** Adding nodes to Yoast's and Rank Math's `@graph` instead of printing a second JSON-LD block avoids duplicate entities and keeps the owner's SEO plugin in charge.

## Local development

**Requirements:** PHP 8.3+, Composer 2, Node 22+, a local WordPress (I use [WordPress Studio](https://developer.wordpress.com/studio/) at `~/Studio/cobbleandcandle`).

```bash
git clone https://github.com/matthummel-pa/wp-cobbleandcandle.git
cd wp-cobbleandcandle
composer install
npm install
npm run build
(cd plugins/cobbleandcandle-core && npm install && npm run build)
```

The Core plugin's editor and Interactivity scripts are built with `@wordpress/scripts` into `plugins/cobbleandcandle-core/build/` (gitignored). WordPress 6.9 or newer is required.

Link the repo into `wp-content/themes/cobbleandcandle` (the folder name must match the Vite `base`) and link or copy `plugins/cobbleandcandle-core` into `wp-content/plugins/`. Then:

```bash
npm run dev
```

```bash
wp cobbleandcandle seed
```

Useful commands:

| Task | Command |
| --- | --- |
| Hot reload | `npm run dev` |
| Production build | `npm run build` |
| Core plugin blocks | `npm run build` (or `npm run start`) in `plugins/cobbleandcandle-core` |
| PHP style | `vendor/bin/pint` |
| WordPress review on changed lines | `wp-review` (from [wp-dev-kit](https://github.com/matthummel-pa/wp-dev-kit)) |
| Static analysis | `phpstan analyse` |
| Translation template | `npm run translate` |
| Clear compiled Blade views | `wp acorn view:clear` |
| Refresh the pattern cache after adding a pattern | `wp eval 'wp_get_theme()->delete_pattern_cache();'` |

Project conventions for people and AI agents live in [AGENTS.md](AGENTS.md); the full contributor flow is in [CONTRIBUTING.md](CONTRIBUTING.md).

## Deploy

1. Merge a reviewed PR into `main`.
2. [`deploy-theme.yml`](.github/workflows/deploy-theme.yml) runs Composer (no dev), `npm run build`, packs `cobbleandcandle.zip` (with the Core plugin bundled inside) and `cobbleandcandle-core.zip`, and updates the [`theme-latest`](https://github.com/matthummel-pa/wp-cobbleandcandle/releases/tag/theme-latest) release.
3. On the site: **Appearance → Themes → Add New → Upload Theme**, choose the zip, **Replace current with uploaded**, then purge the page cache. Content lives in the plugin and database, so updates never touch it.
4. When the release raises the Core version the theme needs (1.10.0 does), the dashboard shows **Update Cobble & Candle Core**. Press it: until then the newer interactive features stay off (the mobile drawer keeps a small fallback).

For a first install the theme installs and activates Cobble & Candle Core by itself the first time an administrator opens the dashboard, then opens the setup wizard. If the host does not allow that, a notice offers **Install & activate Cobble & Candle Core** as a button. Full walkthrough: [docs/guide/getting-started.md](docs/guide/getting-started.md).

## Repo map

```
wp-cobbleandcandle/
├── app/                      Theme PHP: setup, theme runtime, kinds, blocks, content, locations, pages, art, admin notice
├── plugins/cobbleandcandle-core/
│   ├── blocks/               33 block.json folders; React editors (index.js, edit.js where needed); shared editor helpers in blocks/_shared/
│   ├── js/site-store.js      Shared Interactivity API store (open-now status, current location)
│   ├── build/                @wordpress/scripts output (gitignored)
│   ├── includes/             post-types, fields, menus, hours, locations, events, rooms, ical, reservations,
│   │                         forms, messages, seo, bindings, interactivity, blocks, settings, setup, status, …
│   ├── src/                  AI, abilities (MCP), REST and the Concierge block
│   └── uninstall.php         Opt-in clean-up
├── resources/
│   ├── views/                78 Blade templates (block renders and partials)
│   ├── css/                  tokens, app, components, core-blocks, editor, fonts, wp
│   ├── js/app.js             Click tracking only (every block store lives in the Core plugin)
│   └── lang/                 .pot and block strings
├── templates/ · parts/ · patterns/ · styles/ · theme.json
├── scripts/                  make-pot.sh, block-strings.mjs
├── docs/
│   ├── guide/                Owner and developer guide
│   ├── marketplace/          Banner, styles sheet, screenshots
│   ├── mockups/              Original static mockups and HANDOFF.md
│   ├── assets/readme/        README graphics
│   └── archive/              Earlier README versions
├── .github/workflows/        wp-review, phpstan, zip-smoke, deploy-theme, release-freemius
├── AGENTS.md · BRAND.md · CHANGELOG.md · CONTRIBUTING.md · CREDITS.md · SECURITY.md · SUPPORT.md
└── style.css · functions.php · composer.json · package.json · vite.config.js
```

## Related repos

| Repo | What it is |
| --- | --- |
| [wp-acreline](https://github.com/matthummel-pa/wp-acreline) | Real estate theme for solo agents and small teams: the first product theme in the series |
| [wp-walkridge](https://github.com/matthummel-pa/wp-walkridge) | Theme for licensed-guide battlefield tours: the second |
| [tocguide](https://github.com/matthummel-pa/tocguide) | TOCguide, a single-purpose table of contents block plugin |
| [matthummel-theme](https://github.com/matthummel-pa/matthummel-theme) | My own site, where the Sage patterns these themes share were first worked out |
| [wp-dev-kit](https://github.com/matthummel-pa/wp-dev-kit) | `wp-review`, review checklist and shared agent rules used in every repo |

## Credits and license

Theme and plugin: **GPL-2.0-or-later** © [Matt Hummel](https://matthummel.com/). Fonts: SIL Open Font License 1.1. Sage and Acorn: MIT. Full list in [CREDITS.md](CREDITS.md). Brand usage in [BRAND.md](BRAND.md). Release notes in [CHANGELOG.md](CHANGELOG.md). Security reports: [SECURITY.md](SECURITY.md). The previous marketing README is archived at [docs/archive/README-2026-10-03-v1.0.0.md](docs/archive/README-2026-10-03-v1.0.0.md).
