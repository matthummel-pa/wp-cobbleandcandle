/**
 * Hours Strip editor: settings in the sidebar, a live server preview on the canvas, and a clear empty state when the
 * site has no locations yet (the block renders nothing without one).
 */
import { __ } from '@wordpress/i18n';
import { InspectorControls, useBlockProps } from '@wordpress/block-editor';
import {
	Button,
	PanelBody,
	Placeholder,
	Spinner,
	TextControl,
} from '@wordpress/components';
import { useLocations, ServerPreview } from '../_shared/server-preview';

export default function Edit( { attributes, setAttributes, name } ) {
	const { tonightNote, locationsUrl } = attributes;
	const blockProps = useBlockProps();
	const { locations, hasLocationsResult, isResolving } = useLocations();

	let canvas = <ServerPreview block={ name } attributes={ attributes } />;
	if ( isResolving && ! locations.length ) {
		canvas = (
			<Placeholder
				icon="clock"
				label={ __( 'Hours Strip', 'cobbleandcandle-core' ) }
			>
				<Spinner />
			</Placeholder>
		);
	} else if ( hasLocationsResult && ! locations.length ) {
		canvas = (
			<Placeholder
				icon="clock"
				label={ __( 'Hours Strip', 'cobbleandcandle-core' ) }
				instructions={ __(
					'This strip shows tonight’s status, address and phone for a location. Add a location first; until then it shows nothing on the site.',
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
				<PanelBody title={ __( 'Settings', 'cobbleandcandle-core' ) }>
					<TextControl
						__next40pxDefaultSize
						__nextHasNoMarginBottom
						label={ __( 'Tonight note', 'cobbleandcandle-core' ) }
						help={ __(
							'A short line under tonight’s status, such as your seating times. Leave empty to hide it.',
							'cobbleandcandle-core'
						) }
						value={ tonightNote }
						onChange={ ( value ) =>
							setAttributes( { tonightNote: value } )
						}
					/>
					<TextControl
						__next40pxDefaultSize
						__nextHasNoMarginBottom
						type="url"
						label={ __(
							'All locations link',
							'cobbleandcandle-core'
						) }
						help={ __(
							'Shown when you have more than one location. Leave empty to hide it.',
							'cobbleandcandle-core'
						) }
						value={ locationsUrl }
						onChange={ ( value ) =>
							setAttributes( { locationsUrl: value } )
						}
					/>
				</PanelBody>
			</InspectorControls>
			<div { ...blockProps }>{ canvas }</div>
		</>
	);
}
