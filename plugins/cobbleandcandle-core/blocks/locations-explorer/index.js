/**
 * Locations Explorer: a button per house that switches the panel and the site-wide location (the shared
 * "cobbleandcandle/site" store).
 */
import { registerBlockType } from '@wordpress/blocks';
import metadata from './block.json';
import Edit from './edit';

registerBlockType( metadata.name, {
	edit: Edit,
	// Dynamic: the theme renders it (resources/views/blocks/locations-explorer.blade.php).
	save: () => null,
} );
