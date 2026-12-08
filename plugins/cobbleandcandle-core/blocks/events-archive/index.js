/**
 * Events Archive: the next event featured, every upcoming event with type filter chips (view.js), and a
 * weekly regulars panel with a specials board.
 */
import { registerBlockType } from '@wordpress/blocks';
import metadata from './block.json';
import Edit from './edit';

registerBlockType( metadata.name, {
	edit: Edit,
	// Dynamic: the theme renders it (resources/views/blocks/events-archive.blade.php).
	save: () => null,
} );
