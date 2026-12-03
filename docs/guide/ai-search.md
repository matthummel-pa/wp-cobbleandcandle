# AI search and assistants

More people now ask ChatGPT, Claude, Gemini, Perplexity, Copilot and Google's AI answers “is the tavern near me open tonight?” or “where can I get a vegan dinner?” instead of searching. Cobble & Candle makes your site easy for them to read, so the answer they give is yours and it is right.

Everything here is **on by default**, **read-only**, and sends nothing anywhere: it only answers requests. Switch each part under **Settings → Theme Settings → Brand → AI search & assistants**.

## What you get

| Part | What it does | Where to see it |
| --- | --- | --- |
| **llms.txt** | A plain-text summary of your places, weekly hours, menus, rooms and upcoming events, rebuilt whenever you edit content. `llms-full.txt` adds every dish (price, diet tags, allergens, sold out), room details and event details. | `yourdomain.com/llms.txt` |
| **AI crawlers in robots.txt** | Names the published AI crawlers and says whether they are welcome. | `yourdomain.com/robots.txt` |
| **Assistant tools** | Five read-only tools an AI assistant can call for live answers: venue info and “open now”, menu (filter by place, diet or allergen), events, rooms, and whether a room is free for a stay. | Needs WordPress 6.9 or newer (see below) |
| **Structured data** | Restaurant, Menu, Event and HotelRoom data that search engines already read (see [SEO](seo.md)). | Page source, or Google's Rich Results Test |
| **Menu feed** | The public JSON menu at `/wp-json/cobbleandcandle/v1/menus`. | Open it in a browser |

## llms.txt

[llms.txt](https://llmstxt.org) is a proposed standard: a short Markdown file at the top of your site that tells AI tools what the site is and where the important pages are. It is not a ranking factor and no AI company promises to read it, so treat it as a cheap, accurate summary rather than a guarantee. Yours is built from the same data as your pages, so it cannot drift out of date.

- It is rebuilt whenever you save a location, dish, event, room, post or menu, and at most an hour old otherwise.
- It carries only what is already public on your site. No guest details, no bookings.
- To write your own, upload a real `llms.txt` to the site's root folder. The web server serves that file and the generated one steps aside.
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

WordPress 6.9 added the **Abilities API**: a standard way for a site to list things it can do, with the inputs they take. Cobble & Candle registers five, all read-only and all answering from public data:

| Tool | Answers |
| --- | --- |
| `cobbleandcandle/get-venue-info` | Address, phone, email, weekly hours, open now, how to reserve, ordering links, payments |
| `cobbleandcandle/get-menu` | Menus, dishes, prices, sizes, diet tags, allergens, calories, sold out today. Filter by `location`, `menu`, `diet` or `exclude_allergen` |
| `cobbleandcandle/get-events` | Upcoming events with date, place, price, availability |
| `cobbleandcandle/get-rooms` | Rooms with prices, minimum stay, sleeps, beds, amenities, policies |
| `cobbleandcandle/check-room-availability` | Whether a room is free for given dates, the nights and the total |

Nothing can book, cancel or change anything. `check-room-availability` only checks: a guest still sends a booking request on the room page and you confirm it.

To let an AI assistant such as Claude or ChatGPT call these tools, the site needs a bridge that speaks the **Model Context Protocol (MCP)**. WordPress's official one is the [MCP Adapter](https://github.com/WordPress/mcp-adapter) plugin. Install it, then point your assistant at the MCP endpoint it gives you. Setup depends on the assistant and its current rules for connectors, so check its documentation; Cobble & Candle only provides the tools. On WordPress older than 6.9 the tools are simply absent and nothing else is affected.

Each tool is marked public and read-only. The Abilities routes are public like your pages; if you do not want that, set **Assistant tools** to Off.

## What this does not do

- It does not write your content with AI, call an AI service, or send your data to one.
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
| `cobble_llms_txt` (filter) | Change or extend llms.txt / llms-full.txt. Arguments: `$text`, `$full`. |
| `cobble_ai_bots` (filter) | Add or remove crawler names. Array with `search` and `training` lists. |
| `cobble_menu_feed_item` (filter) | Change a dish in the JSON feed, llms-full.txt and the menu tool. |

The data functions (`cobble_ai_venues()`, `cobble_ai_menu()`, `cobble_ai_events()`, `cobble_ai_rooms()`) are in `plugins/cobbleandcandle-core/includes/ai.php`.
