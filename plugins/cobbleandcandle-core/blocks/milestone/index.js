/**
 * Milestone: one year in a Timeline block, typed on the canvas. Dynamic: the theme draws it
 * (resources/views/blocks/milestone.blade.php), so it saves nothing.
 */
import { __ } from '@wordpress/i18n';
import { registerBlockType } from '@wordpress/blocks';
import { RichText, useBlockProps } from '@wordpress/block-editor';
import metadata from './block.json';

function Edit( { attributes: { year, title, text }, setAttributes } ) {
	const blockProps = useBlockProps( { className: 'tl-i' } );
	return (
		<li { ...blockProps }>
			<RichText
				tagName="span"
				allowedFormats={ [] }
				withoutInteractiveFormatting
				className="tl-y"
				value={ year }
				onChange={ ( value ) => setAttributes( { year: value } ) }
				placeholder={ __( 'Year', 'cobbleandcandle-core' ) }
				aria-label={ __( 'Year', 'cobbleandcandle-core' ) }
			/>
			<RichText
				tagName="h3"
				allowedFormats={ [] }
				withoutInteractiveFormatting
				className="h4"
				value={ title }
				onChange={ ( value ) => setAttributes( { title: value } ) }
				placeholder={ __( 'What happened', 'cobbleandcandle-core' ) }
				aria-label={ __( 'Title', 'cobbleandcandle-core' ) }
			/>
			<RichText
				tagName="p"
				allowedFormats={ [] }
				withoutInteractiveFormatting
				value={ text }
				onChange={ ( value ) => setAttributes( { text: value } ) }
				placeholder={ __( 'A line about it', 'cobbleandcandle-core' ) }
				aria-label={ __( 'Text', 'cobbleandcandle-core' ) }
			/>
		</li>
	);
}

registerBlockType( metadata.name, {
	edit: Edit,
	save: () => null,
} );
