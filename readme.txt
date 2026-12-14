=== Cobble & Candle ===
Contributors: matthummel
Requires at least: 6.9
Tested up to: 7.1
Requires PHP: 8.3
Stable tag: 1.12.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

A candlelit block theme for restaurants, taverns and bars: live opening hours, menus with dietary filters, reservations, events and locations.

== Description ==

Cobble & Candle is a full site editing theme for restaurants, restaurant groups, taverns and bars. Three style variations (Lampwright, Ember & Arch, Ashlar & Iron) change type, colour, texture and illustration together.

With the bundled Cobble & Candle Core plugin you get:

* Multi-location support with a location switcher and live "Open now · closes 11pm" status, holiday hours and 12/24-hour time.
* Menus with tabs, section links, dietary filters (vegetarian, vegan, gluten-free, spicy), an allergen key and per-location availability.
* Reservations three ways per location: a table-request form with real time slots, an OpenTable or Resy widget (loaded on click), or call to book.
* Events with Add to calendar (.ics), private dining inquiries, a filterable gallery with a lightbox, and a contact form.
* Restaurant, Menu, Event and Breadcrumb structured data that works alongside Yoast SEO and Rank Math.

== Installation ==

1. Appearance → Themes → Add New → Upload Theme: upload cobbleandcandle.zip and activate.
2. The Cobble & Candle Core plugin (bundled with the theme) installs itself and the setup wizard opens. If your host blocks that, use the notice's button.
3. Settings → Theme Settings → Brand: add your logo, brand line, cuisine, currency and social profiles.
4. Add Locations, Menu items and Events from their menus in the dashboard.
5. Create pages from the starter patterns (Menu, Reservations, Gallery, About) and set your home page.

Requires PHP 8.3 or newer (Acorn 6).

== Frequently Asked Questions ==

= What works without a license? =
The menu: dishes, menus and sections, spreadsheet import and export, the menu feed and the menu blocks, with the header, footer and blog. Everything else is marked Pro in Theme Settings and unlocks with a license. Content you have saved is kept.

= Do I need a page builder? =
No. Everything is edited in the WordPress Site Editor and block editor.

= Can I use my own booking provider? =
Yes. Each location can use the built-in request form, an OpenTable or Resy widget, or phone bookings.

= Is it translation ready? =
Yes. Translation templates are in resources/lang/ (theme) and the plugin's languages/ folder. A wpml-config.xml is included for WPML and Polylang.

== Changelog ==

= 1.12.0 =

* Free edition: without a license the menu features run; a license unlocks everything else. Saved content is kept.
* Needs Cobble & Candle Core 1.12.0.

= 1.11.0 =
* Every block now has its own editor: Hero, Story, Reviews and Private Dining keep their copy on the canvas, and the other fourteen get grouped settings with photo pickers, category and placeholder-art menus and a live preview.
* Needs Cobble & Candle Core 1.11.0.

= 1.10.1 =
* Needs Cobble & Candle Core 1.10.1.
* Mobile Action Bar: Call falls back to the brand number when a location has none, and Call and Directions hide when there is nothing to link to.
* Journal filters with two Journal blocks on a page, searches during a page load, and Back after a quick second click now behave.
* After a theme update, the mobile menu keeps working until Core is updated.

= 1.10.0 =
* Needs Cobble & Candle Core 1.10.0 (WordPress offers a one-click install from the copy bundled in the theme).
* Alpine.js is gone: the mobile menu, menu tabs, event filters, locations explorer, mobile action bar, journal filters, reading progress bar, share buttons and newsletter form all run on the WordPress Interactivity API. The theme's own script is now under 1 KB.
* Site Header, Menu Teaser, Events Archive, Locations Explorer, Mobile Action Bar, Journal, Journal Post and Newsletter Sign-up get real editor controls.
* Fix: the mobile action bar's Call button now follows the visitor's chosen location.

= 1.9.0 =
* Needs Cobble & Candle Core 1.9.0 (WordPress offers a one-click install from the copy bundled in the theme).
* Reservations, Room Details and Gallery Grid run on the WordPress Interactivity API instead of Alpine: the table request form, the room availability calendar and stay picker, and the photo filter and viewer.
* Those three blocks get real editor controls, including a photo picker with thumbnails for Gallery Grid.

= 1.8.0 =
* Needs WordPress 6.9 and Cobble & Candle Core 1.8.0 (WordPress offers a one-click install from the copy bundled in the theme).
* Open-now hours, the location switcher and the menu filters run on the WordPress Interactivity API instead of Alpine.
* Hours Strip, Full Menu, CTA Band and Location Details get real editor controls, menu variations and location bindings.

