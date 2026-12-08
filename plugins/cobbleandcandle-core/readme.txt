=== Cobble & Candle Core ===
Contributors: matthummel
Requires at least: 6.9
Tested up to: 7.1
Requires PHP: 8.3
Stable tag: 1.12.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Locations, opening hours, menus, events, reservations and restaurant structured data for the Cobble & Candle theme. Your content stays when you switch themes.

== Description ==

* Locations with weekly and holiday hours, contact details, map links and booking settings.
* Menu items organised into menus and sections, with prices, variants (glass/bottle), dietary tags and per-location availability.
* Events with dates, prices, availability, courses and Add to calendar (.ics).
* Table requests, private dining inquiries and contact messages, emailed to the right location (nonce, honeypot and rate limit protected).
* Restaurant, Menu, Event and Breadcrumb structured data; meta and share tags when no SEO plugin is active.
* AI search and assistants: llms.txt, robots.txt rules for AI crawlers, and read-only WordPress Abilities (WordPress 6.9+) for hours, menus, events, rooms and availability. On by default; nothing is sent anywhere.
* Settings → Theme Settings → Brand for logo, brand details, currency and social profiles.
* Optional Eventbrite connection: your upcoming events arrive as drafts, with the Eventbrite page as the booking link.
* Colour pickers for each style, with a readability check, Google Fonts served from your own site, an announcement bar, a setup checklist, and back up, move or reset for your settings.
* One-subject llms files for menus, rooms and events, a search tool for AI assistants, and table and room request tools you can allow (WordPress 6.9+, through the MCP Adapter).
* Optional AI helpers (WordPress 7.0+ with a provider under Settings → Connectors): menu import suggestions, holiday hours from a sentence, draft replies to guests, and an opt-in chat for guests.

== External services ==

