/**
 * Reservations editor: the sidebar notes and phone-hours line, a live server preview, and an empty state when the site
 * has no locations yet (the block renders nothing without one).
 */
import { __ } from '@wordpress/i18n';
import { InspectorControls, useBlockProps } from '@wordpress/block-editor';
import {
	Button,
	PanelBody,
	Placeholder,
	Spinner,
	TextareaControl,
	TextControl,
} from '@wordpress/components';
import { useLocations, ServerPreview } from '../_shared/server-preview';

export default function Edit( { attributes, setAttributes, name } ) {
	const { notes, callHours } = attributes;
	const blockProps = useBlockProps();
	const { locations, hasLocationsResult, isResolving } = useLocations();
	const label = __( 'Reservations', 'cobbleandcandle-core' );

	let canvas = <ServerPreview block={ name } attributes={ attributes } />;
	if ( isResolving && ! locations.length ) {
		canvas = (
			<Placeholder icon="calendar-alt" label={ label }>
				<Spinner />
			</Placeholder>
		);
	} else if ( hasLocationsResult && ! locations.length ) {
		canvas = (
			<Placeholder
				icon="calendar-alt"
				label={ label }
				instructions={ __(
					'Guests choose a house here, then book the way that house takes bookings. Add a location first; until then this block shows nothing on the site.',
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
					<TextareaControl
						__nextHasNoMarginBottom
						label={ __( 'Good to know', 'cobbleandcandle-core' ) }
						help={ __(
							'One note per line, shown beside the form. Leave empty to hide the card.',
							'cobbleandcandle-core'
						) }
						rows={ 5 }
						value={ notes }
						onChange={ ( value ) =>
							setAttributes( { notes: value } )
						}
					/>
					<TextControl
						__next40pxDefaultSize
						__nextHasNoMarginBottom
						label={ __(
							'Phone hours note',
							'cobbleandcandle-core'
						) }
						help={ __(
							'Shown for houses that take bookings by phone. Leave empty to hide it.',
							'cobbleandcandle-core'
						) }
						value={ callHours }
						onChange={ ( value ) =>
							setAttributes( { callHours: value } )
						}
					/>
				</PanelBody>
				<PanelBody
					title={ __(
						'How each house books',
						'cobbleandcandle-core'
					) }
					initialOpen={ false }
				>
					<p>
						{ __(
							'Each location chooses how guests book (this site’s form, OpenTable, Resy, another booking system, or phone) on its own edit screen, under Reservations & ordering.',
							'cobbleandcandle-core'
						) }
					</p>
				</PanelBody>
			</InspectorControls>
			<div { ...blockProps }>{ canvas }</div>
		</>
	);
}
