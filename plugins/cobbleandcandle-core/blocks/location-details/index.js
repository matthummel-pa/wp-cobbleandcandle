/**
 * Location Details: the map, address, hours and getting-there notes for one location.
 */
import { registerBlockType } from '@wordpress/blocks';
import metadata from './block.json';
import Edit from './edit';
import './bindings';

registerBlockType( metadata.name, {
	edit: Edit,
	// Dynamic: the theme renders it (resources/views/blocks/location-details.blade.php).
	save: () => null,
} );
