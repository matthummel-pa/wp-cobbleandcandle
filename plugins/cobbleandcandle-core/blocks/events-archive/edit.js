/**
 * Events Archive editor: the featured event, list heading, empty message, weekly regulars and specials board in the
 * sidebar, and a live server preview with the real events on the canvas.
 */
import { __ } from '@wordpress/i18n';
import { InspectorControls, useBlockProps } from '@wordpress/block-editor';
import { ServerPreview } from '../_shared/server-preview';
import { SettingsPanels } from '../_shared/settings';

const PANELS = [
	{
		title: __( 'Events', 'cobbleandcandle-core' ),
		fields: [
			{
				key: 'showFeatured',
				type: 'toggle',
				label: __( 'Feature the next event', 'cobbleandcandle-core' ),
			},
			{
				key: 'listTitle',
				label: __( 'List title', 'cobbleandcandle-core' ),
			},
			{
				key: 'emptyText',
				type: 'textarea',
				label: __( 'When nothing is on', 'cobbleandcandle-core' ),
			},
		],
	},
	{
		title: __( 'Regulars', 'cobbleandcandle-core' ),
		initialOpen: false,
		fields: [
			{
				key: 'regularsEyebrow',
				label: __( 'Eyebrow', 'cobbleandcandle-core' ),
			},
			{
				key: 'regularsTitle',
				label: __( 'Title', 'cobbleandcandle-core' ),
			},
			{
				key: 'regularsIntro',
				label: __( 'Intro', 'cobbleandcandle-core' ),
			},
			{
				key: 'regulars',
				type: 'textarea',
				label: __( 'Regulars', 'cobbleandcandle-core' ),
				help: __( 'One per line.', 'cobbleandcandle-core' ),
			},
		],
	},
	{
		title: __( 'Specials board', 'cobbleandcandle-core' ),
		initialOpen: false,
		fields: [
			{
				key: 'boardMenu',
				label: __( 'Menu slug', 'cobbleandcandle-core' ),
				help: __(
					'The board lists three dishes from this menu (its slug, such as “cellar”).',
					'cobbleandcandle-core'
				),
			},
			{
				key: 'boardEyebrow',
				label: __( 'Eyebrow', 'cobbleandcandle-core' ),
			},
			{ key: 'boardTitle', label: __( 'Title', 'cobbleandcandle-core' ) },
			{
				key: 'boardFoot',
				label: __( 'Footnote', 'cobbleandcandle-core' ),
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
