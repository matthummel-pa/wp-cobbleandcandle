/**
 * Mobile Action Bar: a fixed bottom bar on phones. Call and Directions follow the visitor's location (the shared
 * "cobbleandcandle/site" store) unless set here.
 */
import { registerBlockType } from '@wordpress/blocks';
import metadata from './block.json';
import Edit from './edit';

registerBlockType( metadata.name, {
	edit: Edit,
	// Dynamic: the theme renders it (resources/views/blocks/mobile-bar.blade.php).
	save: () => null,
} );
