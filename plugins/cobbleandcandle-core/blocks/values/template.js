/**
 * Starting promises for a new Values block, and for an old one that never changed the default lines.
 */
import { __ } from '@wordpress/i18n';

export const TEMPLATE = [
	[
		'cobbleandcandle/value',
		{
			icon: 'flame',
			title: __( 'Lit by hand', 'cobbleandcandle-core' ),
			text: __(
				'Every candle and lamp is lit at dusk by the front-of-house team.',
				'cobbleandcandle-core'
			),
		},
	],
	[
		'cobbleandcandle/value',
		{
			icon: 'leaf',
			title: __( 'Coast & garden', 'cobbleandcandle-core' ),
			text: __(
				'Fish from boats we know by name; vegetables from two walled gardens.',
				'cobbleandcandle-core'
			),
		},
	],
	[
		'cobbleandcandle/value',
		{
			icon: 'clock',
			title: __( 'Nothing rushed', 'cobbleandcandle-core' ),
			text: __(
				'Two seatings a night, so your table is yours for the evening.',
				'cobbleandcandle-core'
			),
		},
	],
];
