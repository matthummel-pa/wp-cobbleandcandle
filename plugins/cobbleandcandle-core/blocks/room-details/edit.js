/**
 * Room Details editor: house notes and the number of related rooms, with a live server preview. The block shows the
 * room being viewed, so in the Site Editor (no room) the preview explains that instead.
 */
import { __ } from '@wordpress/i18n';
import { InspectorControls, useBlockProps } from '@wordpress/block-editor';
import {
	PanelBody,
	RangeControl,
	TextareaControl,
} from '@wordpress/components';
import { ServerPreview } from '../_shared/server-preview';

export default function Edit( { attributes, setAttributes, name } ) {
	const { notes, related } = attributes;
	const blockProps = useBlockProps();

	return (
		<>
			<InspectorControls>
				<PanelBody title={ __( 'Settings', 'cobbleandcandle-core' ) }>
					<TextareaControl
						__nextHasNoMarginBottom
						label={ __( 'Good to know', 'cobbleandcandle-core' ) }
						help={ __(
							'One note per line. Used only for rooms that have no check-in, breakfast or cancellation details of their own.',
							'cobbleandcandle-core'
						) }
						rows={ 4 }
						value={ notes }
						onChange={ ( value ) =>
							setAttributes( { notes: value } )
						}
					/>
					<RangeControl
						__next40pxDefaultSize
						__nextHasNoMarginBottom
						label={ __(
							'Other rooms to show',
							'cobbleandcandle-core'
						) }
						help={ __(
							'0 hides the section.',
							'cobbleandcandle-core'
						) }
						min={ 0 }
						max={ 6 }
						value={ related }
						onChange={ ( value ) =>
							setAttributes( { related: value ?? 3 } )
						}
					/>
				</PanelBody>
			</InspectorControls>
			<div { ...blockProps }>
				<ServerPreview block={ name } attributes={ attributes } />
			</div>
		</>
	);
}
