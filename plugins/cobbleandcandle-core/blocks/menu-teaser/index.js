/**
 * Menu Teaser: ARIA tabs with the first dishes of each menu (view.js) and a specials board from one menu.
 */
import { registerBlockType } from '@wordpress/blocks';
import metadata from './block.json';
import Edit from './edit';

registerBlockType( metadata.name, {
	edit: Edit,
	// Dynamic: the theme renders it (resources/views/blocks/menu-teaser.blade.php).
	save: () => null,
} );
