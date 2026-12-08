/**
 * Site Header: utility bar (location switcher, open-now status, phone), split navigation around the crest,
 * Order and Reserve buttons, and the mobile drawer (view.js).
 */
import { registerBlockType } from '@wordpress/blocks';
import metadata from './block.json';
import Edit from './edit';

registerBlockType( metadata.name, {
	edit: Edit,
	// Dynamic: the theme renders it (resources/views/blocks/site-header.blade.php).
	save: () => null,
} );
