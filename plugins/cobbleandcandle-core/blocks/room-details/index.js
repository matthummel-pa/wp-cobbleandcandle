/**
 * Room Details: the single room template's body. Photos (shared gallery lightbox), story, amenities, policies and the
 * stay picker (view.js). Placed by templates/single-cobble_room.html, so it is hidden from the inserter.
 */
import { registerBlockType } from '@wordpress/blocks';
import metadata from './block.json';
import Edit from './edit';

registerBlockType( metadata.name, {
	edit: Edit,
	// Dynamic: the theme renders it (resources/views/blocks/room-details.blade.php).
	save: () => null,
} );
