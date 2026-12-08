/**
 * Site Footer: brand, about line, social links, footer and legal menus.
 * Editor: sidebar settings and a live preview from the theme's Blade view; the block saves nothing (dynamic).
 */
import { __ } from '@wordpress/i18n';
import metadata from './block.json';
import { registerServerBlock } from '../_shared/blocks';

registerServerBlock( metadata, {
	panels: [
		{
			title: __( 'Footer', 'cobbleandcandle-core' ),
			fields: [
				{
					key: 'about',
					type: 'textarea',
					label: __( 'About line', 'cobbleandcandle-core' ),
					help: __(
						'Leave empty to use the site tagline.',
						'cobbleandcandle-core'
					),
				},
				{
					key: 'email',
					label: __( 'Email address', 'cobbleandcandle-core' ),
				},
				{
					key: 'instagram',
					type: 'url',
					label: __( 'Instagram link', 'cobbleandcandle-core' ),
				},
				{
					key: 'facebook',
					type: 'url',
					label: __( 'Facebook link', 'cobbleandcandle-core' ),
				},
			],
		},
	],
} );
