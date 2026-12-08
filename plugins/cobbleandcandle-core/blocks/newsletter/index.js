/**
 * Newsletter: the sign-up form. Our own forms send in place (the shared "cobbleandcandle/newsletter" store).
 */
import { registerBlockType } from '@wordpress/blocks';
import metadata from './block.json';
import Edit from './edit';

registerBlockType( metadata.name, {
	edit: Edit,
	// Dynamic: the theme renders it (resources/views/blocks/newsletter.blade.php).
	save: () => null,
} );
