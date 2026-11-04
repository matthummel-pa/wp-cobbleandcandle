# Getting started

## Requirements

- WordPress **6.6+** and PHP **8.3+** (ask your host; most offer 8.3).
- “Post name” permalinks and a city timezone (Settings → General). The setup wizard reminds you.
- An email setup that works. Install [WP Mail SMTP](https://wordpress.org/plugins/wp-mail-smtp/) if your host’s mail is unreliable.

## Install

1. **Appearance → Themes → Add New → Upload Theme** → choose `cobbleandcandle.zip` → **Install** → **Activate**. If the upload fails with **413 Request Entity Too Large**, your host’s web server refuses big uploads: follow [Install when the host refuses the upload](troubleshooting.md#install-when-the-host-refuses-the-upload) instead.
2. Cobble & Candle Core installs itself the first time you open the dashboard after activating, and takes you to the setup wizard. The plugin is bundled inside the theme; it holds your locations, menus, events, rooms and bookings so they survive a theme change. If your host does not let WordPress install it automatically, a notice appears instead: click **Install & activate Cobble & Candle Core**.
3. You land in the **setup wizard**.

## The setup wizard (Settings → Theme Settings)

| Step | What you do |
| --- | --- |
| **Your place** | Name, one-line description, what you run (restaurant, bar or tavern, rooms) and your timezone. Pick your city so "Open now" and booking times are right and follow daylight saving. |
| **Look** | Pick a style (Lampwright, Ember & Arch, Ashlar & Iron, Daylight), brand line (“Tavern & kitchen”), year established, currency and 12/24-hour clock. |
| **Content** | **Import the demo** (3 houses, 4 menus, events, 4 rooms, plus Tavern and Bed & Breakfast home pages) to see everything working, or **start with your own location**. |
| **Pages & menus** | Shows each page and whether it exists. Tick the ones to create (Home, Menu, Reservations, Gallery, Our story, Contact, Private dining, and a Tavern or Bed & Breakfast page). For every new page, open **Choose sections and add your text** to type your own heading, intro and text and to pick which sections it has. You can create the pages as drafts to read first. The menus step adds only the links that are missing and says exactly which; nothing is removed, renamed or moved, so it is safe to run again. Afterwards a summary lists what was created, kept and added, with links to edit each page. Pages you already have are never changed. |
| **Done** | Links to the next steps below. |

Each step saves on its own; you can stop and come back. Re-running it never duplicates pages or menu links.

## Your first hour

- [ ] **Locations**: set opening hours and holiday hours for each house ([guide](locations-and-hours.md)).
- [ ] **Menus**: import your menu from a spreadsheet: Food & drink → Import / export ([guide](menus.md)).
- [ ] **Settings → Theme Settings → More settings**: upload your logo, add social profiles, check currency.
- [ ] **Tools → Cobble & Candle status**: send a test email; fix anything marked *Problem*.
- [ ] **Rooms** (if you have them): set prices and paste your Airbnb / Booking.com calendar links ([guide](rooms-and-stays.md)).
- [ ] Replace demo photos with your own (Media → Add New, then set each dish, room or page photo).
- [ ] Delete the demo content you don’t need (Locations, Food & drink, Events, Rooms, and the Tavern and Bed & Breakfast pages). The demo import also turns on the demo switchers in the header; see [Branding & styles](branding-and-styles.md#demo-switchers) to turn them off.

## Licence and updates

The theme is sold with a licence key. Updates and support come with an active licence; if it expires, the theme and your site keep working, you just stop receiving updates and support. When you first activate the theme, enter the key from your purchase email on the licence screen that appears.

## Updating

With an active licence, updates are offered in the usual place (**Dashboard → Updates**, or **Appearance → Themes**). You can also upload the newer `cobbleandcandle.zip` the same way as the first install; WordPress offers **Replace current with uploaded**. Your content is untouched. Purge your page cache afterwards.
