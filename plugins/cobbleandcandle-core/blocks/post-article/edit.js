/**
 * Post Article editor: which parts of a journal post show, and the closing call to action, in the sidebar; a live
 * server preview of the post on the canvas.
 */
import { __ } from '@wordpress/i18n';
import { InspectorControls, useBlockProps } from '@wordpress/block-editor';
import { ServerPreview } from '../_shared/server-preview';
import { SettingsPanels } from '../_shared/settings';

const PANELS = [
	{
		title: __( 'Show', 'cobbleandcandle-core' ),
		fields: [
			{
				key: 'showProgress',
				type: 'toggle',
				label: __( 'Reading progress bar', 'cobbleandcandle-core' ),
			},
			{
				key: 'showToc',
				type: 'toggle',
				label: __( 'Contents list', 'cobbleandcandle-core' ),
			},
			{
				key: 'showShare',
				type: 'toggle',
				label: __( 'Share links', 'cobbleandcandle-core' ),
			},
			{
				key: 'showNewsletter',
				type: 'toggle',
				label: __( 'Newsletter form', 'cobbleandcandle-core' ),
			},
			{
				key: 'showAuthor',
				type: 'toggle',
				label: __( 'Author', 'cobbleandcandle-core' ),
			},
			{
				key: 'showNav',
				type: 'toggle',
				label: __( 'Next and previous posts', 'cobbleandcandle-core' ),
			},
			{
				key: 'showRelated',
				type: 'toggle',
				label: __( 'More to read', 'cobbleandcandle-core' ),
			},
			{
				key: 'showCta',
				type: 'toggle',
				label: __( 'Call to action', 'cobbleandcandle-core' ),
			},
		],
	},
	{
		title: __( 'Call to action', 'cobbleandcandle-core' ),
		initialOpen: false,
		fields: [
			{
				key: 'ctaEyebrow',
				label: __( 'Eyebrow', 'cobbleandcandle-core' ),
			},
			{ key: 'ctaTitle', label: __( 'Title', 'cobbleandcandle-core' ) },
			{
				key: 'ctaText',
				type: 'textarea',
				label: __( 'Text', 'cobbleandcandle-core' ),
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
