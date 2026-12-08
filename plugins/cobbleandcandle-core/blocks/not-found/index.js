/**
 * Page Not Found: the 404 message, ways back, a search box and every house.
 * Editor: sidebar settings and a live preview from the theme's Blade view; the block saves nothing (dynamic).
 */
import { __ } from '@wordpress/i18n';
import metadata from './block.json';
import { registerServerBlock } from '../_shared/blocks';

registerServerBlock( metadata, {
	panels: [
		{
			title: __( 'Message', 'cobbleandcandle-core' ),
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
					key: 'text',
					type: 'textarea',
					label: __( 'Text', 'cobbleandcandle-core' ),
				},
			],
		},
		{
			title: __( 'Links', 'cobbleandcandle-core' ),
			fields: [
				{
					key: 'menuUrl',
					type: 'url',
					label: __( 'Menu link', 'cobbleandcandle-core' ),
				},
				{
					key: 'reserveUrl',
					type: 'url',
					label: __( 'Reserve link', 'cobbleandcandle-core' ),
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
						'Without one, placeholder art shows.',
						'cobbleandcandle-core'
					),
				},
			],
		},
	],
} );
