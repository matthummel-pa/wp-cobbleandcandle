/**
 * Gallery Grid: category chips over a photo grid and a full-screen viewer, run by the shared "cobbleandcandle/gallery"
 * Interactivity API store (js/gallery.js).
 */
import { registerBlockType } from '@wordpress/blocks';
import metadata from './block.json';
import Edit from './edit';

registerBlockType( metadata.name, {
	edit: Edit,
	// Dynamic: the theme renders it (resources/views/blocks/gallery-grid.blade.php).
	save: () => null,
} );
