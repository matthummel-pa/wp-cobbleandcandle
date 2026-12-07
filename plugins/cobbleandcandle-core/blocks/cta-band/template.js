/**
 * Starting copy for a new band: real core blocks, styled with the theme's classes.
 */
import { __ } from '@wordpress/i18n';

export const ALLOWED_BLOCKS = [
	'core/heading',
	'core/paragraph',
	'core/buttons',
];

export const TEMPLATE = [
	[
		'core/heading',
		{
			level: 2,
			className: 'h2',
			content: __( 'Your table is waiting.', 'cobbleandcandle-core' ),
		},
	],
	[
		'core/buttons',
		{},
		[
			[
				'core/button',
				{
					text: __( 'Reserve a table', 'cobbleandcandle-core' ),
					url: '/reservations/',
					className: 'is-style-fill',
				},
			],
			[
				'core/button',
				{
					text: __( 'Private dining', 'cobbleandcandle-core' ),
					url: '/#private-dining',
					className: 'is-style-outline',
				},
			],
		],
	],
];
