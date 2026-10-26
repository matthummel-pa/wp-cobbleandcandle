<?php
/**
 * Title: Rooms page
 * Slug: cobbleandcandle/page-rooms
 * Categories: cobbleandcandle
 * Block Types: core/post-content
 * Post Types: page
 * Description: A B&B rooms page: every room with live availability, what a stay includes, good-to-know policies, and a call to book direct.
 * Keywords: rooms, stay, bed and breakfast, inn, availability
 * Viewport Width: 1440
 */

use function App\block_attr;

?>
<!-- wp:cobbleandcandle/rooms-list {"align": "full", "count": 0, "lock": {"move": true, "remove": true}, "eyebrow": "<?php echo block_attr(__('Stay with us', 'cobbleandcandle')); ?>", "title": "<?php echo block_attr(__('The rooms', 'cobbleandcandle')); ?>", "intro": "<?php echo block_attr(__('Every room has its own bath, its own view and a table held downstairs on your first night. Breakfast is included.', 'cobbleandcandle')); ?>", "notes": "<?php echo block_attr(__("Check-in from 3pm, check-out by 11am.\nBook direct for our best rate: no booking fees.\nTwo-night minimum on Friday and Saturday.", 'cobbleandcandle')); ?>"} /-->

<!-- wp:cobbleandcandle/values {"align": "full", "eyebrow": "<?php echo block_attr(__('Every stay includes', 'cobbleandcandle')); ?>", "title": "<?php echo block_attr(__('What comes with the key', 'cobbleandcandle')); ?>", "items": "<?php echo block_attr(__("flame | Breakfast downstairs | Cooked to order from seven-thirty, from the same kitchen as supper.\nstar | A table on night one | Supper by candlelight, held for every room on the first evening.\nclock | No clocks, no checkout rush | Late breakfast on Sundays and a bag store for the day after.", 'cobbleandcandle')); ?>"} /-->

<!-- wp:pattern {"slug": "cobbleandcandle/section-good-to-know"} /-->

<!-- wp:pattern {"slug": "cobbleandcandle/section-stay-and-dine"} /-->