= 1.7.0 =
* In Cobble & Candle Core: optional AI helpers for staff, an opt-in guest chat, one-subject llms files for menus, rooms and events, and three more tools for AI assistants (search, and table and room requests you can allow). Password-protected content is no longer included in the llms files or tools.
* This release needs Cobble & Candle Core 1.7.0: WordPress shows an update notice with a one-click install from the copy bundled in the theme.

= 1.6.0 =
* AI search and assistants, in Cobble & Candle Core: /llms.txt and /llms-full.txt built from your live hours, menus, rooms and events, robots.txt rules for the published AI crawlers, and five read-only tools for AI assistants (WordPress 6.9 or newer). On by default, nothing is sent to any AI service. Switches are under Theme Settings → Brand → AI search & assistants.
* This release needs Cobble & Candle Core 1.6.0: WordPress shows an update notice with a one-click install from the copy bundled in the theme.

= 1.5.1 =
* The footer's bottom bar shows your copyright beside a Legal Links menu (privacy policy, terms, accessibility and cookie policy), and the accepted payment methods ("We accept"), for the whole site or per location.
* This release needs Cobble & Candle Core 1.5.1: WordPress shows an update notice with a one-click install from the copy bundled in the theme.

= 1.5.0 =
* The Journal: a full blog with categories, a featured post, search, press quotes and diner write-ups, a contents list, share buttons and a reading-progress bar on each post, and the Story page shows your latest posts and quotes.
* Newsletter sign-ups in every post's sidebar and the Journal, sent to Mailchimp, Constant Contact (pasted form or link) and others; a Social & sharing tab picks share buttons and profile links with icons.
* Dishes, events and rooms have a plain edit form with a photo picker, and richer pages: menu search, allergens, calories, print and a menu feed; events with tickets, sign-ups, performers and FAQs; rooms with a photo mosaic, policies, nearby places and questions.
* Theme Settings is organised into setup steps and features and services, and the demo import comes with photos.
* This release needs Cobble & Candle Core 1.5.0: WordPress shows an update notice with a one-click install from the copy bundled in the theme.

= 1.4.7 =
* The footer is one row of up to four columns on desktop: the brand and footer menu in the first column, then up to three locations. With more than three locations, an "All locations" link goes to the Locations page. Tablets show two columns and phones one.

= 1.4.6 =
* Long button labels (such as "Call <location> to book" on an event page) wrap on narrow screens instead of making the page scroll sideways.

= 1.4.5 =
* Page header text (the small label and the highlighted words) is easier to read in the Daylight style and on the Bed & breakfast page.
* Gallery captions are easier to read on bright photos.
* Ember Arch: text links such as "Add to calendar" use a lighter orange.

= 1.4.4 =
* Contact and Private dining pages made by the setup wizard no longer show two page headings and two breadcrumbs; older pages show one.
* The Rooms page headings no longer skip a level.
* "Change location" scrolls without animation when reduced motion is on.
* Checkboxes and the footer location links are larger, to meet the WCAG 2.2 minimum target size.
* Update Cobble & Candle Core when WordPress asks (one click, from the copy inside the theme).

= 1.4.3 =
* Support tickets follow your site's privacy tools: they are deleted on the same schedule as guest messages, and can be exported and erased from Tools.
* The ticket form is easier to use with a screen reader or a keyboard: errors take focus and link to their fields, and the row actions are easier to tap.
* The browser tab title names the open tab and guide. Guides load more lightly and show in each administrator's own language.
* These changes are in Cobble & Candle Core: update it when WordPress asks (one click, from the copy inside the theme).

= 1.4.2 =
* Support tickets keep exactly what you type: a pasted Windows path or an error message with <angle brackets> is no longer cut short.
* A broken guide can no longer hang the Support tab, and the tab no longer waits on the documentation site when it is unreachable.
* Hardening: "Email me a copy" goes only to your account address, ticket sending is limited across the whole site, and tickets are kept out of exports.
* These fixes are in Cobble & Candle Core: update it when WordPress asks (one click, from the copy inside the theme).

= 1.4.1 =
* The "Theme demo" bar above the header (style switchers and "Get this theme") is no longer part of the theme you buy, so it can never show on your live site, even if you imported the demo content. The demo content itself is unchanged.

