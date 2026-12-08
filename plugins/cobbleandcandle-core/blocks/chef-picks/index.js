/**
 * Signature Dishes: menu items marked “Show in Chef’s picks”, as photo cards.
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
					key: 'intro',
					type: 'textarea',
					label: __( 'Intro', 'cobbleandcandle-core' ),
				},
			],
		},
		{
			title: __( 'Dishes', 'cobbleandcandle-core' ),
			fields: [
				{
					key: 'count',
					type: 'range',
					label: __( 'How many', 'cobbleandcandle-core' ),
					help: __(
						'Mark dishes with “Show in Chef’s picks” in Menu Items.',
						'cobbleandcandle-core'
					),
					min: 1,
					max: 6,
				},
			],
		},
	],
} );
