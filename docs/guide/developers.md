# Developers

Theme: Sage 11 (Acorn, Blade, Tailwind v4, Vite; front end on the WordPress Interactivity API), namespace `App`, text domain `cobbleandcandle`. Plugin: **Cobble & Candle Core**, WordPress Coding Standards, prefix `cc_`, text domain `cobbleandcandle-core`.

## Content model

| Type | Key | Notes |
| --- | --- | --- |
| Location | `cobble_location` | Public, `/locations/{slug}/`; meta `cobble_street`, `cobble_locality`, `cobble_phone`, `cobble_email`, `cobble_hours`, `cobble_holiday_hours`, `cobble_booking_mode`, `cobble_booking_url`, `cobble_order_url`, `cobble_lat`, `cobble_lng`… |
| Dish | `cobble_menu_item` | Taxonomies `cobble_menu`, `cobble_menu_section`; meta `cobble_price`, `cobble_variants`, `cobble_diet`, `cobble_flag`, `cobble_chef_pick`, `cobble_available_at` |
| Event | `cobble_event` | `/events/{slug}/`; meta `cobble_start`, `cobble_end`, `cobble_location`, `cobble_type`, `cobble_price`, `cobble_availability`, `cobble_booking_url`, `cobble_courses` |
| Room | `cobble_room` | `/rooms/{slug}/`; meta `cobble_price_night`, `cobble_price_weekend`, `cobble_min_nights`, `cobble_max_guests`, `cobble_units`, `cobble_beds`, `cobble_size`, `cobble_location`, `cobble_amenities`, `cobble_ical_import` (edit context only) |
| Journal post | `post` | Core posts; meta `cobble_press_source`, `cobble_press_quote`, `cobble_press_rating`, `cobble_press_url`, `cobble_seo_title`, `cobble_seo_description`. `cobble_journal_post( $post )` returns a post's card data |
| Booking | `cobble_booking` | Private; Editors+; meta `cobble_room`, `cobble_check_in`, `cobble_check_out`, `cobble_guests`, `cobble_status` (pending/confirmed/cancelled), `cobble_total`, `cobble_dinner` |
| Message | `cobble_message` | Private; Editors+; table requests, inquiries, contact |

All fields are registered post meta (REST-enabled, schema-sanitized) and drive the block-editor panels.

## Filters

| Filter | Default | Purpose |
| --- | --- | --- |
| `cobble_currency` | Settings → Theme Settings → Brand or `USD` | ISO currency for prices and schema |
| `cobble_money` | — | Format a price string |
| `cobble_payment_options( $options )` | the sixteen methods in Brand → Payments | Add, remove or rename a payment method (slug => label) |
| `cobble_legal_page_slugs( $groups )` | privacy, terms, accessibility, cookies, cancellation, allergens | Page addresses the Legal menu step looks for (one page per group) |
| `cobble_menu_allergens( $allergens )` | the nine US FDA major allergens | Add or remove an allergen a dish can be marked with (key => label), for example the EU's other allergens |
| `cobble_menu_feed_item( $dish, $item )` | — | Change one dish in the JSON menu feed (also used by llms-full.txt and the menu assistant tool) |
| `cobble_llms_txt( $text, $full )` | the generated Markdown | Change or add a section to `/llms.txt` (`$full` is true for `/llms-full.txt`). See [AI search and assistants](ai-search.md) |
| `cobble_ai_bots( $bots )` | the published AI crawler names, in `search` and `training` lists | Add or remove an AI crawler named in robots.txt |
| `cobble_event_providers( $providers )` | Eventbrite, Facebook, Meetup, Luma, Ticketmaster, DICE and others | Services a tickets link can go to (host fragment => name on the button) |
| `cobble_hide_template_picker` | `true` | `false` brings back the Template picker on events, locations and rooms |
| `cobble_classic_form_types( $types )` | dishes, events and rooms | The post types edited with the plain form (and how it is laid out). Remove `cobble_event` or `cobble_menu_item` to return it to the block editor |
| `cobble_journal_categories( $categories )` | News, Menu and seasons, Behind the pass, Events, Recipes, In the press, Diner write-ups | Categories the demo import creates for the Journal (slug => name) |
| `cobble_sample_images_dirs( $dirs )` | the theme's `resources/sample-images/`, then the plugin's `data/sample-images/` | Folders the demo import looks in for sample photos |
| `cobble_providers( $providers )` | the built-in booking, ordering and stay services | Services a booking, ordering or calendar link can be recognised as (host fragment => name) |
| `cobble_connectors( $connectors )` | Eventbrite | Services listed under Connect services (a new one also needs its own connect and sync functions) |
| `cobble_backup_sections( $sections )` | brand, look, blocks | The parts of the settings backup file: each has a label and export, import and reset functions |
| `cobble_support_email( $email )` | `hello@matthummel.com` | The address the Support tab and tickets use (for resellers) |
| `cobble_support_remote_docs( $on )` | `true` | `false` stops the Support tab reading guides from the documentation site (or define `COBBLE_DISABLE_REMOTE_DOCS`) |
| `cobble_support_docs_repo( $repo )`, `cobble_support_docs_branch( $branch )`, `cobble_support_docs_ttl( $seconds )` | `matthummel-pa/wp-cobbleandcandle-docs`, `main`, 6 hours | Which documentation repository, branch and cache time the Support tab uses |
| `cobble_event_signup_max` | `10` | Most guests one sign-up on an event page can hold |
| `cobble_event_recipient( $to, $event_id )` | The event's house email, else the admin email | Where event sign-ups and questions are emailed |
| `cobble_booking_slot_step` | `30` | Minutes between table slots |
| `cobble_last_seating_offset` | `90` | Minutes before closing for the last table |
| `cobble_form_rate_limit` | `5` (`3` for rooms and event sign-ups) | Submissions per IP per 10 minutes, per form |
| `cobble_client_ip` | `REMOTE_ADDR` | IP used for rate limits (see below) |
| `cobble_webhook_payload( $data, $event )` | — | Change a [webhook](webhooks.md) event’s `data`, or return an empty array to skip it |
| `cobble_webhook_max_pending` | `200` | Webhook deliveries that may wait at once |
| `cobble_pending_hold_hours` | `48` | Hours an unanswered room request holds its nights |
| `cobble_room_amenities` | 13 amenities | Amenity keys and labels |
| `cobble_contact_topics` | 5 topics | Contact topics (`sanitize_key`-safe keys → labels) |
| `cobble_current_location_slug` | — | Force the current location |
| `cobble_meta_description` | excerpt / defaults | Fallback meta description |
| `cobble_schema_enabled` | `true` | Turn off the plugin’s JSON-LD |
| `cobble_schema_nodes` | — | Add or change schema nodes on a page |
| `cobble_breadcrumb_trail` | theme crumbs | Breadcrumb items for BreadcrumbList |
| `cobble_room_pending_limit( $limit, $room_id )` | `10` | Unanswered requests a room can hold at once |
| `cobble_schema_restaurant( $node, $location_id )` | — | Change a location’s Restaurant JSON-LD |
| `cobble_event_schema( $schema, $event_id )` | — | Change an event’s Event JSON-LD |
| `cobble_menu_page_id( $id )` | detected menu page | Page used for Restaurant `hasMenu` links (`0` when none) |
| `cobble_seo_plugin_active( $active )` | detected | Treat an SEO plugin as active, which skips the fallback meta tags |
| `cobble_render_block( $html, $name, $attributes, $content, $block )` | `null` | Return a string to replace a Cobble & Candle block’s output; return `null` to let the theme’s Blade view render it |
| `cobbleandcandle/brand` | Settings → Theme Settings → Brand | Theme brand values |
| `cobbleandcandle/page_link` | page with the block | Resolve `/reservations/`, `/menu/`, `/rooms/`… links |

