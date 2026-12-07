/**
 * Reservations: location cards, then each house's booking panel (the table request form, a booking provider behind a
 * facade, or call to book) and a sidebar with hours, notes and directions.
 */
import { registerBlockType } from '@wordpress/blocks';
import metadata from './block.json';
import Edit from './edit';

registerBlockType( metadata.name, {
	edit: Edit,
	// Dynamic: the theme renders it (resources/views/blocks/reservations.blade.php); view.js runs the request form.
	save: () => null,
} );
