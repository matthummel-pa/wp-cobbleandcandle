# AI search and assistants

More people now ask ChatGPT, Claude, Gemini, Perplexity, Copilot and Google's AI answers “is the tavern near me open tonight?” or “where can I get a vegan dinner?” instead of searching. Cobble & Candle makes your site easy for them to read, so the answer they give is yours and it is right.

Everything on this page is **on by default**, only answers requests, and sends nothing anywhere. It is read-only, except the two request tools, which do nothing until you allow them. Switch each part under **Settings → Theme Settings → Brand → AI search & assistants**. The optional features that do use an AI account are in [AI helpers, guest chat and assistant requests](ai.md).

## What you get

| Part | What it does | Where to see it |
| --- | --- | --- |
| **llms.txt** | A plain-text summary of your places, weekly hours, menus, rooms and upcoming events, rebuilt whenever you edit content. `llms-full.txt` adds every dish (price, diet tags, allergens, sold out), room details and event details. `llms-menu.txt`, `llms-rooms.txt` and `llms-events.txt` hold one subject each. | `yourdomain.com/llms.txt` |
| **AI crawlers in robots.txt** | Names the published AI crawlers and says whether they are welcome. | `yourdomain.com/robots.txt` |
| **Assistant tools** | Six read-only tools an AI assistant can call for live answers: venue info and “open now”, menu, events, rooms, whether a room is free, and a search across them. Two more send requests, if you allow it. | Needs WordPress 6.9 or newer (see below) |
| **Structured data** | Restaurant, Menu, Event and HotelRoom data that search engines already read (see [SEO](seo.md)). | Page source, or Google's Rich Results Test |
| **Menu feed** | The public JSON menu at `/wp-json/cobbleandcandle/v1/menus`. | Open it in a browser |

## llms.txt

[llms.txt](https://llmstxt.org) is a proposed standard: a short Markdown file at the top of your site that tells AI tools what the site is and where the important pages are. It is not a ranking factor and no AI company promises to read it, so treat it as a cheap, accurate summary rather than a guarantee. Yours is built from the same data as your pages, so it cannot drift out of date.

- The files are rebuilt whenever you change a location, dish, event, room, post, menu or related setting, and are at most an hour old otherwise.
- They carry only what is already public on your site, including holiday hours and each location’s published email address. No guest details, no bookings. Password-protected locations, dishes and events are left out, as are dishes served only at a protected or unpublished location.
- A one-subject file with nothing to list is not served.
- To write your own, upload a real file with the same name to the site's root folder. The web server serves that file and the generated one steps aside. Some hosts create an `llms.txt` of their own (a setting in the host’s tools); switch that off if you want this one.
- To add a section (a dress code, a press kit link), use the `cobble_llms_txt` filter. See [developers.md](developers.md).
- It is not served when **Settings → Reading → Discourage search engines** is ticked.

## AI crawlers

Some AI companies run more than one crawler. In plain terms:

- **Search and assistant crawlers** fetch a page at the moment someone asks a question (OAI-SearchBot, ChatGPT-User, Claude-SearchBot, Claude-User, PerplexityBot, Perplexity-User). Welcoming these is how you get quoted and linked.
- **Training crawlers** collect pages in bulk to train or ground models (GPTBot, ClaudeBot, Google-Extended, Applebot-Extended, CCBot, meta-externalagent, Bytespider). Whether to welcome these is a business choice.

The setting has three choices:

1. **Welcome search and assistants, and training** (the default): every named crawler is explicitly allowed.
2. **Welcome search and assistants, not training**: the first group is allowed, the second is turned away.
3. **Leave robots.txt alone**: nothing is added.

Good to know:

- robots.txt is a request, not a lock. Well-behaved crawlers follow it; others may not.
- A real `robots.txt` file on your server overrides WordPress's, so the rules are not added. The Status page tells you when that is the case.
- These names are the ones the companies publish today. They change; add or remove one with the `cobble_ai_bots` filter.
- Blocking a crawler does not remove what it already collected.

## Assistant tools

WordPress 6.9 added the **Abilities API**: a standard way for a site to list things it can do, with the inputs they take. Cobble & Candle registers eight. Six only read, and answer from public data:

| Tool | Answers |
| --- | --- |
| `cobbleandcandle/get-venue-info` | Address, phone, email, weekly and holiday hours, open now, how to reserve, ordering links, payments |
| `cobbleandcandle/get-menu` | Menus, dishes, prices, sizes, diet tags, allergens, calories, sold out today. Filter by `location`, `menu`, `diet` or `exclude_allergen` |
| `cobbleandcandle/get-events` | Upcoming events with date, place, price, availability |
| `cobbleandcandle/get-rooms` | Rooms with prices, minimum stay, sleeps, beds, amenities, policies |
| `cobbleandcandle/check-room-availability` | Whether a room is free for given dates, the nights and the total |
| `cobble-candle/search-offerings` | Dishes, rooms and events within limits: type, text, price, allergens to avoid (“nuts” means tree nuts and peanuts), diet, date, amenities, guests, location. A dish with no recorded allergens is left out when you filter by allergen |

Two send a request, and refuse until you tick **Let connected AI assistants send table and room requests**:

| Tool | Does |
| --- | --- |
| `cobble-candle/request-table` | Checks the day and time against your hours, then stores a table request for you to confirm |
| `cobble-candle/request-room` | Checks minimum stay and the calendar, then stores a pending booking request |

Nothing can confirm, cancel or change a booking. Requests are limited per visitor, per hour and per email address.

To let an AI assistant such as Claude or ChatGPT call these tools, the site needs a bridge that speaks the **Model Context Protocol (MCP)**. WordPress's official one is the [MCP Adapter](https://github.com/WordPress/mcp-adapter) plugin. Install it, then point your assistant at the MCP endpoint it gives you. Setup depends on the assistant and its current rules for connectors, so check its documentation; Cobble & Candle only provides the tools. On WordPress older than 6.9 the tools are simply absent and nothing else is affected.

Each tool is marked public for the MCP Adapter. The six read tools are also on the Abilities REST routes, like your pages; the two request tools are not. Set **Assistant tools** to Off to remove all eight.

## What this does not do

- Nothing on this page writes your content with AI, calls an AI service, or sends your data to one.
- It cannot promise ranking, citations or traffic. Which sources an AI cites is up to the AI.
- It does not make wrong information right. If your hours or menu are out of date, an assistant will repeat that. Keep **holiday hours** current.

## Check it works

1. Open **Settings → Theme Settings → Status**. The AI rows show whether llms.txt, the crawler rules and the assistant tools are active.
2. Visit `/llms.txt` and `/robots.txt` on your site.
3. Test your pages in Google's [Rich Results Test](https://search.google.com/test/rich-results).
4. Clear your page cache if you use one, so `/llms.txt` is not served from an old copy.

## For developers

| Hook | Use |
| --- | --- |
| `cobble_llms_txt` (filter) | Change or extend the llms files. Arguments: `$text`, `$full` (false for `llms.txt`, true for the others). |
| `cobble_ai_abilities` (filter) | Add to or change the assistant tools before they are registered. |
| `cobble_ai_bots` (filter) | Add or remove crawler names. Array with `search` and `training` lists. |
| `cobble_menu_feed_item` (filter) | Change a dish in the JSON feed, llms-full.txt and the menu tool. |

The data functions (`cobble_ai_venues()`, `cobble_ai_menu()`, `cobble_ai_events()`, `cobble_ai_rooms()`) are in `plugins/cobbleandcandle-core/includes/ai.php`.
