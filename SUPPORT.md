# Support — Cobble & Candle

Cobble & Candle is a WordPress block theme for restaurants, taverns and inns, with a companion plugin (**Cobble & Candle Core**) that holds your locations, menus, events, rooms, bookings and messages. The [live demo](https://cobbleandcandle.matthummel.com/) uses fiction: sample houses, `555` numbers and `@example` emails.

## Get answers fast

The same guides are public at [wp-cobbleandcandle-docs](https://github.com/matthummel-pa/wp-cobbleandcandle-docs), which is where buyers should look. This repository is private.

| You want to… | Go here |
| --- | --- |
| Install and set up | [Getting started](docs/guide/getting-started.md) |
| Opening hours, holiday hours, “open now” | [Locations & hours](docs/guide/locations-and-hours.md) |
| Menus, diet filters, CSV import | [Menus](docs/guide/menus.md) |
| Table bookings, OpenTable / Resy | [Reservations](docs/guide/reservations.md) |
| Rooms, availability, Airbnb / Booking.com sync | [Rooms & stays](docs/guide/rooms-and-stays.md) |
| Events, tickets, private dining | [Events & private dining](docs/guide/events.md) |
| Logo, styles, colours, fonts | [Branding & styles](docs/guide/branding-and-styles.md) |
| Google, Yoast, Rank Math | [SEO](docs/guide/seo.md) |
| Something isn’t working | [Troubleshooting](docs/guide/troubleshooting.md) |
| Common questions | [FAQ](docs/guide/faq.md) |
| Hooks, filters, error tracking | [Developers](docs/guide/developers.md) |

## Before you ask for help

1. Open **Tools → Cobble & Candle status**. Fix anything marked **Problem** or **Check**; most issues (emails not arriving, pages 404ing, wrong times) show up there.
2. Click **Send a test email to me**. If it fails, install an SMTP plugin such as [WP Mail SMTP](https://wordpress.org/plugins/wp-mail-smtp/). Guests’ requests are still saved under **Messages** in the meantime.
3. If you use a page cache (LiteSpeed, WP Rocket, your host’s cache), purge it.
4. Confirm both the theme **Cobble & Candle** and the plugin **Cobble & Candle Core** are active and up to date.
5. Check under **Settings → Permalinks** that “Post name” is chosen, and under **Settings → General** that a city timezone is set.

## Report a bug

The quickest way is **Settings → Theme Settings → Create a ticket** inside WordPress: it fills in your site details for you and emails the ticket with a reference number. Or email **hello@matthummel.com** and include:

- What you did, what you expected, what happened (screenshots help).
- The **system report** from Tools → Cobble & Candle status (copy and paste it). It contains versions and settings, never passwords, emails or guest details.
- The page URL, and the browser/device if it’s a display issue.

Please **don’t** send guest names, emails, phone numbers or passwords.

## Bought the theme?

Purchase questions, licences and refunds go through the store where you bought it. For theme bugs, email hello@matthummel.com.

## Security

Found a vulnerability? Please report it privately. See [SECURITY.md](SECURITY.md). Don’t open a public issue.

## What Cobble & Candle does not do

- Take card payments for rooms or tables (every stay and table is a request you confirm).
- Replace a full point-of-sale or online-ordering system (link your Toast, Square or ChowNow ordering page instead).
- Guarantee legal accessibility compliance. We test against WCAG 2.2 AA, but your content matters too.
- Require Elementor, ACF or any page builder.

Created by [Matt Hummel](https://matthummel.com/).
