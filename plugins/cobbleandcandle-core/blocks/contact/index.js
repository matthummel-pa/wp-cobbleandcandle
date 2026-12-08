/**
 * Contact Form: the form emails the chosen house; the intro and direct contacts are set here.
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
			title: __( 'Direct contacts', 'cobbleandcandle-core' ),
			fields: [
				{
					key: 'contacts',
					type: 'textarea',
					label: __( 'Contacts', 'cobbleandcandle-core' ),
					help: __(
						'One per line, as Label: value. Emails become links.',
						'cobbleandcandle-core'
					),
				},
			],
		},
	],
} );
