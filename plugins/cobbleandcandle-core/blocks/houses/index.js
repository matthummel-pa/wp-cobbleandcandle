/**
 * Houses: a card for every location with its open-now status.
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
			],
		},
	],
} );
