/**
 * Gallery Mosaic: five photos in a dense mosaic, linking to the gallery.
 * Editor: sidebar settings and a live preview from the theme's Blade view; the block saves nothing (dynamic).
 */
import { __ } from '@wordpress/i18n';
import metadata from './block.json';
import { registerServerBlock } from '../_shared/blocks';

registerServerBlock( metadata, {
	panels: [
		{
			title: __( 'Heading', 'cobbleandcandle-core' ),
			fields: [
				{
					key: 'eyebrow',
					label: __( 'Eyebrow', 'cobbleandcandle-core' ),
				},
				{
					key: 'title',
					label: __( 'Heading', 'cobbleandcandle-core' ),
				},
				{
					key: 'linkLabel',
					label: __( 'Link label', 'cobbleandcandle-core' ),
				},
				{
					key: 'linkUrl',
					type: 'url',
					label: __( 'Link', 'cobbleandcandle-core' ),
				},
			],
		},
		{
			title: __( 'Photos', 'cobbleandcandle-core' ),
			fields: [
				{
					key: 'imageIds',
					type: 'images',
					label: __( 'Photos', 'cobbleandcandle-core' ),
					help: __(
						'Pick five. Without photos the mosaic shows placeholder art.',
						'cobbleandcandle-core'
					),
				},
			],
		},
	],
} );
