/**
 * Full Menu: every menu as tabs, with section links, search, dietary and allergen filters, a list or photo layout,
 * print, chef's picks, the allergen key and an order card. Variations (block.json) preset common setups.
 */
import { registerBlockType } from '@wordpress/blocks';
import metadata from './block.json';
import Edit from './edit';

registerBlockType( metadata.name, {
	edit: Edit,
	// Dynamic: the theme renders it (resources/views/blocks/full-menu.blade.php); view.js runs the filters.
	save: () => null,
} );
