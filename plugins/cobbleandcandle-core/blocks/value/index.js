/**
 * Value: one promise inside a Values block. Icon from the sidebar (or the toolbar), title and text typed on the
 * canvas. Dynamic: the theme draws it (resources/views/blocks/value.blade.php), so it saves nothing.
 */
import { __ } from '@wordpress/i18n';
import { registerBlockType } from '@wordpress/blocks';
import {
	InspectorControls,
	RichText,
	useBlockProps,
} from '@wordpress/block-editor';
import { PanelBody, SelectControl } from '@wordpress/components';
import metadata from './block.json';
import { ThemeIcon, iconOptions } from '../_shared/icons';

function Edit( { attributes: { icon, title, text }, setAttributes } ) {
	const blockProps = useBlockProps( { className: 'val' } );
	return (
		<>
			<InspectorControls>
				<PanelBody title={ __( 'Icon', 'cobbleandcandle-core' ) }>
					<SelectControl
						__nextHasNoMarginBottom
						__next40pxDefaultSize
						label={ __( 'Icon', 'cobbleandcandle-core' ) }
						value={ icon }
						options={ iconOptions() }
						onChange={ ( value ) =>
							setAttributes( { icon: value } )
						}
					/>
				</PanelBody>
			</InspectorControls>
			<div { ...blockProps }>
				<ThemeIcon name={ icon } className="i i--lg i--accent" />
				<RichText
					tagName="h3"
					allowedFormats={ [] }
					withoutInteractiveFormatting
					className="h4"
					value={ title }
					onChange={ ( value ) => setAttributes( { title: value } ) }
					placeholder={ __( 'Title', 'cobbleandcandle-core' ) }
					aria-label={ __( 'Title', 'cobbleandcandle-core' ) }
				/>
				<RichText
					tagName="p"
					allowedFormats={ [] }
					withoutInteractiveFormatting
					value={ text }
					onChange={ ( value ) => setAttributes( { text: value } ) }
					placeholder={ __(
						'A line about it',
						'cobbleandcandle-core'
					) }
					aria-label={ __( 'Text', 'cobbleandcandle-core' ) }
				/>
			</div>
		</>
	);
}

registerBlockType( metadata.name, {
	edit: Edit,
	save: () => null,
} );
