/**
 * Mobile Action Bar editor: its links in the sidebar and a live server preview. The bar only shows below 768px on
 * the site, so a note says so in case the canvas is wider.
 */
import { __ } from '@wordpress/i18n';
import { InspectorControls, useBlockProps } from '@wordpress/block-editor';
import { Notice } from '@wordpress/components';
import { ServerPreview } from '../_shared/server-preview';
import { SettingsPanels } from '../_shared/settings';

const PANELS = [
	{
		title: __( 'Links', 'cobbleandcandle-core' ),
		fields: [
			{
				key: 'reserveUrl',
				type: 'url',
				label: __( 'Reserve link', 'cobbleandcandle-core' ),
			},
			{
				key: 'showStay',
				type: 'toggle',
				label: __( 'Show Stay', 'cobbleandcandle-core' ),
				help: __(
					'Only when the site has rooms. On a room page it leads, straight to that room’s calendar.',
					'cobbleandcandle-core'
				),
			},
			{
				key: 'stayUrl',
				type: 'url',
				label: __( 'Stay link', 'cobbleandcandle-core' ),
			},
			{
				key: 'orderUrl',
				type: 'url',
				label: __( 'Order link', 'cobbleandcandle-core' ),
				help: __(
					'Leave empty to use the location’s order link.',
					'cobbleandcandle-core'
				),
			},
			{
				key: 'phone',
				label: __( 'Phone', 'cobbleandcandle-core' ),
				help: __(
					'Leave empty to call the visitor’s location.',
					'cobbleandcandle-core'
				),
			},
			{
				key: 'directionsUrl',
				type: 'url',
				label: __( 'Directions link', 'cobbleandcandle-core' ),
				help: __(
					'Leave empty to use the visitor’s location map.',
					'cobbleandcandle-core'
				),
			},
		],
	},
];

export default function Edit( { attributes, setAttributes, name } ) {
	const blockProps = useBlockProps();
	const canvas = <ServerPreview block={ name } attributes={ attributes } />;

	return (
		<>
			<InspectorControls>
				<div style={ { padding: '0 16px 16px' } }>
					<Notice status="info" isDismissible={ false }>
						{ __(
							'This bar only shows on screens narrower than 768px. Preview it with the mobile view in the editor’s toolbar.',
							'cobbleandcandle-core'
						) }
					</Notice>
				</div>
				<SettingsPanels
					panels={ PANELS }
					attributes={ attributes }
					setAttributes={ setAttributes }
				/>
			</InspectorControls>
			<div { ...blockProps }>{ canvas }</div>
		</>
	);
}
