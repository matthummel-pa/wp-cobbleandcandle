/**
 * Hero: a full-width photo with the headline, intro and buttons typed on the canvas.
 * Editor: sidebar settings and inner blocks on the canvas. The block saves only its inner blocks, as before 1.11.0,
 * and the theme's Blade view draws the rest, so saved pages stay valid.
 */
import { __ } from '@wordpress/i18n';
import metadata from './block.json';
import { registerContentBlock, paragraph, buttons } from '../_shared/blocks';

registerContentBlock( metadata, {
	panels: [
		{
			title: __( 'Photo', 'cobbleandcandle-core' ),
			fields: [
				{
					key: 'imageId',
					type: 'image',
					label: __( 'Photo', 'cobbleandcandle-core' ),
					help: __(
						'Without one, placeholder art shows.',
						'cobbleandcandle-core'
					),
				},
				{
					key: 'caption',
					label: __( 'Caption', 'cobbleandcandle-core' ),
				},
			],
		},
	],
	template: [
		paragraph(
			'eyebrow eyebrow--hero',
			__( 'Supper by candlelight · Since 1888', 'cobbleandcandle-core' )
		),
		[
			'core/heading',
			{
				level: 1,
				className: 'h1 hero-h',
				content: __(
					'Supper by <em>candlelight</em> on the old cobbles.',
					'cobbleandcandle-core'
				),
			},
		],
		paragraph(
			'lede',
			__(
				'A seasonal tasting menu served in three restored merchant houses, each lit as it was a century ago. Two seatings nightly.',
				'cobbleandcandle-core'
			)
		),
		buttons( [
			[
				__( 'Reserve a table', 'cobbleandcandle-core' ),
				'/reservations/',
				'is-style-fill',
			],
			[
				__( 'View the menu', 'cobbleandcandle-core' ),
				'/menu/',
				'is-style-outline',
			],
		] ),
	],
} );
