/**
 * Page Hero: breadcrumbs, eyebrow, title and intro over a photo. Empty fields use the page’s own.
 * Editor: sidebar settings and a live preview from the theme's Blade view; the block saves nothing (dynamic).
 */
import { __ } from '@wordpress/i18n';
import metadata from './block.json';
import { registerServerBlock } from '../_shared/blocks';
import { ART_OPTIONS } from '../_shared/art';

registerServerBlock( metadata, {
	panels: [
		{
			title: __( 'Text', 'cobbleandcandle-core' ),
			fields: [
				{
					key: 'eyebrow',
					label: __( 'Eyebrow', 'cobbleandcandle-core' ),
				},
				{
					key: 'title',
					label: __( 'Title', 'cobbleandcandle-core' ),
					help: __(
						'Leave empty to use the page title.',
						'cobbleandcandle-core'
					),
				},
				{
					key: 'lede',
					type: 'textarea',
					label: __( 'Intro', 'cobbleandcandle-core' ),
					help: __(
						'Leave empty to use the page excerpt.',
						'cobbleandcandle-core'
					),
				},
				{
					key: 'showCrumbs',
					type: 'toggle',
					label: __( 'Show breadcrumbs', 'cobbleandcandle-core' ),
				},
			],
		},
		{
			title: __( 'Photo', 'cobbleandcandle-core' ),
			fields: [
				{
					key: 'imageId',
					type: 'image',
					label: __( 'Photo', 'cobbleandcandle-core' ),
					help: __(
						'Leave empty to use the featured image.',
						'cobbleandcandle-core'
					),
				},
				{
					key: 'art',
					type: 'select',
					label: __( 'Placeholder art', 'cobbleandcandle-core' ),
					help: __(
						'Shown when there is no photo.',
						'cobbleandcandle-core'
					),
					options: ART_OPTIONS,
				},
			],
		},
	],
} );
