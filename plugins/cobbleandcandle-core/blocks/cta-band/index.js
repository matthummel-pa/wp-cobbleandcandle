/**
 * Call to Action Band: a full-width band with a heading and buttons typed on the canvas.
 *
 * The theme still draws the band (resources/views/blocks/cta-band.blade.php); the block saves its inner blocks so the
 * copy stays in the post. Since 1.8.0 it saves them inside a wrapper, which is what lets the band take an HTML anchor
 * (supports.anchor). Bands saved before that are upgraded by the deprecation in deprecated.js.
 */
import { registerBlockType } from '@wordpress/blocks';
import metadata from './block.json';
import Edit from './edit';
import save from './save';
import deprecated from './deprecated';

registerBlockType( metadata.name, {
	edit: Edit,
	save,
	deprecated,
} );
