/**
 * Post Article: a single journal post. The reading progress bar is view.js; share links and the newsletter form
 * use the shared "cobbleandcandle/share" and "cobbleandcandle/newsletter" stores.
 */
import { registerBlockType } from '@wordpress/blocks';
import metadata from './block.json';
import Edit from './edit';

registerBlockType( metadata.name, {
	edit: Edit,
	// Dynamic: the theme renders it (resources/views/blocks/post-article.blade.php).
	save: () => null,
} );
