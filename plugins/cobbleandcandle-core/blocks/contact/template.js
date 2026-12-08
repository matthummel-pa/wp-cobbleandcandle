/**
 * Starting direct contacts for a new Contact Form block, and for an old one that never changed the default lines.
 */
import { __ } from '@wordpress/i18n';

export const TEMPLATE = [
	[
		'cobbleandcandle/contact-method',
		{
			label: __( 'Press', 'cobbleandcandle-core' ),
			value: 'press@example.com',
		},
	],
	[
		'cobbleandcandle/contact-method',
		{
			label: __( 'Careers', 'cobbleandcandle-core' ),
			value: 'jobs@example.com',
		},
	],
	[
		'cobbleandcandle/contact-method',
		{
			label: __( 'Gift cards & lost property', 'cobbleandcandle-core' ),
			value: __(
				'Ask any house, or use the form.',
				'cobbleandcandle-core'
			),
		},
	],
];
