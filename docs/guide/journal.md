# The Journal (blog)

The Journal is your news and stories page: new menus, people in the kitchen, recipes, event write-ups, press and diner reviews. It uses ordinary WordPress **Posts**, so scheduling, categories, tags, comments, revisions and an RSS feed all work.

## Writing a post

**Posts → Add New**. Give it a title, a short **Excerpt** (shown on cards and under the title), a **Featured image** and a category. Write the body in the editor: headings, lists, images and quotes all work. The page shows the reading time, your name, the date, share links, tags, an author box (add a short bio under **Users → Profile**), newer and older posts, and more from the same category.

Tick **Stick to the top of the blog** (in the post's Summary panel) to make it the featured post at the top of the Journal.

## Categories

The demo starts with: News, Menu and seasons, Behind the pass, Events, Recipes, In the press and Diner write-ups. Add or rename them under **Posts → Categories**. The Journal shows each one as a filter chip with its post count.

## Press and diner reviews

On any post, open **Press or diner review (optional)** in the sidebar and add who said it (a publication, or a diner's first name), a pull quote, a rating out of 5 and a link to the full review. Posts in **In the press** and **Diner write-ups** appear as quote cards with stars on the Journal and the Story page, and the quote shows at the top of the post. Always ask a guest before you use their words.

## What guests can do

Search the journal, filter by category, switch between newest and oldest, page through older posts, subscribe by RSS and share a post. Category, tag, author and search pages use the same design.

## Setting it up

Import demo content to add a Journal page and sample posts, or create a page called Journal and choose it under **Settings → Reading → Posts page**. Add it to your menu. The Story page can show press quotes, diner write-ups and your latest posts with the **Press and Diner Quotes** and **Latest from the Journal** blocks.

## For developers

`cobble_journal_categories` filters the starting categories. `cobble_journal_post( $post )` returns a post's card data. `cobble_schema_post( $id )` makes the BlogPosting structured data.