## Actions

| Action | Fires |
| --- | --- |
| `cobble_reservation_requested( $request, $sent, $stored )` | After a table request (keys **and** `*_label` values). `$sent`: the email went out. `$stored`: a copy was kept under Messages. When both are false the guest is shown an error |
| `cobble_event_signup_requested( $event_id, $name, $email, $guests, $body )` | After an event sign-up is accepted (emailed or kept) |
| `cobble_event_question_received( $event_id, $name, $email, $body )` | After an event question is accepted (emailed or kept) |
| `cobble_room_booking_requested( $booking_id, $sent )` | After a room booking request |
| `cobble_inquiry_requested( $subject, $body, $email, $location )` | After a private dining inquiry was accepted (emailed or kept). Plain text, not HTML-escaped: escape on output |
| `cobble_contact_requested( $subject, $body, $email, $location )` | After a contact message was accepted. Same rules |
| `cobbleandcandle_fs_loaded` | After the licensing SDK has started (not fired when licensing is off) |
| `cobble_log( $entry )` | Every logged problem; hook error trackers here ([examples](troubleshooting.md#send-errors-to-sentry-or-slack)) |

## Editor breakpoints

`theme.json` sets the editor’s responsive previews and block visibility to the theme’s own widths: mobile up to 767 px and tablet up to 1023 px (`settings.viewport`, WordPress 7.1).

## Client IP behind a proxy

Only trust a proxy header when the origin accepts traffic from the proxy alone:

```php
add_filter( 'cobble_client_ip', function ( $ip ) {
	// Cloudflare: verify REMOTE_ADDR is a Cloudflare range before trusting the header.
	return $_SERVER['HTTP_CF_CONNECTING_IP'] ?? $ip; // phpcs:ignore
} );
```

## REST

`GET /wp-json/cobbleandcandle/v1/rooms/{id}/availability?from=YYYY-MM-DD&to=YYYY-MM-DD` (public): booked nights and prices, never guest data.

Signed-in editors only (they also need to be allowed to edit that location, message or booking, and an AI provider must be connected):

- `POST /wp-json/cobbleandcandle/v1/ai/holiday-hours` with `location_id` and `text`: turns a sentence about holiday hours into rows. Saves nothing.
- `POST /wp-json/cobbleandcandle/v1/ai/reply-draft` with `post_id` (a Message or a Booking) and `intent`: drafts a reply. Sends nothing.

Public, only while the AI House Concierge is on:

- `POST /wp-json/cobble-candle/v1/concierge` with `message` (500 characters at most) and `history`; send the nonce from the page as `X-Cobble-Nonce` and the standard REST nonce as `X-WP-Nonce`. Rate-limited per visitor and per day.
- `GET /wp-json/cobble-candle/v1/concierge/nonce`: fresh nonces for a page that was cached.

## AI, llms.txt and MCP

All of this is optional. Owner guides: [AI search and assistants](ai-search.md) and [AI helpers, guest chat and assistant requests](ai.md). The procedural base (llms files, robots.txt rules, five read abilities, the `cobble_ai_*` data functions) is `plugins/cobbleandcandle-core/includes/ai.php`. Everything else is in `plugins/cobbleandcandle-core/src/` (namespace `CobbleAndCandle\Core`, loaded by a small autoloader in the plugin file).

**WordPress AI Client (7.0+).** Everything that calls a model asks `ProviderStatus::isAvailable()` first (a connected model that can return structured JSON). Calls go through `Prompt::json()`, which asks for a JSON schema, validates the answer again, and returns a `WP_Error` instead of throwing. It asks for a low temperature and a token ceiling, and drops either one if no connected model accepts it. Filters:

- `cobble_ai_is_available` (bool): switch AI features off for a site.
- `cobble_ai_pre_json` (`null|string|array|WP_Error`, system, prompt, schema): answer a prompt yourself, for a different AI service or a test. The answer is still validated against the schema.
- `cobble_ai_admin_hourly_limit` (default 40), `cobble_ai_import_max_rows` (default 50), `cobble_concierge_visitor_limit` (8 per 10 minutes), `cobble_concierge_visitor_daily_limit` (30), `cobble_concierge_daily_limit` (the owner’s number, default 150), `cobble_concierge_max_facts` (characters of facts sent to the model; the menu goes last, so a very long one is what gets cut).

**llms files.** `/llms.txt` (index), `/llms-full.txt`, `/llms-menu.txt`, `/llms-rooms.txt` and `/llms-events.txt` come from `cobble_ai_build_llms()`, are cached for an hour in transients, and are dropped when content, this plugin’s fields or a relevant option changes (`cobble_ai_flush()`). A one-subject file with nothing to list returns 404. A real file with the same name in the web root wins, and a site set to “discourage search engines” serves none of them. Password-protected locations, dishes and events are left out. Tools → Cobble & Candle status tests each file from the server.

**Abilities (WordPress 6.9+).** All eight are in the category `cobbleandcandle` with `meta.mcp.public = true`, and the **Assistant tools** setting switches them together. `src/MCP` adds `cobble-candle/search-offerings`, `cobble-candle/request-table` and `cobble-candle/request-room` through the `cobble_ai_abilities` filter. Places are named by the `slug` that `cobbleandcandle/get-venue-info` returns.

The two request abilities refuse until the owner allows them (filter `cobble_mcp_writes_enabled` overrides the setting). `cobble_mcp_write_limit` (5 per visitor per 10 minutes), `cobble_mcp_write_limit_site` (30 per hour) and `cobble_mcp_read_limit` (60 searches per minute) set the rate limits; one email address can send 3 table requests a day. The request abilities are not on the Abilities REST routes (`show_in_rest` is false), so callers come through the MCP Adapter and its authentication.

Other hooks: action `cobble_message_box_after` (after a message on its edit screen), actions `cobble_setup_brand_saved` and `cobble_render_brand_group_rows` (rows inside a settings group on the Brand tab; receives the group’s field keys), filter `cobble_status_checks` (add health rows).

**The AI House Concierge.** A native `<dialog>` drawer driven by the Interactivity API, with the block `cobbleandcandle/concierge` (it appears on every page when on; place the block to choose where its markup sits). It uses the theme’s CSS custom properties with fallbacks. The model is given the text of the llms files (menu last) plus each location’s live status, returns JSON, and can only pick a destination from a fixed list (book a table, book a room, menu, events, contact); the links are made by the server.

## WP-CLI

```bash
wp cobbleandcandle seed            # demo locations, menus, events, rooms, journal posts and sample photos (skips existing)
wp cobbleandcandle seed --update   # refresh the demo content you already have (dates stay in the future)
```

## Build and release

See [CONTRIBUTING.md](../../CONTRIBUTING.md).

**The theme and the Core plugin update separately.** Freemius updates the theme; the plugin stays as it was until an admin replaces it. Two rules keep that safe:

- `CORE_MIN_VERSION` in `app/admin.php` is the oldest plugin the theme works with. While the active plugin is older, wp-admin shows an update notice whose button installs the copy bundled in the theme. The pack step refuses a zip whose bundled plugin is older than `CORE_MIN_VERSION`.
- Raise `CORE_MIN_VERSION` and bump `COBBLE_CORE_VERSION` in the plugin together whenever theme code starts to need something a released plugin lacks. Guard any call to a newer plugin function with `function_exists()` as well, so an old plugin degrades instead of failing the page.
