<?php
/**
 * Title: Around the house (area guide)
 * Slug: cobbleandcandle/section-area-guide
 * Categories: cobbleandcandle
 * Description: What is on foot, by bike and by car from the front door, with a short note on getting here. Pairs with the Locations explorer for the map.
 * Keywords: area, guide, directions, nearby, walking, things to do, inn, bed and breakfast
 * Viewport Width: 1440
 */

use function App\block_attr;

?>
<!-- wp:cobbleandcandle/story {"align": "full", "art": "room", "reverse": true, "showStats": false, "caption": "<?php echo block_attr(__('The harbour walk starts at the door', 'cobbleandcandle')); ?>"} -->
<!-- wp:paragraph {"className": "eyebrow"} -->
<p class="eyebrow"><?php echo esc_html__('Around the house', 'cobbleandcandle'); ?></p>
<!-- /wp:paragraph -->

<!-- wp:heading {"level": 2, "className": "h2"} -->
<h2 class="wp-block-heading h2"><?php echo esc_html__('The whole Old Town, on foot', 'cobbleandcandle'); ?></h2>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p><?php echo esc_html__('Turn left for the harbour and the morning fish market, right for the cathedral close and the Saturday antiques. The coast path, the ferry and the station are all under twenty minutes without a car.', 'cobbleandcandle'); ?></p>
<!-- /wp:paragraph -->

<!-- wp:paragraph -->
<p><?php echo esc_html__('Coming by train? We will meet the evening service with a lantern if you ask. By car, the Harbour Street garage is two minutes away and validated after 6pm.', 'cobbleandcandle'); ?></p>
<!-- /wp:paragraph -->

<!-- wp:buttons -->
<div class="wp-block-buttons"><!-- wp:button {"className": "is-style-outline"} -->
<div class="wp-block-button is-style-outline"><a class="wp-block-button__link wp-element-button" href="<?php echo esc_url(\App\page_link('/locations/')); ?>"><?php echo esc_html__('Map and directions', 'cobbleandcandle'); ?></a></div>
<!-- /wp:button --></div>
<!-- /wp:buttons -->
<!-- /wp:cobbleandcandle/story -->

<!-- wp:cobbleandcandle/values {"align": "full", "eyebrow": "<?php echo block_attr(__('Out the door', 'cobbleandcandle')); ?>", "title": "<?php echo block_attr(__('Near, nearer, nearest', 'cobbleandcandle')); ?>", "items": ""} -->
<!-- wp:cobbleandcandle/value {"icon": "users", "title": "<?php echo block_attr(__('On foot', 'cobbleandcandle')); ?>", "text": "<?php echo block_attr(__('Harbour, market, cathedral and three good pubs, all inside ten minutes.', 'cobbleandcandle')); ?>"} /-->
<!-- wp:cobbleandcandle/value {"icon": "leaf", "title": "<?php echo block_attr(__('By bike', 'cobbleandcandle')); ?>", "text": "<?php echo block_attr(__('Loan bikes in the yard; the coast path runs flat for twelve miles.', 'cobbleandcandle')); ?>"} /-->
<!-- wp:cobbleandcandle/value {"icon": "glass", "title": "<?php echo block_attr(__('By car', 'cobbleandcandle')); ?>", "text": "<?php echo block_attr(__('Vineyards and the lighthouse within the hour, back for supper.', 'cobbleandcandle')); ?>"} /-->
<!-- /wp:cobbleandcandle/values -->
