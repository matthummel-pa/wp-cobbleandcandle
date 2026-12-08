/**
 * Rooms: your rooms as cards with beds, guests, size and price.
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
			title: __( 'Rooms', 'cobbleandcandle-core' ),
			fields: [
				{
					key: 'count',
					type: 'range',
					label: __( 'How many', 'cobbleandcandle-core' ),
					help: __(
						'0 shows up to 50 rooms.',
						'cobbleandcandle-core'
					),
					min: 0,
					max: 12,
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
				{
					key: 'notes',
					type: 'textarea',
					label: __( 'Notes', 'cobbleandcandle-core' ),
					help: __(
						'One per line, under the cards.',
						'cobbleandcandle-core'
					),
				},
				{
					key: 'emptyText',
					type: 'textarea',
					label: __(
						'Text when there are no rooms',
						'cobbleandcandle-core'
					),
				},
			],
		},
	],
} );
