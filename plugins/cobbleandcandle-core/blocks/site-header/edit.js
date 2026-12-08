/**
 * Site Header editor: the Reserve and Order buttons and the utility bar in the sidebar, a live server preview on the
 * canvas. The menus themselves come from Appearance → Menus (Primary and Secondary).
 */
import { __ } from '@wordpress/i18n';
import { InspectorControls, useBlockProps } from '@wordpress/block-editor';
import { Notice } from '@wordpress/components';
import { ServerPreview } from '../_shared/server-preview';
import { SettingsPanels } from '../_shared/settings';

const PANELS = [
	{
		title: __( 'Buttons', 'cobbleandcandle-core' ),
		fields: [
			{
				key: 'reserveLabel',
				label: __( 'Reserve button', 'cobbleandcandle-core' ),
			},
			{
				key: 'reserveUrl',
				type: 'url',
				label: __( 'Reserve link', 'cobbleandcandle-core' ),
				help: __(
					'Leave empty to hide the button.',
					'cobbleandcandle-core'
				),
			},
			{
				key: 'orderLabel',
				label: __( 'Order button', 'cobbleandcandle-core' ),
			},
			{
				key: 'orderUrl',
				type: 'url',
				label: __( 'Order link', 'cobbleandcandle-core' ),
				help: __(
					'Leave empty to use the current location’s order link, if it has one.',
					'cobbleandcandle-core'
				),
			},
		],
	},
	{
		title: __( 'Utility bar', 'cobbleandcandle-core' ),
		fields: [
			{
				key: 'showUtilityBar',
				type: 'toggle',
				label: __( 'Show the utility bar', 'cobbleandcandle-core' ),
				help: __(
					'The thin bar above the header with the location switcher, tonight’s status and the phone number.',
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
							'The links come from Appearance → Menus: Primary on the left, Secondary on the right. The phone and open-now status follow each location.',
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