AI features are off unless you connect a provider under Settings → Connectors (WordPress 7.0+). The plugin then uses WordPress's AI Client to send text to the provider you chose, such as Anthropic, Google or OpenAI, under that provider's terms and privacy policy: when staff press an AI button (dish names, sections and descriptions from a menu import; a sentence about holiday hours; a guest's message and name, with email addresses and recognisable phone numbers removed, plus the booking facts, when drafting a reply), and, if you turn on the AI House Concierge, each question a guest types together with your public hours, menu, room and event information. Nothing is sent otherwise.

Settings → Theme Settings → Support shows guides from the public documentation site. When an administrator opens that tab, the plugin asks GitHub for the list of guides and for each guide that is opened (https://raw.githubusercontent.com/matthummel-pa/wp-cobbleandcandle-docs/ and https://api.github.com/repos/matthummel-pa/wp-cobbleandcandle-docs/). Only a plain request for a public file is made: no site address, user or content is sent, although GitHub sees the server's IP address as with any request. Guides are kept for six hours. GitHub's terms and privacy statement apply: https://docs.github.com/site-policy. To turn this off, add `add_filter( 'cobble_support_remote_docs', '__return_false' );` or define `COBBLE_DISABLE_REMOTE_DOCS` as true; the built-in overview still works.

Settings → Theme Settings → Create a ticket sends the ticket by email through your site's mailer to the support address, only when an administrator presses Send ticket. It contains what is typed into the form, the site address, the theme and plugin versions, and (if ticked) the system report.

== Changelog ==

= 1.12.0 =
* New child blocks Value, Milestone and Contact Method. Values, Timeline and Contact Form now save them instead of textarea lines; a deprecation moves old lines into blocks when a page is opened.
* The block picker no longer lists child blocks.

= 1.11.0 =
* The last 18 blocks get React editors built with @wordpress/scripts. Content blocks (Hero, Story, Reviews, Private Dining) save exactly what they saved before, so existing pages stay valid.
* The generic no-build editor (assets/blocks-editor.js) is retired; the plugin now needs its build (the release zips include it).

= 1.10.1 =
* Journal: each block keeps its own cache and its own content on Back and Forward; a search during a page load goes ahead.
* Share row: a failed share sheet shows the link instead of nothing.
* Editors: "Add a location" shows only when the site really has none.
* Site store: `state.callTel` for the Mobile Action Bar's brand-number fallback.

= 1.10.0 =
* Site Header, Menu Teaser, Events Archive, Locations Explorer, Mobile Action Bar, Journal, Journal Post and Newsletter Sign-up get real editor controls, built with @wordpress/scripts.
* Their front ends use the WordPress Interactivity API: the mobile drawer, menu tabs, event type filter, journal filters, reading progress bar, share row and newsletter form.
* New shared Interactivity stores `cobbleandcandle/share` and `cobbleandcandle/newsletter` (script modules `@cobbleandcandle/share` and `@cobbleandcandle/newsletter`).

= 1.9.0 =
* Reservations, Room Details and Gallery Grid get real editor controls, built with @wordpress/scripts.
* Their front ends use the WordPress Interactivity API: the table request form, the room stay picker and the photo filter and lightbox.
* New shared Interactivity store `cobbleandcandle/gallery` (script module `@cobbleandcandle/gallery`).

= 1.8.0 =
* Needs WordPress 6.9.
* Hours Strip, Full Menu, CTA Band and Location Details get real editor controls, built with @wordpress/scripts.
* Open-now hours, the location switcher and the menu filters use the WordPress Interactivity API.
* Full Menu variations (full, photo, simple, takeaway) and a location picker on Location Details.
* New block bindings source for location fields (name, address, phone, hours, links and notes).
* CTA Band can take an HTML anchor; older bands upgrade without a validation warning.

= 1.7.0 =
* Optional AI helpers (WordPress 7.0+ with a connected provider): menu import suggestions you review first, holiday hours from a sentence, and draft replies to guests.
* Opt-in "Ask the house" chat for guests, with a daily question limit.
* New /llms-menu.txt, /llms-rooms.txt and /llms-events.txt; holiday hours in the llms files.
* Three more assistant tools (WordPress 6.9+): search, table request and room request. The request tools are off until you allow them.
* Fixed: password-protected content is no longer included in the llms files, assistant tools or menu feed.
* Fixed: a vegetarian menu filter includes vegan dishes; the subscriber export no longer warns on PHP 8.4 and newer.

= 1.6.0 =
* AI search and assistants (Theme Settings → Brand → AI search & assistants, all on by default, read-only): /llms.txt and /llms-full.txt built from your live places, hours, menus, rooms and events; robots.txt rules for the published AI crawlers; and five read-only WordPress Abilities (WordPress 6.9 or newer) for hours, menu, events, rooms and room availability. Nothing is sent to any AI service.
* Status page rows for llms.txt, AI crawlers and assistant tools.

= 1.5.1 =
* Payments accepted: tick the methods you take under Theme Settings → Brand → Payments, add a note, and give a location its own list. Each location's search listing gets paymentAccepted.
* The demo bar settings and the Site Header's "Show demo switchers" are gone from this plugin (the demo bar is now a separate plugin for demo sites); the demo import no longer adds a header override.

= 1.5.0 =
* The Journal: a full blog (posts, categories, press quotes and diner write-ups, search and sharing details, BlogPosting data) with new Journal, Journal Post, Latest from the Journal and Press and Diner Quotes blocks.
* Newsletter sign-ups: a Newsletter tab (Mailchimp API, any form address, a pasted form, a sign-up link, or a list kept on the site) and a Newsletter Sign-up block. A guest who ticks the newsletter box on the table request form is added to the list.
* Social & sharing tab: share buttons for posts and events, and profile links for 21 networks, with Simple Icons drawn inline.
* Dishes, events and rooms are edited in a plain form with a photo picker. New fields: dish allergens, calories and sold out; event tickets, sign-ups, performers with photos, FAQs; room check-in and out, photos, policies, nearby places and FAQs.
* Menus: a public JSON feed, CSV columns for allergens, calories and sold out, more ordering services, and menu details (intro, served, order link).
* Theme Settings: setup steps and features and services in separate groups; saving a feature tab stays on it; a Where things live table and new checklist items.
* Click tracking messages for Google Tag Manager; demo import with photos, posts and dates that stay in the future.
* Fixes: calendar links stay editors-only in the plain form, password-protected posts expose no text, search and sort links keep their archive.

= 1.4.7 =
* No plugin changes. Version kept in step with the theme.

= 1.4.6 =
* No plugin changes. Version kept in step with the theme.

= 1.4.5 =
* No plugin changes. Version kept in step with the theme.

= 1.4.4 =
* The setup wizard no longer adds a second page header to the Contact and Private dining pages (it repeated the H1 and the breadcrumb).

= 1.4.3 =
* Tickets are pruned with the guest-message retention setting, can be exported and erased through the WordPress privacy tools, and are covered by the suggested privacy-policy text (which also mentions the GitHub requests for guides).
* Guides are saved one option each with a small list option; the back-off after a failed request covers guides only; words such as "opens in a new tab" are filled in at view time in the viewer's language.
* Ticket form: a focusable result box, links to fields with problems, aria-invalid and per-field messages, a legend for the star, and a list of row actions that each name their ticket.
* The browser tab title names the open tab and guide; a polite loading announcement; the email to support is always in English and the sender's copy is translatable; send counters are per site.

= 1.4.2 =
* Tickets keep backslashes, quotes and angle brackets exactly as typed; a ticket request with an array in a field no longer causes a critical error; send again does nothing for a ticket that already went.
* Support guides: nesting, line and size limits so a broken guide cannot hang the tab; a ten minute back-off when the documentation site is unreachable; no redirects followed; outside links show their address.
* Hardening: the ticket copy goes only to the account address, a site-wide ticket limit and send lock, tickets excluded from Tools Export and cleaned up on uninstall, plain text mail even when an SMTP plugin forces HTML.

= 1.4.1 =
* The Site Header block no longer offers "Show demo switchers" when the theme has no demo bar (the store version of the theme has none).

= 1.4.0 =
* New Theme Settings layout: a left menu with setup progress, the steps and Support (two toggles, closed on load).
* Support tab with the guides from the public documentation site, switched in place without a page reload; the list follows the repository. Turn it off with the cobble_support_remote_docs filter or COBBLE_DISABLE_REMOTE_DOCS (see External services).
* Create a ticket: a support form that saves the ticket and emails it to the support address with the sender as Reply-To; failed emails can be sent again. Administrators only, rate limited. Removed on uninstall when Remove data on uninstall is on.

= 1.3.2 =
* No changes to the plugin. The version moves with the theme.

= 1.3.1 =
* Demo strip settings (photo, tagline and button) on the Brand tab for sites that show the theme off. They only appear when the theme build has the demo strip.

= 1.3.0 =
* Colour pickers for every style on the Look tab with a readability check, Google Fonts served from your own site (a new Fonts tab), an announcement bar for holiday hours and specials, a live setup checklist on the Done tab, and Back up, move or reset for your Theme Settings. Full notes in CHANGELOG.md.

= 1.2.0 =
* Theme Settings is one guided page: a Brand tab, a Blocks tab to choose which blocks show in the editor, a one-click Pages & menus step with your own page text, and an optional Eventbrite connection that brings your events in as drafts. Full notes in CHANGELOG.md.

= 1.1.1 =
* Setup now asks for your timezone, so "Open now" and booking times are right and follow daylight saving. Full notes in CHANGELOG.md.

= 1.1.0 =
* Works with 36 built-in booking, ordering and room services, and can send table requests, inquiries, messages and room booking requests to another system with a signed webhook. Full notes in CHANGELOG.md.

= 1.0.0 =
* First stable release: restaurant, tavern and B&B demos, rooms and stays, setup wizard. Full notes in CHANGELOG.md.

= 0.1.0 =
* Initial release.
