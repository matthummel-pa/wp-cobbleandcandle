# AI helpers, guest chat and assistant requests

All of it is optional. Your site, your forms and your booking calendar work exactly the same with no AI at all.

For the free parts that need no AI account (`llms.txt`, crawler rules in `robots.txt`, and the tools AI assistants use to look things up), see [AI search and assistants](ai-search.md).

## What you get, and what each part needs

| Feature | Needs | On to start with? |
| --- | --- | --- |
| Menu import suggestions, holiday hours from a sentence, draft replies | WordPress 7.0 or newer and a connected AI provider | Yes, once a provider is connected |
| “Ask the house” chat for guests | The same | No, you turn it on |
| AI assistants sending table and room requests | WordPress 6.9 or newer, the MCP Adapter plugin, and **Assistant tools** on | No, you turn it on |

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

**Settings → Theme Settings → Brand → AI search & assistants → Enable AI House Concierge.** The option appears once a provider is connected. An **Ask the house** button then appears on your pages.

- It is told to answer only from your own locations, hours, menus, rooms and events, and it links guests to the booking and menu pages.
- It can still be wrong. It tells guests to confirm allergies, prices and availability with you.
- Every question costs a little at your provider. Set **Most questions answered per day** (150 to start). One visitor can ask 8 questions in 10 minutes and 30 in a day.
- Guests’ questions are sent to your AI provider. Say so in your privacy policy: **Settings → Privacy → Policy Guide** has suggested wording.

## Requests from AI assistants

Assistants can look things up with the tools described in [AI search and assistants](ai-search.md). To let one **send** a table or room request as well, tick **Let connected AI assistants send table and room requests** in the same section, and connect the assistant through the [WordPress MCP Adapter](https://github.com/WordPress/mcp-adapter) plugin; it has to sign in.

- A request is checked against your hours, minimum stay and calendar, then arrives like one from your forms, marked as sent by an AI assistant.
- Nothing is confirmed until you confirm it. Contact the guest directly to be sure.
- An unanswered room request releases its nights after 48 hours, as form requests do.

## If something is missing

| What you see | What to check |
| --- | --- |
| No AI buttons | **Tools → Cobble & Candle status**: the AI Client and AI connector rows say what is missing. |
| No chat or request switch under **AI search & assistants** | The chat needs a connected provider. The request switch needs WordPress 6.9 or newer. |
| “The AI service did not give a usable answer” | Your provider account: key, credit and spending limit. Then try again. |
