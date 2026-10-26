<?php
/**
 * Title: Stay & dine call to action
 * Slug: cobbleandcandle/section-stay-and-dine
 * Categories: cobbleandcandle
 * Description: A full-width band with one message and two buttons: book a stay, or just book supper.
 * Keywords: cta, book, stay, dine, rooms, reservations, inn
 * Viewport Width: 1440
 */
?>
<!-- wp:cobbleandcandle/cta-band {"align": "full", "lock": {"move": false, "remove": true}} -->
<!-- wp:paragraph {"className": "eyebrow", "align": "center"} -->
<p class="has-text-align-center eyebrow"><?php echo esc_html__('Stay & dine', 'cobbleandcandle'); ?></p>
<!-- /wp:paragraph -->

<!-- wp:heading {"level": 2, "className": "h2", "textAlign": "center"} -->
<h2 class="wp-block-heading has-text-align-center h2"><?php echo esc_html__('Supper downstairs, the best sleep of the year upstairs', 'cobbleandcandle'); ?></h2>
<!-- /wp:heading -->

<!-- wp:paragraph {"align": "center", "className": "lede"} -->
<p class="has-text-align-center lede"><?php echo esc_html__('Book a room, tick “Stay & dine” and pick a time, and we hold a table for your first night. Only here for the evening? Supper is yours too.', 'cobbleandcandle'); ?></p>
<!-- /wp:paragraph -->

<!-- wp:buttons {"layout": {"type": "flex", "justifyContent": "center"}} -->
<div class="wp-block-buttons"><!-- wp:button {"className": "is-style-fill"} -->
<div class="wp-block-button is-style-fill"><a class="wp-block-button__link wp-element-button" href="<?php echo esc_url(\App\page_link('/rooms/')); ?>"><?php echo esc_html__('Book a stay', 'cobbleandcandle'); ?></a></div>
<!-- /wp:button -->

<!-- wp:button {"className": "is-style-outline"} -->
<div class="wp-block-button is-style-outline"><a class="wp-block-button__link wp-element-button" href="<?php echo esc_url(\App\page_link('/reservations/')); ?>"><?php echo esc_html__('Book supper', 'cobbleandcandle'); ?></a></div>
<!-- /wp:button --></div>
<!-- /wp:buttons -->
<!-- /wp:cobbleandcandle/cta-band -->
