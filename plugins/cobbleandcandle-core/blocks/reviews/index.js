/**
 * Reviews & Press: press names and review quotes as cards with stars. Each quote is a core Quote block.
 * Editor: sidebar settings and inner blocks on the canvas. The block saves only its inner blocks, as before 1.11.0,
 * and the theme's Blade view draws the rest, so saved pages stay valid.
 */
import { __ } from '@wordpress/i18n';
import metadata from './block.json';
import { registerContentBlock } from '../_shared/blocks';

registerContentBlock( metadata, {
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
					key: 'press',
					label: __( 'Press names', 'cobbleandcandle-core' ),
					help: __(
						'Comma separated, shown as a row above the quotes.',
						'cobbleandcandle-core'
					),
				},
			],
		},
	],
	template: [
		[
			'core/quote',
			{
				citation: __(
					'<strong>The Old Town Courier</strong> ★★★★★ · Restaurant of the Year 2025',
					'cobbleandcandle-core'
				),
			},
			[
				[
					'core/paragraph',
					{
						content: __(
							'The kind of room that makes you lower your voice and order another bottle. Every plate glowed.',
							'cobbleandcandle-core'
						),
					},
				],
			],
		],
		[
			'core/quote',
			{
				citation: __(
					'<strong>Harbour &amp; Hearth Magazine</strong> Critic’s choice',
					'cobbleandcandle-core'
				),
			},
			[
				[
					'core/paragraph',
					{
						content: __(
							'Ellery’s duck is reason enough to cross the harbour. The candlelight is just the bonus.',
							'cobbleandcandle-core'
						),
					},
				],
			],
		],
		[
			'core/quote',
			{
				citation: __(
					'<strong>Eleanor W., guest</strong> ★★★★★ · Google review',
					'cobbleandcandle-core'
				),
			},
			[
				[
					'core/paragraph',
					{
						content: __(
							'We celebrated our 30th anniversary in the cellar. Faultless, unhurried, unforgettable.',
							'cobbleandcandle-core'
						),
					},
				],
			],
		],
	],
	allowedBlocks: [ 'core/quote' ],
} );
