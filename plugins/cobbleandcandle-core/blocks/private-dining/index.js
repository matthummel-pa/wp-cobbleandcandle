/**
 * Private Dining: your copy and rooms typed on the canvas, beside an inquiry form that emails the chosen location.
 * Editor: sidebar settings and inner blocks on the canvas. The block saves only its inner blocks, as before 1.11.0,
 * and the theme's Blade view draws the rest, so saved pages stay valid.
 */
import { __ } from '@wordpress/i18n';
import metadata from './block.json';
import { registerContentBlock, paragraph } from '../_shared/blocks';

registerContentBlock( metadata, {
	panels: [
		{
			title: __( 'Photo', 'cobbleandcandle-core' ),
			fields: [
				{
					key: 'imageId',
					type: 'image',
					label: __( 'Photo', 'cobbleandcandle-core' ),
				},
			],
		},
	],
	template: [
		paragraph(
			'eyebrow',
			__( 'Private dining & events', 'cobbleandcandle-core' )
		),
		[
			'core/heading',
			{
				level: 2,
				className: 'h2',
				content: __(
					'Private dining in the Lamp Room',
					'cobbleandcandle-core'
				),
			},
		],
		[
			'core/paragraph',
			{
				content: __(
					'Up to 28 guests by candlelight, with a dedicated sommelier and a menu written for the occasion.',
					'cobbleandcandle-core'
				),
			},
		],
		[
			'core/list',
			{ className: 'rooms' },
			[
				[
					'core/list-item',
					{
						content: __(
							'<strong>The Lamp Room</strong> Seats 28',
							'cobbleandcandle-core'
						),
					},
				],
				[
					'core/list-item',
					{
						content: __(
							'<strong>The Cellar Table</strong> Seats 22',
							'cobbleandcandle-core'
						),
					},
				],
				[
					'core/list-item',
					{
						content: __(
							'<strong>The Snug</strong> Seats 10',
							'cobbleandcandle-core'
						),
					},
				],
			],
		],
	],
} );
