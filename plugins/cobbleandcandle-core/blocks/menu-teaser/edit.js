/**
 * Menu Teaser editor: heading, rows per menu, links and the specials board in the sidebar, and a live server
 * preview with the real menus on the canvas.
 */
import { __ } from '@wordpress/i18n';
import { InspectorControls, useBlockProps } from '@wordpress/block-editor';
import { ServerPreview } from '../_shared/server-preview';
import { SettingsPanels } from '../_shared/settings';

const PANELS = [
	{
		title: __( 'Heading', 'cobbleandcandle-core' ),
		fields: [
			{ key: 'eyebrow', label: __( 'Eyebrow', 'cobbleandcandle-core' ) },
			{ key: 'title', label: __( 'Title', 'cobbleandcandle-core' ) },
			{
				key: 'intro',
				type: 'textarea',
				label: __( 'Intro', 'cobbleandcandle-core' ),
			},
		],
	},
	{
		title: __( 'Menus', 'cobbleandcandle-core' ),
		fields: [
			{
				key: 'rows',
				type: 'range',
				min: 1,
				max: 12,
				label: __( 'Dishes per menu', 'cobbleandcandle-core' ),
			},
			{
				key: 'menuUrl',
				type: 'url',
				label: __( 'Full menu link', 'cobbleandcandle-core' ),
			},
			{
				key: 'pdfUrl',
				type: 'url',
				label: __( 'Printable PDF link', 'cobbleandcandle-core' ),
				help: __( 'Leave empty to hide it.', 'cobbleandcandle-core' ),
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
