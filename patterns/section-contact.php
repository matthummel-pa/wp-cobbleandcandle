<?php
/**
 * Title: Contact form with direct contacts
 * Slug: cobbleandcandle/section-contact
 * Categories: cobbleandcandle
 * Description: A short intro and direct contacts (press, careers, gift cards) beside a form that emails the chosen house. Used on the Locations archive and the Contact page.
 * Keywords: contact, form, email, press, careers
 * Viewport Width: 1440
 */

use function App\block_attr;

?>
<!-- wp:cobbleandcandle/contact {"contacts": "", "align": "full"} -->
<!-- wp:cobbleandcandle/contact-method {"label": "<?php echo block_attr(__('Press', 'cobbleandcandle')); ?>", "value": "press@example.com"} /-->
<!-- wp:cobbleandcandle/contact-method {"label": "<?php echo block_attr(__('Careers', 'cobbleandcandle')); ?>", "value": "jobs@example.com"} /-->
<!-- wp:cobbleandcandle/contact-method {"label": "<?php echo block_attr(__('Gift cards & lost property', 'cobbleandcandle')); ?>", "value": "<?php echo block_attr(__('Ask any house, or use the form.', 'cobbleandcandle')); ?>"} /-->
<!-- /wp:cobbleandcandle/contact -->