= 1.4.0 =
* New layout for Theme Settings: a menu down the left with your setup progress, the setup steps and Support.
* Support tab: install notes, what to try first, and the guides from the documentation site, opened without leaving the page.
* Create a ticket: a support form that saves the ticket with a reference number and emails it to support. Replies come to your email address.
* These features are in Cobble & Candle Core: update it when WordPress asks (one click, from the copy inside the theme).

= 1.3.2 =
* Install help: if uploading the theme stops at "Unpacking the package..." with a critical error, the host ran out of PHP time. The docs now say to extract the zip with File Manager or SFTP, or ask the host to raise max_execution_time. The demo zip for the theme shop no longer starts Freemius. Nothing else changes in the theme.

= 1.3.1 =
* A demo strip for showing the theme off (set under Theme Settings → Brand → Demo strip), and a separate demo zip for the theme shop demo. The store zip never has the strip.

= 1.3.0 =
* Colour pickers for every style with a readability check, Google Fonts served from your own site, an announcement bar, a setup checklist, and back up, move or reset for your settings. Update the Core plugin with the theme: a notice in wp-admin offers it, and the new Look tab features need it.

= 1.2.0 =
* Core installs itself when you activate the theme, one Theme Settings page with Brand and Blocks tabs, a one-click Pages & menus step where you can add your own page text, and an optional Eventbrite connection for your events. Update the Core plugin with the theme to get them. Full notes in CHANGELOG.md.

= 1.1.1 =
* Install steps for hosts that refuse the upload (File Manager, SFTP and SSH), a checksum with every release, and a Timezone setting in setup so "Open now" and booking times are right. Full notes in CHANGELOG.md.

= 1.1.0 =
* Send table requests, private dining inquiries, contact messages and room booking requests to another system (a CRM, spreadsheet or chat tool) with a signed webhook. Update the Cobble & Candle Core plugin with the theme. Full notes in CHANGELOG.md.

= 1.0.2 =
* Works with the booking, ordering and room services owners already use (36 built in, including OpenTable, Resy, Toast and Square), a smaller install zip, and an install check that explains what a host is missing instead of crashing. Full notes in CHANGELOG.md.

= 1.0.1 =
* Licensing and updates through Freemius, the B&B pattern set, new Patterns guide, editor breakpoints and design polish. Full notes in CHANGELOG.md.

= 1.0.0 =
* First stable release: restaurant, tavern and B&B demos, rooms and stays, setup wizard. Full notes in CHANGELOG.md.

= 0.1.0 =
* Initial release.

== Copyright ==

Cobble & Candle WordPress Theme, Copyright 2026 Matt Hummel.
Cobble & Candle is distributed under the terms of the GNU GPL version 2 or later.

This program is free software: you can redistribute it and/or modify it under the terms of the GNU General Public License as published by the Free Software Foundation, either version 2 of the License, or (at your option) any later version. This program is distributed in the hope that it will be useful, but WITHOUT ANY WARRANTY; without even the implied warranty of MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the GNU General Public License (LICENSE) for more details.

== Resources ==

* Sage, Copyright Roots, MIT License (licenses/sage-LICENSE.md), https://roots.io/sage/
* Acorn and Laravel (Illuminate) components, Copyright Roots and Taylor Otwell, MIT License, https://roots.io/acorn/
* Alpine.js, Copyright Caleb Porzio and contributors, MIT License, https://alpinejs.dev/
* Tailwind CSS, Copyright Tailwind Labs, MIT License, https://tailwindcss.com/
* Bodoni Moda, Copyright 2020 The Bodoni Moda Project Authors, SIL OFL 1.1 (resources/fonts/licenses/bodonimoda-OFL.txt)
* Mulish, Copyright 2016 The Mulish Project Authors, SIL OFL 1.1 (resources/fonts/licenses/mulish-OFL.txt)
* EB Garamond, Copyright 2017 The EB Garamond Project Authors, SIL OFL 1.1 (resources/fonts/licenses/ebgaramond-OFL.txt)
* Marcellus, Copyright (c) 2012 Brian J. Bonislawsky DBA Astigmatic, SIL OFL 1.1 (resources/fonts/licenses/marcellus-OFL.txt)
* Alegreya Sans, Copyright 2013 The Alegreya Sans Project Authors, SIL OFL 1.1 (resources/fonts/licenses/alegreyasans-OFL.txt)
* Outfit, Copyright 2021 The Outfit Project Authors, SIL OFL 1.1 (resources/fonts/licenses/outfit-OFL.txt)
* Illustrations and icons: original work for this theme, GPLv2 or later.
* screenshot.png: the theme's own illustrations, GPLv2 or later.
