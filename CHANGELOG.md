# Changelog

All notable changes to the Cobble & Candle theme and the Cobble & Candle Core plugin. The format follows [Keep a Changelog](https://keepachangelog.com/en/1.1.0/); versions follow [Semantic Versioning](https://semver.org/).

## [Unreleased]

## [1.12.0] — 2026-12-08

First batch of "every element is a block": list items that were typed into a sidebar textarea, one per line, are now child blocks on the canvas. Core is now 1.12.0, and the theme asks for it (the theme's patterns use the new child blocks).

### Added

- **Value** (`cobbleandcandle/value`), **Milestone** (`cobbleandcandle/milestone`) and **Contact Method** (`cobbleandcandle/contact-method`) blocks. Each one is a single promise, year or direct contact, typed on the canvas and only allowed inside its parent (Values, Timeline, Contact Form). They are dynamic: the theme draws them from `resources/views/blocks/{value,milestone,contact-method}.blade.php`.
- **A real deprecation that migrates content.** Values, Timeline and Contact Form used to save nothing and keep their items in one attribute (`icon | Title | Text`, `Year | Title | Text`, `Label: value`). They now save their child blocks. When an old block is opened in the editor, its deprecation (`blocks/_shared/lines.js`, with `isEligible` because the old markup is still valid) turns each line into a child block and empties the old attribute. Blocks that kept the old default lines get the translated starting blocks. Pages that are never opened keep rendering from the old lines on the front end.
- **Section header on the canvas** for Values, Timeline and Contact Form: the eyebrow, heading and intro are typed in place (no formatting) instead of in the sidebar. The theme reads them with the new `App\plain_text()`.
- **Theme icons in the editor:** the theme passes its icon paths to the editor as `window.cobbleIcons` (`enqueue_block_editor_assets`), so Value and Contact Method show the same icon on the canvas as on the site.
- **Contact form with direct contacts** pattern (`cobbleandcandle/section-contact`), used by the Locations archive template and by the setup wizard's Contact page.

### Changed

- **Patterns** About page, Around the house and What comes with the key build their promises and milestones from Value and Milestone blocks, so a new page starts with blocks rather than textarea lines.
- **Block picker** (Settings → Theme Settings → Blocks) no longer lists child blocks; they follow their parent.
- **New Values, Timeline and Contact Form blocks** come from a default variation that clears the old attribute, so deleting every child leaves the item list empty instead of bringing back the old lines. Text moved out of the old attribute is escaped for editable HTML on the way into the canvas fields (every "&", so "&amp;" typed as text stays literal), and the icon typed on an old Values line is kept.
- Old blocks that have not been migrated print their stored header text as it is; `App\plain_text()` only runs on text typed on the canvas. A new `canvasText` attribute on Values, Timeline and Contact Form records that, so a migrated block with no child blocks left still decodes its header.

### Upgrade notes

- Update Cobble & Candle Core to 1.12.0 together with the theme. With an older Core the new patterns' child blocks are not registered and those sections render empty.
- Translation templates need regenerating: the patterns' promise and milestone strings were split into one string per item, and the new editor strings are in `blocks/*/index.js` and `template.js`.

## [1.11.0] — 2026-12-08

Third and last batch: the remaining 18 blocks get their own React editors, and the generic no-build editor is retired. Every block in the plugin is now a standard `@wordpress/scripts` block. Core is now 1.11.0, and the theme asks for it.

### Added

- **Editors for the content blocks** Hero, Story, Reviews and Private Dining: copy typed on the canvas as core blocks, with a photo picker and the block's own settings (caption, placeholder art, photo side, stats, press names) in grouped sidebar panels. They save only their inner blocks, exactly as before, so saved pages stay valid without a deprecation.
- **Editors for fourteen data blocks:** Signature Dishes, Contact Form, Event Details (with a note that it belongs on the event template), Upcoming Events, Gallery Mosaic, Houses, Latest from the Journal, Page Not Found, Page Hero, Press and Diner Quotes, Rooms, Site Footer, Timeline and Values. Labels and help text replace the old raw attribute names, and each renders a live server preview.
- **Shared editor helpers** in `blocks/_shared/`: `registerServerBlock()` and `registerContentBlock()` (`blocks.js`), media pickers and selects in `SettingsPanels` (`settings.js`), a category list from the site (`useCategoryOptions()`) and the placeholder art names (`art.js`).

### Changed

- **Translation templates regenerated** for the theme (`resources/lang/cobbleandcandle.pot`, untouched since 1.7.0) and the Core plugin, so the new editor strings in `blocks/*/index.js` can be translated.

### Removed

- **`assets/blocks-editor.js`**, the generic editor every block used before 1.8.0, and its `window.cobbleBlocks` data. The plugin now needs `npm run build`; the release zips always include it, and `pack-theme.sh` refuses to pack without it.

## [1.10.1] — 2026-12-08

Fixes from the CodeRabbit review of 1.10.0. Core is now 1.10.1, and the theme asks for it (the Mobile Action Bar uses the site store's new `callTel`).

### Added

- **Drawer fallback while Core is outdated:** after a theme update, until an administrator presses "Update Cobble & Candle Core", a small inline script opens and closes the mobile drawer (button, close button, Esc), so phones keep their menu. It is printed only while Core is older than the theme expects.

### Fixed

- **Mobile Action Bar:** Call falls back to the brand number when the chosen location has none (`state.callTel`, with a server closure), and Call and Directions hide when there is nothing to link to instead of pointing at the current page. A bound Call or Directions is rendered even when the first location lacks it.
- **Journal:** each Journal block keeps its own page cache and picks its own block on the fetched page; a swap that lands on a journal with different controls (search, chips, sort) loads the page instead; a swap that was replaced by a full load or whose block left the page changes nothing; a search submitted during a swap goes ahead as a normal search; text typed in the search box while a page loads is kept.
- **Share row:** if the share sheet fails (not a cancel), the link shows so it can be copied by hand.
- **Editors:** Locations Explorer, Hours Strip and Reservations show "Add a location" only when the locations request answered with none, not when it failed.

## [1.10.0] — 2026-12-08

Second batch: every block that still used Alpine moves to the WordPress Interactivity API, and Alpine.js leaves the theme. Eight more blocks get React editors. Core is now 1.10.0, and the theme asks for it.

### Added

- **Editor controls** for Site Header (buttons, utility bar), Menu Teaser (heading, dishes per menu, links, specials board), Events Archive (featured event, empty message, regulars, specials board), Locations Explorer (reserve button, an empty state with "Add a location"), Mobile Action Bar (links, with a note that it only shows on phones), Journal (heading, which parts show), Post Article (which parts show, closing call to action) and Newsletter (a link to its settings). A shared `blocks/_shared/settings.js` renders their sidebar fields. All still render through Blade, so saved pages are unchanged.
- **Shared stores `cobbleandcandle/share` and `cobbleandcandle/newsletter`** (script modules `@cobbleandcandle/share`, `js/share.js`, and `@cobbleandcandle/newsletter`, `js/newsletter.js`). The share row and the newsletter form are partials used by several blocks, so each partial enqueues its module only when it renders.
- **Server-side derived state** for Menu Teaser and Events Archive: `wp_interactivity_state()` closures give the server the same `isSelected`, `tabIndex`, `isChosen` and `isFilteredOut` values as the store's getters, so the first tab and the "All" filter render right before any script runs.

### Changed

- **Site Header:** the mobile drawer (focus trap, inert page, scroll lock, Esc, focus return) is the block's own store, `cobbleandcandle/site-header`.
- **Menu Teaser:** ARIA tabs with roving tabindex and reading-direction arrows, store `cobbleandcandle/menu-teaser`.
- **Events Archive:** the type filter chips, store `cobbleandcandle/events-archive`.
- **Locations Explorer and Mobile Action Bar** read the shared `cobbleandcandle/site` store directly (`actions.pick`, `state.loc.tel`, `state.loc.map_url`).
- **Journal:** categories, sort, search and page numbers still swap the posts in place with a fade, history and focus handling, now as store `cobbleandcandle/journal`.
- **Post Article:** the reading progress bar is store `cobbleandcandle/post-article`; share links and the newsletter form use the shared stores.
- **Alpine.js removed** from the theme (`alpinejs` dependency, `Alpine.store('site')` mirror, `[x-cloak]` rule, the header's `cobble-locations` JSON and `App\locations_json()`). `resources/js/app.js` keeps only click tracking; the built file is about 0.3 KB gzipped, down from about 22 KB (both measured minified and gzipped). The block stores load only on pages that use them, on top of the WordPress Interactivity runtime the site store already loaded. The `cobble:location`, `cobble:status` and `cobble:choose-location` events stay, for other scripts.

### Fixed

- **Mobile Action Bar:** the Call button now follows the visitor's chosen location. It bound to a key that never matched, so it always called the location the page was rendered for. A phone number or directions link set on the block is no longer replaced by the location's.

## [1.9.0] — 2026-12-07

First batch after the pilot: Reservations, Room Details and Gallery Grid move off Alpine onto the WordPress Interactivity API and get their own React editors. Core is now 1.9.0, and the theme asks for it.

### Added

- **Editor controls** for Reservations (notes, phone-hours line, an empty state with "Add a location" when there are none), Room Details (notes, number of other rooms) and Gallery Grid (a photo picker in the sidebar and the toolbar, with thumbnails, and a note while it shows sample tiles). All three still render through Blade, so saved pages are unchanged.
- **Shared store `cobbleandcandle/gallery`** (script module `@cobbleandcandle/gallery`, `js/gallery.js`): category chips and the `<dialog>` lightbox, used by Gallery Grid and the Room Details photo strip. The lightbox markup is one partial, `partials/lightbox.blade.php`.
- `js/booking.js`: the seating-slot helper shared by the table form and the room's dinner option.

### Changed

- **Reservations:** the house cards and panels follow the shared `cobbleandcandle/site` store (new `actions.pick`), so the chosen house matches the header switcher. The table form's dates, times and submit label come from the block's own store, filled by the server first. The booking provider iframe now has no `src` at all until the guest presses "Check availability".
- **Room Details:** the availability calendar, check-in/out picking, minimum stay, weekend pricing and dinner time are an Interactivity API store whose state the server renders, so the form reads correctly before JavaScript loads and still posts without it. The picker now stops at the server's 30-night limit with a visible message (the old picker let a typed-in stay past 400 nights look valid), and availability loads through the last day of the last month the calendar can show.
- Alpine's `bookingForm`, `stayPicker` and `gallery` components are gone from `resources/js/app.js`.
- **README:** features list matched to the code at 1.8.0 (block, template and pattern counts, WordPress 6.9, the AI features from 1.6 and 1.7), a new "Custom Gutenberg blocks" section on the four React editors, the Interactivity API store, the CTA Band deprecation and block bindings, the PHPStan and zip smoke test workflows, and corrected descriptions of the sibling themes.
- **Screenshots retaken from a running 1.8.0 install:** the theme's `screenshot.png` (it still showed the illustrated hero from before the photo hero), the home, menu filter, room and phone shots, and four new block editor shots (`e-*.jpg`).
- **Theme zip about 0.2 MB smaller:** the pack step drops the source `.woff2` files in `resources/fonts` (the site serves Vite's identical copies from `public/build`; the licences stay) and zips the bundled Core plugin at maximum compression. That leaves room under the 9 MB budget for the remaining block conversions.
- **Theme zip:** the packed `screenshot.jpg` is now saved at quality 74 (was 84), so the new photo screenshot keeps the zip under its 9 MB budget.

## [1.8.0] — 2026-12-07

Block editor and front end move to WordPress's own APIs for four blocks: Hours Strip, Full Menu, CTA Band and Location Details. Theme and Cobble & Candle Core now need **WordPress 6.9**. Core is now 1.8.0.

### Added

- **Real editor controls** for the four pilot blocks, built with `@wordpress/scripts` in `plugins/cobbleandcandle-core` (`npm ci && npm run build`, output in `build/`). Each has its own `edit.js` with block toolbar and sidebar controls; the server still renders the block through Blade, so saved pages are unchanged.
- **Full Menu variations:** Full menu, Photo menu, Simple list and Takeaway menu, in the inserter.
- **Location Details: choose a location** in the sidebar (or leave it on Automatic), and a "Location Details (own booking page)" variation.
- **Block bindings source `cobbleandcandle/location`.** Paragraphs, headings, buttons and images can show a location's name, address, phone, today's hours, map, booking or order link, parking, transit or accessibility notes. Location Details binds its own reserve link and label (WordPress 6.9 `block_bindings_supported_attributes`).
- **CTA Band anchor:** the band can take an HTML anchor. Bands saved before 1.8.0 are upgraded by a block deprecation the next time the page is opened, with no "This block contains unexpected content" warning.

### Changed

- **Open-now hours, the location switcher and the menu filters now use the WordPress Interactivity API** instead of Alpine. A shared store (`cobbleandcandle/site`, script module `@cobbleandcandle/site`) owns the current location and its open/closed status; the header, hours strip, switcher and menu read from it. The status is still worked out in PHP first, so the first paint is correct without JavaScript.
- Alpine's `site` store stays for the blocks not converted yet, kept in step with the new store through the `cobble:location`, `cobble:status` and `cobble:choose-location` events.
- The theme zip build and CI build the Core plugin's blocks before packing; `node_modules` and the lockfile stay out of the zip.
- `.wp-env.json` loads the Core plugin.

### Removed

- The inline `cobble-status` JSON in the header (the Interactivity state replaces it).

## [1.7.0] — 2026-12-03

Optional AI helpers, a guest chat, more llms files and three more assistant tools, in Cobble & Candle Core. Core is now 1.7.0. Everything that calls an AI model needs WordPress 7.0 and a provider (Settings → Connectors); the guest chat and requests from AI assistants also need a switch turned on. New owner guide: [AI helpers, guest chat and assistant requests](docs/guide/ai.md).

### Added

- **Menu import: AI suggestions you review first.** On the import preview, tick “Enrich missing descriptions, diet tags & allergens with AI”. Suggestions appear in the table for each dish; nothing is saved until you press Import, a suggestion never replaces text from your file or on the dish, and diet tags and allergen suggestions start unticked.
- **Holiday hours from a sentence.** On a location, type “Closed Thanksgiving and Dec 25; open 4pm–11pm New Year’s Eve” above the Holiday hours list and the rows are filled in unsaved, for you to check and Update.
- **Draft a reply to a guest.** Table requests, messages and room bookings get a “Draft Reply with AI” button. It fills a text box; nothing is sent for you.
- **`/llms-menu.txt`, `/llms-rooms.txt` and `/llms-events.txt`**, one subject each, listed in `/llms.txt`. The llms files now include holiday hours.
- **Three more assistant tools (WordPress 6.9+):** `cobble-candle/search-offerings` (price, allergens to avoid, diet, date, amenities), `cobble-candle/request-table` and `cobble-candle/request-room`. The two request tools check your hours, minimum stay and calendar, send the same emails as the forms, are rate-limited, and are off until you tick “Let connected AI assistants send table and room requests”. The “Assistant tools” switch covers all eight tools.
- **AI House Concierge (off by default).** An “Ask the house” button opens a chat drawer that is told to answer only from your own facts and never to make up prices, hours or allergens, and that points guests to the booking and menu pages. You set how many questions it answers a day. It follows all four style directions and respects reduced motion.
- **Status page rows** for the WordPress AI Client, the connected provider, the added tools and each of the new files (tested from the server).

### Changed

- The table request and room booking forms now share one function each with the AI-assistant tools, so a request looks the same wherever it came from. A request from an assistant says so in the email to the house (and in the saved table request).
- The privacy policy guide gains a paragraph about the AI features.

### Fixed

- Password-protected locations, events and dishes are no longer included in `llms.txt`, `llms-full.txt`, the assistant tools or the JSON menu feed. Dishes served only at a protected or unpublished location are left out too, and unpublished location names are no longer shown beside events.
- Asking the menu tool for vegetarian dishes now includes vegan ones.
- The newsletter subscriber export no longer raises a deprecation warning on PHP 8.4 and newer.

## [1.6.0] — 2026-11-22

AI search and assistants, in Cobble & Candle Core. Core is now 1.6.0.

### Added

- **AI search and assistants.** Settings → Theme Settings → Brand → AI search & assistants (all on by default, read-only, nothing is sent anywhere). Needs Cobble & Candle Core with this release.
  - **llms.txt and llms-full.txt:** a plain-text summary of your places, weekly hours, menus, rooms, events and latest journal posts for AI search and assistants, rebuilt when content changes. `llms-full.txt` adds every dish with price, diet tags, allergens and sold-out state, plus room and event details. A real file on the server wins; `cobble_llms_txt` filters the text.
  - **AI crawlers in robots.txt:** welcome the published AI crawlers (search and assistant ones, and training ones), welcome only the search and assistant ones, or leave robots.txt alone. A real robots.txt on the server overrides WordPress's, and the Status page says so. `cobble_ai_bots` filters the names.
  - **Assistant tools (WordPress 6.9 and newer):** five read-only WordPress Abilities (venue info and open now, menu with diet and allergen filters, events, rooms, room availability) that an AI assistant can call, for example through the MCP Adapter plugin. They cannot book or change anything. Older WordPress simply skips them.
  - Status page rows for llms.txt, AI crawlers and assistant tools.
  - Guide: `docs/guide/ai-search.md`.

### Changed

- The menu feed's data is built by `cobble_menu_feed_data()`, shared with llms.txt and the menu tool. The JSON feed's output is unchanged.

## [1.5.1] — 2026-11-08

The footer's legal links and accepted payments, and the demo bar moves out of the theme into its own plugin. Cobble & Candle Core needs updating with the theme (one click, from the copy bundled in the theme).

### Added

- **Demo Bar plugin.** The "Theme demo" bar (business-type and style switchers, "Get this theme", and the strip with the creator's photo, tagline and button) is now its own plugin, `cobbleandcandle-demo-bar`, for the demo site only. Its settings are under Settings → Demo bar. It comes as `cobbleandcandle-demo-bar.zip` on the GitHub Release and `theme-latest`, and is never uploaded to Freemius.
- **Legal links in the footer's bottom bar.** The copyright now sits beside the Legal Links menu (privacy policy, terms, accessibility statement, cookie policy and similar). The setup step "Pages & menus" adds a Legal menu from the legal pages you have already published, never from text it writes itself, and adds only what is missing. With no menu, the footer links the Privacy Policy page chosen under Settings → Privacy.
- **Payments accepted, for the whole site and for each location.** Settings → Theme Settings → Brand → Payments sets the default: tick the methods you take (cash, debit, Visa, Mastercard, American Express, Discover, Apple Pay, Google Pay, contactless, gift cards and more) and add a short note. A location that takes something different has its own list: edit the location → Payments accepted. A location with nothing ticked shows the site-wide list. The site list shows as "We accept" in the footer's bottom bar, and each location's list on its page and in the Locations explorer, as plain text. Each location's search listing also gets `paymentAccepted`. This needs Cobble & Candle Core with this release.

### Changed

- **One theme zip.** The separate demo theme zip is gone: `cobbleandcandle.zip` is the only theme build, and the demo site installs the Demo Bar plugin on top of it. The theme and Cobble & Candle Core no longer contain any demo bar code, the Site Header's "Show demo switchers" setting, or the Brand tab's Demo strip settings (existing values are picked up by the plugin). The demo import no longer adds a header override.

### Fixed

- Removed stray text at the top of the theme script that could stop it from loading.

## [1.5.0] — 2026-11-07

A big release: **the Journal** (a full blog with press quotes and diner write-ups), **newsletter sign-ups** and **social share icons**, plain **edit forms** for dishes, events and rooms, richer menu, event and room pages, demo content with photos, and a reorganised Theme Settings. Most of the work is in the Core plugin, so existing sites are asked to update it (one click, from the copy bundled in the theme).

### Added

- **Click tracking now works, and the guides are corrected.** Buttons that carry tracking names (tickets, sign-up, Facebook event, add to calendar, share, call, newsletter sign-up) now send a message to the `dataLayer` for Google Tag Manager and fire a `cobble:track` event; before, the markup was there but nothing listened. A guest who ticks the newsletter box on the table request form is added to your Mailchimp audience or site list when one is set up. The block picker has a **Journal and newsletter** group. The documentation was checked against the admin screens and the pages: out-of-date edit-screen descriptions for dishes, events, rooms and locations were rewritten, a broken Click tracking link became a real guide, undocumented filters and actions were added, and the documentation site's copy was brought up to date.
- **Theme Settings is easier to find your way around.** The menu now has three groups: **Set up your site** (Brand, Look, Fonts, Content, Pages & menus, then a Checklist: the progress bar counts these), **Features and services** (Blocks, Connect services, Newsletter, Social & sharing: open them in any order, and Save keeps you on the tab and says Saved) and **Support**. The group you are in opens by itself. The Checklist gains a **Where things live** table, and asks about a first journal post and a newsletter sign-up. The Support overview has a **Common questions** section, and tabs point to each other (Brand, Connect services). The guides are brought up to date: getting started, blocks, SEO, FAQ, troubleshooting and developers.
- **Social icons and a Social & sharing tab.** Share buttons on posts and events are now round brand-icon buttons (names are kept for screen readers; an option shows them beside the icons). A new **Social & sharing** tab in Theme Settings picks which share buttons show (Facebook, X, WhatsApp, Telegram, Threads, Email, Copy link and the phone's share button) and holds your profile links for 21 networks (Instagram, Facebook, TikTok, X, YouTube, Threads, Bluesky, Pinterest, WhatsApp, Telegram, Spotify, Snapchat, Mastodon, Reddit, Tumblr, Vimeo, Twitch, Discord, Tripadvisor, Yelp and Google), linked in the footer. The icons come from Simple Icons (CC0, public domain) and are drawn inline, so there is no icon font, stylesheet or extra request to load. The profile links moved from the Brand tab to this tab, with your saved links kept. The journal post sidebar no longer has a scrollbar.
- **Newsletter sign-ups.** A subscribe form in every journal post's sidebar (at the end of the post on phones), in the Journal's follow-along band, and anywhere with the new Newsletter block. A new **Newsletter** tab in Theme Settings picks where sign-ups go: Mailchimp with an API key (checks the connection, optional double opt-in and tag), any service's own form address (Mailchimp's embedded form, Brevo, MailerLite, Kit, Buttondown), a form pasted from Mailchimp or Constant Contact, a link to a hosted sign-up page, or a list kept on this site with a CSV download and WordPress privacy export and erase. The heading, text, button, thank-you and error messages, labels, optional first and last name and the agreement box are all editable, with step-by-step notes for each service.
- **A better journal post, ready for search.** A reading-progress bar, a photo caption, an auto-built "In this post" list from your headings, roomier text, a Reserve a table card, a linked author and a fuller breadcrumb (Home, Journal, category, post). For search and sharing: richer BlogPosting data (photos, publisher, word count, reading time, keywords), article tags for Open Graph, and optional **Search title** and **Search description** fields on every post. Password-protected posts expose no text to search engines.
- **The Journal changes in place.** Clicking a category, Newest or Oldest, a page number or searching swaps the posts on the same screen with a short fade (no page reload), updates the address so Back and shared links still work, and announces the result to screen readers. With JavaScript off, or if anything goes wrong, the links work as normal pages. The fade is skipped when the visitor asks for reduced motion.
- **The Journal: a full blog.** Posts get a redesigned index (featured post, search, category chips with counts, newest or oldest first, a grid, page numbers, press and diner write-up strips, subscribe by RSS), a redesigned single post (byline with reading time, photo, share links, tags, author box, newer and older, more from the same category, review box) and matching category, tag and search pages. Add a press quote or diner review to any post (source, pull quote, rating, link). New blocks: Journal, Journal Post, Latest from the Journal, and Press and Diner Quotes. BlogPosting structured data is added to every post. The Story page gains press quotes, diner write-ups and the latest posts. Demo content adds 14 sample posts with photos, a Journal page and the categories. Sample press and diner quotes are labelled (sample): replace them with real ones.
- **Rooms: a plain form and a fuller room page.** Adding or editing a room is a plain form (no block editor) in the same design as dishes and events: photo and summary, the description, then groups for rates and capacity, at a glance (check-in and check-out times, bathroom, view, what makes it special), amenities, photos with captions, breakfast and policies (house rules, cancellation), nearby places, and questions and answers. The room page now shows a photo mosaic with a full-screen viewer, an at-a-glance strip, jump links, highlights, bed and bath details, house rules, a cancellation callout, a nearby list with walking times and a FAQ, next to the booking card. Demo rooms are filled in. Fields you leave empty do not show.
- **Photos for performers and guests.** Each row in an event's **Performers or guests** list has a **Choose photo** button (Media Library, with a round preview). The photo shows beside the name on the event page.
- **Complete demo content.** Every demo event now has dates that are always in the future, ticket types, seats and a registration deadline, performers with photos, what is included, details, FAQs, a refund note and (where it applies) a menu. Every demo dish has allergens (only where the description names the ingredient), calories, and a flag where it fits. Wine, beer and spirits are no longer tagged vegetarian or vegan. These are sample figures: replace them with your own.
- **Demo content now comes with photos.** "Import demo content" adds a sample photo to every dish (45, including nine new ones such as Welsh rarebit and a Beer & no-alcohol section), each location, event and room, the home page, story, private dining and header images, and a 14-photo gallery with categories. Photos are only added where a place has none, so photos you chose are never replaced. All come from Wikimedia Commons (CC0, public domain or CC BY); `resources/sample-images/CREDITS.md` names each photographer and licence. About 1.5 MB, so replace them with your own photography.
- **Plain form for menu items.** Adding or editing a dish no longer opens the block editor. The dish form sits under the title: a **Choose photo** button (with preview and Remove) beside the description, then Price and sizes, Diet and allergens, and On the menu. Menu and section stay in the sidebar; the separate Featured image box is gone (the photo is the same image). The dish list now shows each dish's photo and price. Page template picker is hidden for dishes.
- **Menu page tools.** Guests can **search** the menu, **hide dishes containing** an allergen, switch between a **List** and a **Photos** layout (remembered on their device), and **print** the menu they are looking at or all menus. The print view is a clean black-and-white page: your name and location, two-column sections, the key, your allergy note and the "Menu updated" date, without the site header, footer or buttons.
- **Allergens, calories and "Sold out today" on every dish.** Tick the nine major allergens (milk, eggs, fish, shellfish, tree nuts, peanuts, wheat, soy, sesame) on a dish, add calories, or mark it sold out for the day. A dish with no allergens ticked has no allergen information; it is not marked allergen-free. Sold-out dishes are marked out of stock for search engines, and calories are added to the menu's structured data.
- **Menu details** on each menu's own edit screen (Food & drink → Menus): intro, when it is served, and an ordering link for that menu alone, such as a takeout or catering menu.
- **Order online at the top of the menu**, and Owner.com, Menufy and SpotOn recognised as ordering services (the button is named after them).
- **A public JSON menu feed** at `/wp-json/cobbleandcandle/v1/menus` (optionally `?location=slug`) for ordering apps, digital menu boards and kiosks.
- **Customise the Full Menu block**: opening layout, list columns, and on/off settings for search, the allergen filter, the layout switch, print, the top order button, calories and "Menu updated".
- **Menu import and export** now include allergens, calories, sold out, and a menu's served hours and ordering link. Spreadsheets with common headings from other systems (`category`, `item name`, `dietary`, `cal`...) are understood, and a file with no menu column goes into a menu called Menu. This needs Cobble & Candle Core with this release.
- **Adding or editing an event is a plain form, with no block editor, in the same design as the dish form.** Events → Add event shows the title, then a card with the event's **Photo** (a Choose photo button with preview) beside a one-line **Summary**, then the **Description**, then **Event details** (when and where, tickets and registration, about the event, the menu) in groups that open and close. Ticket types, performers, details, FAQs and courses are rows you add and remove. Events made before open in the same form with their current details. The `cobble_classic_form_types` filter returns events to the block editor. This is in the Core plugin.
- **Event pages, rebuilt.** A compact head with the key facts (date and time, doors, house, how to attend, age, host) and a small photo, a booking card that sticks beside the page, and these new sections when you fill them in: what is included, performers and guests, details, refunds, and a **FAQ** that opens on a click or the keyboard. Events can now be **cancelled**, **postponed**, **sold out** or **closed** (registration closes), and the page and Events list say so.
- **Tickets and sign-ups.** Paste an **Eventbrite, Facebook, Meetup, Luma** or other tickets link and the button is named after the service. Add the Facebook event link beside it. Or take sign-ups on your own page: name, email, guests and notes, counted against your seats ("8 seats left"). Ticket types with their own prices are listed in the card.
- **Ask a question** form on every event page. Questions and sign-ups are emailed to the event's house and kept under Messages (two new types: *Event sign-up* and *Event question*).
- **Share and calendar.** Share on Facebook, X and WhatsApp, by email, copy the link, or use the phone's share sheet. Add to Google Calendar, or download the file for Apple and Outlook. No share script is loaded.
- **More for search engines:** the Event data now carries its status, online or in-person mode, host, ticket types with deadline, and Facebook event.
- **Click tracking attributes** on the event buttons (`event_register_click`, `event_signup_click`, `event_facebook_click`, `event_calendar_add`, `event_share`). They send nothing until the click tracker from the locations work is also installed.

### Changed

- The **Template** picker is hidden on events, locations and rooms. It only listed the theme's own templates (such as `archive-cobble_location`), and picking one would draw the page with the wrong layout. Each type already uses its own template automatically. Filter `cobble_hide_template_picker` brings it back. Pages keep their picker.
- The Events page's featured photo is smaller, its ticket button is named after the service, and rows and cards show a status badge (Cancelled, Sold out, "3 seats left"). This needs Cobble & Candle Core with this release.
- Buttons in action rows wrap a long label instead of running off the screen. "Get tickets on Eventbrite · $45" was cut off at the right edge on a phone in the Ember Arch style.

## [1.4.7] — 2026-11-07

The footer is one row of at most four columns on desktop. Theme only; the Core plugin has no changes, so there is no update notice.

### Changed

- **Footer layout: one row, at most four columns on desktop.** The footer menu used to drop onto its own row under the brand. It now sits in the first column (in two short columns) under the brand, about line and social icons, and up to three locations fill the other three columns. With more than three locations the footer shows the first three and an "All locations" link to the Locations page. Tablets show two columns and phones one. A long site name wraps instead of running into the next column.

## [1.4.6] — 2026-11-06

A reflow fix found by the 320px axe audit. Theme only; the Core plugin has no changes, so there is no update notice.

### Fixed

- Full-width buttons wrap a long label instead of forcing the page to scroll sideways at 320px. "Call Chandler's Wharf to book" on an event page was 5px too wide (WCAG 1.4.10 Reflow).

## [1.4.5] — 2026-11-06

Text contrast fixes, measured on rendered pixels across all four styles at desktop and phone widths. Theme only; the Core plugin has no changes, so there is no update notice.

### Fixed

- **Text contrast on page headers (Daylight style, and the whole Bed & breakfast page).** The paper-grain texture was drawn over the header's light fade and turned it grey, so the terracotta eyebrow and highlighted words measured about 2.5 to 2.8:1. The grain now sits under the fade, Daylight's phone-width fade is more opaque at the top, its desktop fade holds longer, and the accent colour used for text on headers is a slightly deeper terracotta (`#8F3D1C`) so it stays at 4.5:1 or better where the fade is thin.
- Gallery captions sit on a darker fade, so white caption text measures at least 4.5:1 on bright photos (Ashlar Iron and Daylight were between 3.6 and 4.4:1).
- Ember Arch: text-style links and buttons (such as "Add to calendar") use a lighter orange (`--color-accent-text`) so they read at 4.5:1 on raised panels. Filled buttons are unchanged.

## [1.4.4] — 2026-11-06

Accessibility fixes from an axe, keyboard and Lighthouse audit against WCAG 2.2 AA. The setup wizard change is in the Core plugin, so existing sites are asked to update it (one click, from the copy bundled in the theme).

### Fixed

- The theme now expects Cobble & Candle Core 1.4.4 or later (`CORE_MIN_VERSION`), so sites on an older Core plugin see the update notice.
- **One page header per page.** The setup wizard added a Page Header block to the Contact and Private dining pages on top of the one the page template already shows, so each page had two H1 headings and two Breadcrumb landmarks. The wizard no longer adds it, and a second header found in a page's content is skipped on pages made earlier.
- The Rooms page now uses H2 headings for the room cards, directly under the page H1 (no skipped heading level).
- The "Change location" button scrolls to the top without animation for visitors who ask for reduced motion.
- Checkboxes are 24 by 24 px and the location names in the footer are at least 24 px tall (WCAG 2.2 target size, minimum).

## [1.4.3] — 2026-11-06

The Support tab and ticket form after a WordPress code review: tickets follow the site's privacy tools, guides are saved one option each, the ticket form works better with a screen reader and a keyboard, and the browser tab title names the open tab and guide. All of it is in the Core plugin, so existing sites are asked to update it (one click, from the copy bundled in the theme).

### Added

- **Tickets follow the site's privacy tools.** Support tickets (a name, an email address and a message) are now deleted automatically on the same schedule as guest messages, can be exported and erased from Tools → Export Personal Data and Erase Personal Data, and are covered by the suggested privacy-policy text, which also says the Support tab asks GitHub for guides (GitHub sees the server's IP address). The retention setting on the Brand tab now reads "Keep guest messages and support tickets for (months)".
- The browser tab title now names the open tab and, on the Support tab, the open guide ("Menus ‹ Theme Settings ‹ Site — WordPress"), and it updates when a guide is switched in place, so History, Back and screen readers can tell them apart.

### Changed

- The theme now expects Cobble & Candle Core 1.4.3 or later (`CORE_MIN_VERSION`). Freemius updates only the theme, so sites running an older Core plugin see the "Cobble & Candle Core needs updating" notice with a button that installs the bundled copy.
- **Guides are saved one option each**, with the guide list in a small option of its own, instead of one large option holding every guide. Reading the list on any Theme Settings tab no longer loads guide text, fetching one guide rewrites only that one, and a guide that drops out of the list loses its saved copy. The old combined option is removed.
- The ten-minute back-off after a failed request now applies to the guides only. The optional file-list request uses GitHub's API, which has a low anonymous limit, and its failure used to block opening any guide that had no saved copy.
- Words such as "(opens in a new tab)", "Done:" and "To do:" are filled in when a guide is shown, in the language of whoever is looking, instead of being saved in the language of whoever fetched it.
- The email to support is always written in English (labels and report). The copy sent to the sender is translatable.
- The ticket send counters are per site (on a network, sites no longer throttle each other), and the hourly-limit message no longer states a number.
- The comment on `CORE_MIN_VERSION` now says it is also raised when a release is mostly plugin work existing sites would otherwise never get.

### Fixed

- **The ticket form is easier to use with a screen reader or keyboard.** The result or the list of problems sits in one box that takes focus when the page loads; each problem links to its field; fields with a problem are marked invalid and described by their own message; a line says what the star means. The row actions (Send again, Email it yourself, Remove) are a list with room to tap, and each names its ticket.
- Guides: wide tables and code blocks can be scrolled with the keyboard; a polite "Loading…" announcement is made while a guide loads; the motion preference is read when it is used, not once.
- The ticket post type no longer claims an editor (the message lives in meta) and says plainly that deleting a user keeps tickets. The lists in the left menu keep their list meaning in Safari with VoiceOver. The unused `cobble_docs_forget()` is gone.

## [1.4.2] — 2026-11-06

Fixes from a security review of the Support tab and the ticket form. Tickets keep what you type, a broken guide can no longer hang the tab, and a few hardening points. All of it is in the Core plugin, so existing sites are asked to update it (one click, from the copy bundled in the theme).

### Changed

- The theme now expects Cobble & Candle Core 1.4.2 or later (`CORE_MIN_VERSION`). Freemius updates only the theme, so sites running an older Core plugin see the "Cobble & Candle Core needs updating" notice with a button that installs the bundled copy.

### Fixed

- **Tickets keep exactly what you type.** Backslashes, quotes and angle brackets were being lost: a pasted Windows path such as `C:\wp\file.php` arrived as `C:wpfile.php`, and an error message such as `Uncaught Error in <file>` lost the part in brackets. The subject and message are now stored as typed (in post meta, which WordPress does not rewrite), and the subject in the email header still has brackets and quotes removed.
- **A broken or hostile guide can no longer hang or crash the Support tab.** Quotes nest at most six deep, lists at most six levels, no line is read past 2,000 characters, a paragraph over 6,000 characters is shown as plain text, a guide over 120 KB is refused, and a pattern that gives up keeps the text instead of blanking it. A guide that converts to nothing counts as a failed fetch, so the last good copy is kept.
- **The Support tab no longer waits on GitHub every time GitHub is down.** After a failed request nothing is tried for ten minutes ("Check for a newer version" clears that), the wait per request is 4 seconds, and a failed file-list request (GitHub allows 60 anonymous ones an hour per address) no longer drops the extra guides already known.
- A crafted ticket request that sends an array for the page address no longer ends in a critical error. Sending again a ticket that already went does nothing. A heading link such as `#%zz` in a guide no longer throws an error in the page script.
- Ticket emails stay plain text even when an SMTP plugin forces HTML mail for every message (which collapsed the line breaks).

### Security

- **"Email me a copy" goes only to the address on your WordPress account**, never to an address typed in the form, so a hijacked administrator session cannot use it to mail text of its choice to anyone.
- **Ticket sending is limited site-wide** (ten an hour from the whole site, on top of one every 15 seconds and five an hour per person) and takes a short lock, so two requests at the same moment cannot both get through.
- Tickets are no longer included in Tools → Export, and what was typed in an unsent ticket form and the send counters are removed on uninstall.
- Guide requests no longer follow redirects, and a repository name containing `..` is refused. Outside links in a guide show their address (for example "(wordpress.org)"). The page script only switches in place for a link that stays on its own screen.
- The system report on the ticket form can be read in full before it is sent, and on a network it now lists the plugins active across the network too.

## [1.4.1] — 2026-11-06

The store zip no longer shows the theme demo bar, even on sites that imported the demo content.

### Changed

- **The store zip no longer has the demo bar.** The slim "Theme demo" bar above the header (the style and business-type switchers and "Get this theme") is now left out of `cobbleandcandle.zip`, the version Freemius and buyers get, as the demo strip under it already was. Before, importing the demo content turned the bar on, so a customer's live site could show an advert for the theme. Now the Site Header only renders it when the theme has it, so the block's "Show demo switchers" setting does nothing in the store zip (the editor no longer offers it) and the menu drawer has no switchers either. The demo zip for the theme shop demo site keeps the bar and the strip. The owner guide no longer describes the switchers. CI checks that the bar, the strip and the drawer switchers appear in the demo zip only.

## [1.4.0] — 2026-11-06

A new layout for Theme Settings with a Support tab that reads the guides from the documentation site, and a Create a ticket form. These live in the Core plugin, so existing sites are asked to update it (one click, from the copy bundled in the theme).

### Added

- **A new layout for Theme Settings.** A menu runs down the left and the open tab fills the right. It shows how many of the 8 setup steps are done, and has two toggles, "Set up your site" and "Support", both closed when the page loads (each shows where you are, so a closed toggle never hides it). Below 960px the menu sits above the content as wrapping buttons. Every existing tab works as before.
- **A Support tab that reads the guides from the documentation site.** The guides under Support in the left menu come from the public documentation repository (`matthummel-pa/wp-cobbleandcandle-docs`). The list is read from that repository's README table, plus any other guide file it finds, so a new or renamed guide appears without a plugin update. Choosing a guide swaps it into the right-hand side without reloading the page (back and forward still work, and every link is a real address so it works without JavaScript). Guides are fetched when an administrator opens them and kept for six hours; "Check for a newer version" fetches them again. If GitHub cannot be reached, the last saved copy is shown, or the built-in overview. The Markdown is never trusted: raw HTML is shown as text, only a short list of tags and link types survives, images are not loaded, and the result is filtered again on the way out. Nothing about the site is sent, nothing runs in the background, and it can be turned off with `add_filter( 'cobble_support_remote_docs', '__return_false' )` or `define( 'COBBLE_DISABLE_REMOTE_DOCS', true )`. The overview (get help, what to try first, install notes, the system report) is built in.
- **A "Create a ticket" tab.** A standard support form (name, email, what it is about, how urgent, subject, page address, what happened, and optionally the system report and an emailed copy). Sending it saves the ticket on the site with a reference such as `CC-261106-7K2F` and emails it to the support address (`hello@matthummel.com`, changeable with the `cobble_support_email` filter) with the sender as Reply-To, so support answers by replying. The tab lists the tickets sent from the site, and a ticket whose email could not be sent can be sent again or emailed by hand. Only administrators can use it; every action checks a nonce and the capability; nothing from the form reaches an email header unfiltered (an address must be valid exactly as typed); sending is limited to one ticket every 15 seconds and five an hour. Tickets are deleted on uninstall when "Remove data on uninstall" is on.


## [1.3.2] — 2026-11-05

The demo zip no longer asks for a license key, and the install docs cover a timeout some hosts hit. Nothing changes in the store theme itself.

### Fixed

- **The demo zip no longer asks for a license key.** `cobbleandcandle-demo.zip` is built with Freemius switched off (empty product ID in `functions.php`), so the demo site shows no opt-in or license screen. The store zip is unchanged. CI checks both.

### Changed

- **Install docs cover the “Unpacking the package…” timeout.** If the theme upload stops there with a critical error, PHP ran out of time while copying the theme’s roughly 4,500 files. The troubleshooting page, Getting started and the release install notes now say to extract the zip with File Manager or SFTP, or ask the host to raise `max_execution_time`.

## [1.3.1] — 2026-11-04

A demo strip for showing the theme off, and a separate demo zip so the store zip stays clean.

### Added
- **Demo strip under the demo bar.** For showing the theme off: a second strip inside the demo bar says “Demo content included” and introduces the creator, with a round photo or logo, a one-line tagline and a button (for example “Hire me”) that opens in a new tab. Set it under Theme Settings → Brand → Demo strip. It shows only while the header’s demo switchers are on, never on a live site, hides with the demo bar, and is compact on phones. The photo is not included in a settings backup, because images don’t travel.

### Changed
- **Two zips from every build: a store zip and a demo zip.** `cobbleandcandle.zip` (no demo strip) is what Freemius and buyers get. `cobbleandcandle-demo.zip` is the same theme plus the demo strip, for the theme shop demo site. Releases and `theme-latest` attach both; only the store zip goes to Freemius. In the store zip the strip file is left out, so the strip never shows and the Brand tab doesn't offer its settings. CI checks the zips differ by that one file and loads both.

## [1.3.0] — 2026-11-04

Colours for every style, Google Fonts served from your own site, an announcement bar, a live setup checklist, and a way to back up, move or reset your settings.

### Added
- **Back up, move or reset the Theme Settings.** At the bottom of the Brand tab: download your settings as a `.json` file, load it on another site (you tick which parts to apply), or reset the theme’s own settings to their defaults (a box must be ticked first). The file holds the place (name, description, timezone, what you run), the brand fields, the style and clock, and the block picker. It never holds content, images, the webhook address or secret, service tokens or the “remove data on uninstall” switch, and a file cannot change them, so a file from someone else cannot send your guests’ details to a new address. Files over 100 KB, from another version, or not made by this theme are refused with nothing changed. Other features can add their own part with the `cobble_backup_sections` filter.
- **Announcement bar on the Look tab.** One short line above the header for holiday hours, a special or a closure, with an optional link (web address, page on the site, phone or email), optional start and end dates in the site’s timezone, and a close button that stays closed for that visitor until the message changes. A status line shows whether it is off, scheduled, showing or ended. It hides itself after the end date even on a cached page, uses the accent colour, and needs no script file or style sheet when it is off. Nothing is saved unless every field is valid.
- **Colour pickers for every style on the Look tab.** Under each style (Lampwright, Ember & Arch, Ashlar & Iron, Daylight) is a Colours panel with a picker for each kind of colour: page background, cards, text, muted text, accent, secondary colour, hero background and text, menu board background and text, and footer background and text. An empty box keeps the style’s own colour, read from the theme so it never drifts. A small preview and a readability list update as you pick; a colour that would make text too faint to read is not saved, and nothing is saved until every colour is right. Shades that depend on your choices are worked out for you: button text is black or white, and the hero accent, footer accent, footer text shades, focus ring, small labels and menu board title stay readable on their backgrounds. Each style’s colours are used on pages that show that style, and in the block editor. Included in Back up, move or reset (the Look part). This replaces the single accent colour box.
- **A live setup checklist on the Done tab.** It shows what is finished and what is still to do, worked out from the site as it is now (so it stays right when something is changed elsewhere), with a **Fix this** link on every open item and a progress bar. Needed before going live: name and description, timezone, a location, opening hours for every location, a menu, rooms (when you run them), a front page with Menu and Reservations pages, a header menu, clean links, and a health check with no problems. Worth doing: logo, a way to book or call at every location, cuisine and price range, a social profile, https. The heading reads "Almost open" until everything needed is done, then "You’re open".
- **Google Fonts, served from your own site.** A new **Fonts** tab in Theme Settings lets the owner search the Google Fonts library (the same list WordPress's Site Editor offers), add a font with the styles they want, and choose it for headings and for text, with a heading weight. The site downloads the files once into its uploads folder (only from Google's font file server, only real WOFF2 files, all-or-nothing), so **visitors never contact Google**. The choice is applied through the theme's own font variables, so every block, template and the page editor follow it; the theme's own headline preload is skipped when it would be unused, and the chosen fonts are preloaded instead. The tab shows how much the fonts add to each page against the 120 KB aim and marks fonts that are over 100 KB on their own. Up to six fonts of up to six styles; remove one and its files go; **Go back to the theme's fonts** undoes it all. Uninstalling with "Remove data" ticked deletes them.

### Fixed
- **Phone widths.** The header name now wraps onto a second line instead of running into the menu button when a wide font is used (a long name in a wide, capitalised font could overlap it on a phone). In Theme Settings, the Pages and Fonts tables stack into rows on small screens instead of squeezing the page names into a sliver. The labels of tick boxes and radio buttons are at least 24px tall, so they are easy to tap.

## [1.2.0] — 2026-11-04

Theme Settings is rebuilt as one guided page, setup installs itself, and events can come in from Eventbrite.

### Added
- **Blocks tab in Theme Settings.** Lists the blocks that come with the theme, grouped by purpose, so the owner can choose which appear in the editor's block picker, with a "Show all blocks" button. Un-ticked blocks are only hidden from the picker: blocks already on pages keep rendering and stay editable, and patterns that contain them still insert. New blocks start on. Template-only blocks (Event Details, Room Details, Site Footer) are not listed. Each card has an icon and its description, and a tile bar (All plus one per group, each showing how many blocks it holds) shows one group at a time with a short animation (none with reduced motion). Each group has its own address, and Save returns to the group you were on.
- **A one-click Pages & menus step, with a Customize panel.** The step opens with a short summary of what it will do (new pages, pages already there, menu links to add) and one **Create pages and menus** button. Under **Customize pages and menus** every page shows whether it already exists (with Edit and View links), and each new page has a panel for your own heading and intro, tickable sections (the theme's layout, plus blocks such as the page header, hours or events) and your own text. New pages: Contact, Private dining, and Tavern and Bed & Breakfast landing pages, ticked according to what the place runs. Also: create pages as drafts, and on a new site with plain links, switch to clean links such as /menu/.
- **Connect Eventbrite.** A new "Connect services" step in setup (and any time at Settings → Theme Settings → Connect services) takes the owner's own Eventbrite private token, checks it, and brings upcoming events into Events as drafts with the Eventbrite page as the booking link. Times, link and seats refresh daily or with Sync now; the owner's title, text and price are never overwritten. Read-only: nothing is written to Eventbrite. Disconnect removes the token. Other services still connect with a pasted link.

### Changed
- **Simpler install.** After the theme is activated, Cobble & Candle Core installs and activates itself the first time an administrator opens the dashboard, and the setup wizard opens, with no notice to click. It never replaces a plugin that is already running (an old pre-1.0 copy still waits for the notice's button), and if the host does not allow it, the notice and its button stay, now with the reason. CI checks both paths on an nginx host.
- **One Theme Settings page, with a Brand tab.** "Restaurant setup" is now **Settings → Theme Settings**, and the separate **Settings → Restaurant** page is gone. "Your place" and the old Restaurant settings are one **Brand** tab with one Save button: name, description, what you run and timezone, then logo, brand line, year, search, currency, social profiles, connections and privacy. Look keeps the style and the clock, and no longer repeats the brand line, year and currency. The tabs are Brand, Look, Content, Pages & menus, Blocks and Done, in one row (the quick links to Menus, Bookings and the rest stay on the other screens). Old Restaurant and Your place bookmarks open the Brand tab. A webhook address that is rejected is explained on the same page after Save.
- **Menus are topped up, not only filled.** The menu step shows what each menu has and what it would add, and adds only the missing links (so a page made later joins the menus), never removing or reordering anything. Before, only an empty menu was filled. A summary of what was created, kept and added is shown afterwards.

### Upgrading
- **Update the Cobble & Candle Core plugin with the theme.** The new Theme Settings screens, the Eventbrite connection and the Blocks tab all live in the Core plugin. The theme now expects Core 1.2.0, so a notice in wp-admin offers the bundled update on sites that run 1.1.x. Until it is updated, the new features are missing.
- **Where things moved.** Settings → Restaurant and Settings → Restaurant setup are now **Settings → Theme Settings**. Old bookmarks open its **Brand** tab. The brand line, year established and currency moved from Look to Brand, and Look keeps the style and the clock.
- **Menus.** Running the Pages & menus step again now adds the links a menu is missing. It never removes, renames or reorders links, and it only links published pages.
- **Eventbrite.** The token is stored on your site until you press Disconnect, which removes it from the site only. To cancel it completely, also delete it on Eventbrite's API keys page. The connection is read-only.

## [1.1.1] — 2026-11-03

### Added
- **Install steps for hosts that refuse the upload.** Some hosts' web servers reject any upload over about 1 MB with `413 Request Entity Too Large`, before WordPress sees it, and cannot be changed from the site. The owner guide (Troubleshooting → *Install when the host refuses the upload*, linked from Getting started) now gives the File Manager, SFTP and SSH routes. Every GitHub Release carries the same instructions and a `cobbleandcandle.zip.sha256` checksum to check that an upload arrived intact. `scripts/probe-upload-limit.py` measures a host's real limit without uploading anything.
- **Pick your timezone in setup.** The first setup step ("Your place") now has a Timezone dropdown. "Open now" and booking times follow it, including daylight saving, and Status → Timezone stays on "Check" until a city is set. Leaving the dropdown on "Select a city" keeps whatever is already saved.

## [1.1.0] — 2026-11-03

### Added
- **Send requests to another system (webhook):** an optional https address and secret in Settings → Restaurant → Connections. Table requests, private dining inquiries, contact messages and room booking requests are passed on in the background as JSON signed with HMAC-SHA256, tried once more after five minutes if the first try fails, and logged without guest details. The address is checked when saved (a rejected new address keeps the old one) and again when sent. A secret you paste is kept exactly as typed, and it is hidden in Settings behind a Show / Hide button. At most 200 deliveries wait at once, and waiting details are kept in a temporary record, not the cron option, and removed on delivery, on deactivation and on uninstall. New `cobble_inquiry_requested` and `cobble_contact_requested` actions and `cobble_webhook_payload` and `cobble_webhook_max_pending` filters. The existing `cobble_reservation_requested` action gets a third argument, `$stored`; listeners that take two arguments keep working. A table request is not passed on when both the email and the stored copy failed, because the guest is shown an error and will try again. Owner and developer guide: **Send requests to another system**.

### Changed
- **Update the Cobble & Candle Core plugin together with the theme.** The webhook lives in the Core plugin, and updating the theme does not update the plugin. When the plugin is older than the theme expects (1.1.0 or later), wp-admin now shows **Cobble & Candle Core needs updating** with an **Update Cobble & Candle Core** button that replaces it with the copy bundled in the theme. You can also upload the `cobbleandcandle-core.zip` that comes with the theme (Plugins → Add New → Upload Plugin → **Replace current with uploaded**). New installs get the right plugin from the admin notice. The build refuses a theme zip whose bundled plugin is older than the version the theme expects.

### Fixed
- **A Reservations block no longer fails the page when the Core plugin is older than the theme.** The block called a function that only newer plugins have, so a site that updated the theme but not the plugin could show a PHP error on a page with the block (locations in OpenTable, Resy or provider mode). It now skips that check and the admin is told to update the plugin.
- Uninstall now visits every site on a multisite network. It stopped at the first 100.

## [1.0.2] — 2026-11-02

### Added
- **Install preflight:** before the theme loads, it checks PHP 8.3 or newer, the PHP extensions Acorn needs (json, mbstring, ctype, filter, tokenizer) and the `vendor` folder. On a host that cannot run the theme, wp-admin shows what is missing and what to ask the host for, and a fresh activation switches back to the previous theme with the same message, instead of a fatal error. If the theme is already active when the check fails (for example the `vendor` folder was deleted), visitors get a plain "temporarily unavailable" page with HTTP 503 instead of WordPress's critical error page, and admins see the reason. When `wp-content` is read-only, compiled templates go to a folder in uploads through Acorn's `ACORN_STORAGE_PATH`, with deny files for Apache and IIS (nginx ignores them).
- **Works with the services owners already use:** a built-in list of booking, ordering, delivery, hotel and ticketing services (OpenTable, Resy, SevenRooms, Tock, Yelp, Tablein, Quandoo, TheFork, Eat App, ResDiary, Toast, Square, ChowNow, Olo, Slice, MenuDrive, Popmenu, Clover, Revel, DoorDash, Uber Eats, Grubhub, Cloudbeds, Little Hotelier, Lodgify, Beds24, Sirvoy, Mews, Guesty, Hostaway, Airbnb, Booking.com, Vrbo, Eventbrite, Ticket Tailor, Tripleseat). A pasted link is recognised from its host, so buttons are named after the service. No API keys. Anything not listed still works as a plain link; the `cobble_providers` filter adds more.
- **Another booking system** as a booking mode: the booking page opens in a frame when the service allows framing and as a clear "Book on {service}" button (with the house's phone number) when it does not. The theme checks the page's headers once in the background after the link is saved.
- **More ordering links** per location (Toast, Square, ChowNow, DoorDash, Uber Eats, Grubhub and others). The menu page shows a button for each, in the visitor's chosen house. Ordering and reservation actions are added to the Restaurant structured data.
- Owner guide: **Booking, ordering and other services**.
- **Release checks:** every pull request builds the install zip, installs it with `wp theme install` into clean WordPress sites (PHP 8.3 and 8.4; WordPress 6.6 and latest), and loads the front end, theme assets and wp-admin. Three more installs are broken on purpose (no `vendor` folder at activation, no `vendor` folder on an active theme, no `mbstring`) to check the preflight explains each one. A tagged release now runs these checks first and publishes only the zip that passed. `docs/FREEMIUS.md` describes the gate and the dry run.

### Changed
- The booking link field is now called "Booking page link". Existing OpenTable, Resy, native and call settings work as before.
- **Smaller, safer install zip:** the release zip drops the dev `scripts/` folder, Windows `.exe` and CLI `bin/` files (shared-host malware scanners quarantine these), about 800 unused Carbon locale files, and internal docs, turns the screenshot into a JPEG when ImageMagick is available, and sets plain 644/755 permissions for strict hosts. The pack step now fails on symlinks, source maps, stray archives, paths over 150 characters, single files over 1.1 MB, or a zip over 9 MB.

## [1.0.1] — 2026-11-01

### Added
- **Release workflow warns when the Freemius upload is skipped:** a tag pushed without `FREEMIUS_API_TOKEN` or `FREEMIUS_PRODUCT_ID` now shows a warning and a run summary instead of a quiet notice. The GitHub Release still gets the zip. `docs/FREEMIUS.md` says the workflow reads only those two settings.
- **Documentation:** a new Patterns guide; the guides now cover the license and updates, the demo switchers, form length limits, the 10-request cap per room and the editor breakpoints; the developer page lists six more filters and the licensing action. Buyer-facing docs moved to the public repository `wp-cobbleandcandle-docs`; `SUPPORT.md` and `SECURITY.md` now point to email because this repository is private.
- **B&B pattern set** for inns: the Rooms archive now shows what a stay includes, a policies table and a stay & dine call to action under the rooms, and five section patterns can be dropped on any page: **What comes with the key**, **Good to know** (policies table), **Stay & dine** call to action, **Around the house** (area guide), and **Questions guests ask** (FAQ rows built from core Details blocks). Core table and details blocks pick up the theme's tone. Demo copy matches the demo data: the Hayloft is the family and dog-friendly room, parking is the Harbour Street garage, and the first-night table is the “Stay & dine” opt-in.
- **Freemius licensing and updates**: the Freemius WordPress SDK is a dependency and the init snippet sits at the top of `functions.php`, set up for Freemius product 42939 (premium-only, no free build). A tagged-release workflow (`release-freemius.yml`) checks the tag against the `style.css` version, builds the zip, attaches it to the GitHub Release and uploads it to Freemius as a pending version. Setup and release steps are in `docs/FREEMIUS.md`.
- **Editor breakpoints** (WordPress 7.1): `settings.viewport` in `theme.json` sets mobile to 767px and tablet to 1023px, matching the theme's own CSS breakpoints, so the editor's responsive previews and block visibility follow the same widths as the front end.
- **Block locking** on the B&B home pattern: the hero and rooms sections can be edited but not moved or removed, so a client can change copy without breaking the page.

- **Design polish** (tokens only, about 0.7 KB gzipped): buttons press down and lift on hover (only with a hover-capable pointer and no reduced-motion preference), the hero outline button gets a hover colour, FAQ rows get hover and open states, balanced headings and `pretty` wrapping on ledes, tabular figures on prices, themed text selection, scroll offsets under the mobile bar and category bar, and Windows High Contrast support for selected tabs, chips, slots and calendar days.

### Changed
- **Lighter placeholder illustrations:** the hero street and the restaurant front drawings are built from far fewer SVG elements (1,243 became 164 across the two) by merging the cobblestone and lit-window shapes into a few paths each. They look the same and the page has about 1,000 fewer elements, which cuts the mobile main-thread work that held Lighthouse Performance in the 70s. Sites with real photos never print these drawings.

### Fixed
- **Security hardening:** public forms (inquiry, contact, table request, room booking) reject over-long values (name 200, email 254, phone 40, message 4,000 characters) instead of storing and mailing them; a room holds at most 10 unanswered requests at once (filter `cobble_room_pending_limit`), so `name+1@` addresses cannot block a calendar; the iCal import field can only be edited by editors and above, because the server fetches those links hourly.
- **Accessibility:** form errors are announced (`role="alert"`); diet badges carry their full name for screen readers; the reservation widget no longer reports `aria-busy` backwards; the demo bar focus ring and the Ashlar & Iron success message meet contrast; the theme switcher keeps its names for screen readers on phones; tab and category-bar focus rings are no longer clipped.
- The Good to know and Questions guests ask sections have side gutters on phones.
- The Event Details “Reserve” link uses the Reservations page the owner picked, not a guessed `/reservations/` URL.
- The Site Editor preview no longer sends a template id as `post_id` (the block renderer expects a number).
- `readme.txt` Stable tag matches the 1.0.0 release in the theme and the plugin.
- FAQ rows: removed an unused transition and hid the decorative “+” / “–” from screen readers.
- Composer metadata points support at hello@matthummel.com and this repository instead of the Sage project.

## [1.0.0] — 2026-10-04

### Added
- **Three demos in one theme:** Restaurant, Tavern and B&B home pages (patterns `home-tavern`, `home-bnb`) with a “Demo” switcher in the header next to the style switcher. A page can declare its kind (`cobble_kind`): it gets a paired look (Lampwright / Ashlar & Iron / Daylight), “Book a stay” on the B&B, and Stay first in the mobile bar. The demo import creates the pages and turns the switchers on.
- **Demo bar** above the header (theme demo only): business type, the four styles, a “Get this theme” link and a close button that hides it for the session. The utility bar is back to location, status and phone.
- **Rooms & stays (B&B)**: rooms with nightly and weekend prices, minimum stay, units and amenities; a live availability calendar; booking requests confirmed from the dashboard with guest emails; two-way iCal sync with Airbnb, Booking.com and Vrbo; HotelRoom structured data.
- **Stay & dine**: guests can add a dinner table on their first night when booking a room.
- **Setup wizard** (Settings → Restaurant setup) with one-click demo import, pages and menus; no WP-CLI needed.
- **Menu CSV import and export** with a preview step.
- **Messages**: every table request, inquiry and contact message is saved in the dashboard as well as emailed.
- **Status & logs** (Tools → Cobble & Candle status): health checks, test email, event log, system report, `cobble_log` hook for error trackers.
- **Daylight** style (café & brunch), the fourth style direction.
- **Right-to-left** language support.
- Branded admin screens; mobile bar **Stay** button; “Staying the night?” card on Reservations.
- Owner setup: logo upload, brand line, year established, currency, social profiles, 12/24-hour clock.
- SEO layer: Restaurant, Menu, Event, Organization, WebSite and BreadcrumbList schema; meta and share tags; Yoast and Rank Math integration.
- Translation: all copy translatable, `.pot` files, `wpml-config.xml`.
- Packaging: screenshot, readme, licences, bundled plugin with one-click install, uninstall clean-up (opt-in).
- Privacy: personal-data export/erase for bookings and messages; automatic deletion of old messages (default 12 months).

### Changed
- **Unique prefix:** every function, hook, option, post type, taxonomy, meta key and handle now uses `cobble_` (was the generic `cc_`). Existing sites are migrated automatically and once on update; URLs don’t change, and calendar-feed / `.ics` links and the saved-location cookie from before keep working. Theme and plugin must be updated together (both 1.0.0); the theme shows an “Update Cobble & Candle Core” notice while an older plugin is active. WPML translation links are migrated too. Purge the page cache after updating so forms use the new field names. Custom code that used `cc_*` hooks or functions needs the new names (see [Developers](docs/guide/developers.md)).

### Fixed
- Dishes now open in the block editor with their Price & details panel (previously the classic screen showed raw custom fields).
- Active menu-section chip label was invisible (accent on accent).
- Menus load with one query instead of one per section; placeholder art is drawn once per page.
- Responsive and accessibility fixes from the product audit: timezone-correct weekdays, escaped titles and links, landmarks, footer headings, “Continued” link text.

### Security
- Hardened booking engine (capabilities, request limits, feed validation), forms (stable choice keys, client-IP filter) and setup wizard (never overwrites owner settings). See the pull requests for details.

[Unreleased]: https://github.com/matthummel-pa/wp-cobbleandcandle/commits/main
