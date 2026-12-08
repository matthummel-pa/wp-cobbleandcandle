/**
 * Story: a portrait beside the story typed on the canvas, with optional live stats.
 * Editor: sidebar settings and inner blocks on the canvas. The block saves only its inner blocks, as before 1.11.0,
 * and the theme's Blade view draws the rest, so saved pages stay valid.
 */
import { __ } from '@wordpress/i18n';
import metadata from './block.json';
import { registerContentBlock, paragraph, buttons } from '../_shared/blocks';
import { ART_OPTIONS } from '../_shared/art';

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
				{
					key: 'caption',
					label: __( 'Caption', 'cobbleandcandle-core' ),
				},
				{
					key: 'art',
					type: 'select',
					label: __( 'Placeholder art', 'cobbleandcandle-core' ),
					options: ART_OPTIONS,
					help: __(
						'Shown when there is no photo.',
						'cobbleandcandle-core'
					),
				},
				{
					key: 'reverse',
					type: 'toggle',
					label: __( 'Photo on the right', 'cobbleandcandle-core' ),
				},
			],
		},
		{
			title: __( 'Stats', 'cobbleandcandle-core' ),
			fields: [
				{
					key: 'showStats',
					type: 'toggle',
					label: __( 'Show stats', 'cobbleandcandle-core' ),
					help: __(
						'Year founded, number of houses and seatings, under the story.',
						'cobbleandcandle-core'
					),
				},
				{
					key: 'seatings',
					label: __( 'Seatings nightly', 'cobbleandcandle-core' ),
				},
			],
		},
	],
	template: [
		paragraph( 'eyebrow', __( 'Our story', 'cobbleandcandle-core' ) ),
		[
			'core/heading',
			{
				level: 2,
				className: 'h2',
				content: __(
					'A lamplighter’s house, still lit by hand',
					'cobbleandcandle-core'
				),
			},
		],
		[
			'core/paragraph',
			{
				content: __(
					'In 1888 the Wharf’s lamplighter turned his front parlour into a supper room for sailors coming off the evening tide. The brass lamps he polished every dusk still hang above table four.',
					'cobbleandcandle-core'
				),
			},
		],
		[
			'core/paragraph',
			{
				content: __(
					'Today Chef Margot Ellery cooks from the same coast and the same walled gardens, with a kitchen that runs on wood, patience and a very old copper stockpot.',
					'cobbleandcandle-core'
				),
			},
		],
		[
			'core/quote',
			{ className: 'pull' },
			[
				[
					'core/paragraph',
					{
						content: __(
							'We cook the way the house is lit: slowly, warmly, and with nothing to hide.',
							'cobbleandcandle-core'
						),
					},
				],
			],
		],
		buttons( [
			[
				__( 'Read our story', 'cobbleandcandle-core' ),
				'/story/',
				'is-style-outline',
			],
		] ),
	],
} );
