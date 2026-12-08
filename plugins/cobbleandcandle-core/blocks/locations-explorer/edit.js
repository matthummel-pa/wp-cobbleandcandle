/**
 * Locations Explorer editor: the Reserve button in the sidebar, a live server preview, and an empty state when the
 * site has no locations yet (the block renders nothing without one).
 */
import { __ } from '@wordpress/i18n';
import { InspectorControls, useBlockProps } from '@wordpress/block-editor';
import { Button, Placeholder, Spinner } from '@wordpress/components';
import { ServerPreview, useLocations } from '../_shared/server-preview';
import { SettingsPanels } from '../_shared/settings';

const PANELS = [
	{
		title: __( 'Reserve button', 'cobbleandcandle-core' ),
		fields: [
			{
				key: 'reserveLabel',
				label: __( 'Label', 'cobbleandcandle-core' ),
			},
			{
				key: 'reserveUrl',
				type: 'url',
				label: __( 'Link', 'cobbleandcandle-core' ),
				help: __(
					'Each house’s button adds that house to the link, so the booking page opens on it.',
					'cobbleandcandle-core'
				),
			},
		],
	},
];

export default function Edit( { attributes, setAttributes, name } ) {
	const blockProps = useBlockProps();
	const { locations, hasLocationsResult, isResolving } = useLocations();
	const label = __( 'Locations Explorer', 'cobbleandcandle-core' );

	let canvas = <ServerPreview block={ name } attributes={ attributes } />;
	if ( isResolving && ! locations.length ) {
		canvas = (
			<Placeholder icon="location" label={ label }>
				<Spinner />
			</Placeholder>
		);
	} else if ( hasLocationsResult && ! locations.length ) {
		canvas = (
			<Placeholder
				icon="location"
				label={ label }
				instructions={ __(
					'Each house gets a button and a panel with its map, hours and directions. Add a location first; until then this block shows nothing on the site.',
					'cobbleandcandle-core'
				) }
			>
				<Button
					variant="primary"
					href="post-new.php?post_type=cobble_location"
					target="_blank"
				>
					{ __( 'Add a location', 'cobbleandcandle-core' ) }
				</Button>
			</Placeholder>
		);
	}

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
