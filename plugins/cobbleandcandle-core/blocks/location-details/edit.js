/**
 * Location Details editor: choose which location to show (or follow the page), set the reserve button, and see a live
 * server preview. On a location's own page, "Automatic" shows that location.
 */
import { __ } from '@wordpress/i18n';
import { decodeEntities } from '@wordpress/html-entities';
import { InspectorControls, useBlockProps } from '@wordpress/block-editor';
import {
	PanelBody,
	Placeholder,
	SelectControl,
	Spinner,
	TextControl,
} from '@wordpress/components';
import { useLocations, ServerPreview } from '../_shared/server-preview';

export default function Edit( { attributes, setAttributes, name, context } ) {
	const { locationId, reserveUrl, reserveLabel } = attributes;
	const blockProps = useBlockProps();
	const { locations, isResolving } = useLocations();
	const onLocationPage = context.postType === 'cobble_location';
	const bindings = attributes.metadata?.bindings || {};
	const boundNote = __(
		'Connected to the location’s details. Change it on the location, or remove the connection under Attributes.',
		'cobbleandcandle-core'
	);

	const options = [
		{
			value: '0',
			label: onLocationPage
				? __( 'Automatic: this location', 'cobbleandcandle-core' )
				: __(
						'Automatic: the guest’s chosen location',
						'cobbleandcandle-core'
					),
		},
		...locations.map( ( l ) => ( {
			value: String( l.id ),
			label: decodeEntities( l.title?.rendered || l.slug ),
		} ) ),
	];

	const canvas =
		isResolving && ! locations.length ? (
			<Placeholder
				icon="location"
				label={ __( 'Location Details', 'cobbleandcandle-core' ) }
			>
				<Spinner />
			</Placeholder>
		) : (
			<ServerPreview block={ name } attributes={ attributes } />
		);

	return (
		<>
			<InspectorControls>
				<PanelBody title={ __( 'Location', 'cobbleandcandle-core' ) }>
					<SelectControl
						__next40pxDefaultSize
						__nextHasNoMarginBottom
						label={ __( 'Show', 'cobbleandcandle-core' ) }
						value={ String( locationId ) }
						options={ options }
						onChange={ ( value ) =>
							setAttributes( { locationId: Number( value ) } )
						}
					/>
				</PanelBody>
				<PanelBody
					title={ __( 'Reserve button', 'cobbleandcandle-core' ) }
				>
					<TextControl
						__next40pxDefaultSize
						__nextHasNoMarginBottom
						label={ __( 'Label', 'cobbleandcandle-core' ) }
						disabled={ !! bindings.reserveLabel }
						help={ bindings.reserveLabel ? boundNote : undefined }
						value={ reserveLabel }
						onChange={ ( value ) =>
							setAttributes( { reserveLabel: value } )
						}
					/>
					<TextControl
						__next40pxDefaultSize
						__nextHasNoMarginBottom
						type="url"
						label={ __( 'Link', 'cobbleandcandle-core' ) }
						disabled={ !! bindings.reserveUrl }
						help={
							bindings.reserveUrl
								? boundNote
								: __(
										'Leave empty to hide the button.',
										'cobbleandcandle-core'
									)
						}
						value={ reserveUrl }
						onChange={ ( value ) =>
							setAttributes( { reserveUrl: value } )
						}
					/>
				</PanelBody>
			</InspectorControls>
			<div { ...blockProps }>{ canvas }</div>
		</>
	);
}
