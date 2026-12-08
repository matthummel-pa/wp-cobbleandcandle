/**
 * Values: three short promises with icons.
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
		{
			title: __( 'Promises', 'cobbleandcandle-core' ),
			fields: [
				{
					key: 'items',
					type: 'textarea',
					label: __( 'Promises', 'cobbleandcandle-core' ),
					help: __(
						'One per line: icon | Title | Text. Icons: flame, leaf, clock, star, glass, users.',
						'cobbleandcandle-core'
					),
				},
			],
		},
	],
} );
