/**
 * Contact Method: one direct contact inside a Contact Form block, typed on the canvas. An email address becomes a
 * mailto link on the site. Dynamic: the theme draws it (resources/views/blocks/contact-method.blade.php).
 */
import { __ } from '@wordpress/i18n';
import { registerBlockType } from '@wordpress/blocks';
import { RichText, useBlockProps } from '@wordpress/block-editor';
import metadata from './block.json';
import { ThemeIcon } from '../_shared/icons';

const EMAIL = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;

function Edit( { attributes: { label, value }, setAttributes } ) {
	const blockProps = useBlockProps();
	return (
		<li { ...blockProps }>
			<ThemeIcon name={ EMAIL.test( value.trim() ) ? 'mail' : 'info' } />
			<div>
				<RichText
					tagName="b"
					allowedFormats={ [] }
					withoutInteractiveFormatting
					className="b"
					value={ label }
					onChange={ ( next ) => setAttributes( { label: next } ) }
					placeholder={ __( 'Label', 'cobbleandcandle-core' ) }
					aria-label={ __( 'Label', 'cobbleandcandle-core' ) }
				/>
				<RichText
					tagName="p"
					allowedFormats={ [] }
					withoutInteractiveFormatting
					value={ value }
					onChange={ ( next ) => setAttributes( { value: next } ) }
					placeholder={ __(
						'Email address or a short note',
						'cobbleandcandle-core'
					) }
					aria-label={ __( 'Email or note', 'cobbleandcandle-core' ) }
				/>
			</div>
		</li>
	);
}

registerBlockType( metadata.name, {
	edit: Edit,
	save: () => null,
} );
