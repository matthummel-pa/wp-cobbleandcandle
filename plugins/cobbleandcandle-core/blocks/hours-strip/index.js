/**
 * Hours Strip: tonight's open-now status, the address, phone and today's hours for the visitor's location.
 */
import { registerBlockType } from '@wordpress/blocks';
import metadata from './block.json';
import Edit from './edit';

registerBlockType( metadata.name, {
	edit: Edit,
	// Dynamic: the theme renders it (resources/views/blocks/hours-strip.blade.php) and the shared site store keeps it current.
	save: () => null,
} );
