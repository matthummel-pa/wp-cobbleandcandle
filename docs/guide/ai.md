# AI features

All of it is optional. Your site, your forms and your booking calendar work exactly the same with no AI at all.

## What you get, and what each part needs

| Feature | Needs |
| --- | --- |
| Plain-text feeds of your hours, menu, rooms and events (`/llms.txt`) | Nothing. They are on as soon as the plugin is. |
| AI assistants reading your hours, menu, rooms and events | WordPress 6.9 or newer and the MCP Adapter plugin |
| AI assistants sending table and room requests | The same, plus a switch you turn on |
| Menu import suggestions, holiday hours from a sentence, draft replies | WordPress 7.0 or newer and a connected AI provider |
| “Ask the house” chat for guests | The same, plus a switch you turn on |

## Connect an AI provider

1. Open **Tools → Cobble & Candle status**. The **WordPress AI Client** row should say it is available.
2. Open **Settings → Connectors**. Install **Anthropic**, **Google** or **OpenAI** and enter the API key from your account with that company. They bill you for what the site uses, so set a spending limit in your account there.
3. Go back to the status page. The **AI connector** row should say OK. The new buttons now appear.

If you remove the key, the buttons and the guest chat disappear again. Nothing else changes.

## For you and your staff

AI never saves or sends anything by itself.

- **Menu import.** After uploading a spreadsheet, tick **Enrich missing descriptions, diet tags & allergens with AI** and press **Get AI suggestions**. It looks at the first 50 rows. Descriptions start ticked. **Diet tags and allergens start unticked**: have the kitchen check them before you tick them, because a wrong “gluten-free” can make someone ill. Then press **Import these dishes**.
- **Holiday hours.** Edit a location, open **Opening hours**, and type something like “Closed Thanksgiving and Dec 25; open 4pm–11pm New Year’s Eve”. Press **Fill in rows with AI**, check the rows, then press **Save**.
- **Draft replies.** Open a message or a booking and press **Draft Reply with AI**. Read it, change what you like, and send it from your own email. The website does not know how many tables you have free, so check before you confirm.

## The guest chat

**Settings → Theme Settings → Brand → AI → Enable AI House Concierge.** An **Ask the house** button appears on your pages.

- It answers from your own locations, hours, menus, rooms and events, and links guests to the booking and menu pages.
- It can still be wrong. It tells guests to confirm allergies, prices and availability with you.
- Every question costs a little at your provider. Set **Most questions answered per day** (150 to start). One visitor can ask 8 questions in 10 minutes and 30 in a day.
- Guests’ questions are sent to your AI provider. Say so in your privacy policy: **Settings → Privacy → Policy Guide** has suggested wording.

## AI assistants (MCP)

Assistants such as chat apps can connect to your site through the [WordPress MCP Adapter](https://github.com/WordPress/mcp-adapter) plugin. Follow its instructions to install it and connect an assistant; the assistant has to sign in.

- Reading is allowed: locations, hours, menus, rooms, events, and a search across them.
- To let an assistant **send** a request, tick **Let connected AI assistants send table and room requests** (same AI section).
- A request arrives like one from your forms, marked as sent by an AI assistant. Nothing is confirmed until you confirm it. Contact the guest directly to be sure.
- An unanswered room request releases its nights after 48 hours, as form requests do.

## The plain-text feeds

`/llms.txt` lists the others: `/llms-full.txt`, `/llms-menu.txt`, `/llms-rooms.txt` and `/llms-events.txt`. They update when you change your content.

- Only public information is in them. Guest details, booking records, your locations’ email addresses, drafts and password-protected items are left out.
- If **Settings → Reading → Discourage search engines** is ticked, they are not served.
- To write one yourself, upload a file with the same name to your site’s root folder.

## If something is missing

| What you see | What to check |
| --- | --- |
| No AI buttons | **Tools → Cobble & Candle status**: the AI Client and AI connector rows say what is missing. |
| “The AI service did not give a usable answer” | Your provider account: key, credit and spending limit. Then try again. |
| A feed does not open | On the status page press **Rebuild and re-test llms.txt** and read the row. A cache or security plugin may be in the way. |
