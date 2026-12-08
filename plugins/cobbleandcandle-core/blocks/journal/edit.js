/**
 * Journal editor: heading and which parts show in the sidebar, and a live server preview with the newest posts.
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
		title: __( 'Show', 'cobbleandcandle-core' ),
		fields: [
			{
				key: 'showFeatured',
				type: 'toggle',
				label: __( 'Featured post', 'cobbleandcandle-core' ),
			},
			{
				key: 'showSearch',
				type: 'toggle',
				label: __( 'Search', 'cobbleandcandle-core' ),
			},
			{
				key: 'showCategories',
				type: 'toggle',
				label: __( 'Category filters', 'cobbleandcandle-core' ),
			},
			{
				key: 'showSort',
				type: 'toggle',
				label: __( 'Newest / oldest', 'cobbleandcandle-core' ),
			},
			{
				key: 'showPress',
				type: 'toggle',
				label: __( 'Press and diner quotes', 'cobbleandcandle-core' ),
			},
			{
				key: 'showSubscribe',
				type: 'toggle',
				label: __( 'Subscribe band', 'cobbleandcandle-core' ),
			},
			{
				key: 'perPage',
				type: 'range',
				min: 1,
				max: 24,
				label: __(
					'Posts outside the blog page',
					'cobbleandcandle-core'
				),
				help: __(
					'On the posts page and archives, Settings → Reading decides how many.',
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
