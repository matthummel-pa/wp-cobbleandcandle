/**
 * Event Details: reads the event being viewed, so it belongs on the single event template.
 * Editor: sidebar settings and a live preview from the theme's Blade view; the block saves nothing (dynamic).
 */
import { __ } from '@wordpress/i18n';
import metadata from './block.json';
import { registerServerBlock } from '../_shared/blocks';

registerServerBlock( metadata, {
	panels: [
		{
			title: __( 'Event page', 'cobbleandcandle-core' ),
			fields: [
				{
					key: 'notes',
					type: 'textarea',
					label: __( 'Good to know', 'cobbleandcandle-core' ),
					help: __(
						'One note per line, under the ticket card.',
						'cobbleandcandle-core'
					),
				},
				{
					key: 'related',
					type: 'range',
					label: __( 'More events to show', 'cobbleandcandle-core' ),
					min: 0,
					max: 6,
				},
			],
		},
	],
	notice: __(
		'This block shows the event being viewed. Use it on the single event template. In the editor, it shows a placeholder when no event is being viewed, including in the Site Editor.',
		'cobbleandcandle-core'
	),
} );
