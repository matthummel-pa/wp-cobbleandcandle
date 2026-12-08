/**
 * A section header (.sh) whose eyebrow, heading and intro are typed on the canvas. No formatting is allowed, so the
 * values stay text as they were when they were sidebar fields; the theme reads them with App\plain_text() (which
 * undoes the editor's entity encoding, "&amp;" for "&") and escapes them when it draws the header.
 */
import { __ } from '@wordpress/i18n';
import { RichText } from '@wordpress/block-editor';

/**
 * @param {Object}                  props               Props.
 * @param {Object}                  props.attributes    Block attributes (eyebrow, title, intro when `intro` is set).
 * @param {(attrs: Object) => void} props.setAttributes Setter.
 * @param {boolean}                 [props.center]      Centred header.
 * @param {boolean}                 [props.intro]       Show the intro line.
 * @return {Element} Header.
 */
export function SectionHead( {
	attributes,
	setAttributes,
	center = false,
	intro = false,
} ) {
	return (
		<header className={ center ? 'sh sh--center' : 'sh' }>
			<div className="sh-text">
				<RichText
					tagName="p"
					allowedFormats={ [] }
					withoutInteractiveFormatting
					className="eyebrow"
					value={ attributes.eyebrow }
					onChange={ ( eyebrow ) => setAttributes( { eyebrow } ) }
					placeholder={ __( 'Eyebrow', 'cobbleandcandle-core' ) }
					aria-label={ __( 'Eyebrow', 'cobbleandcandle-core' ) }
				/>
				<RichText
					tagName="h2"
					allowedFormats={ [] }
					withoutInteractiveFormatting
					className="h2"
					value={ attributes.title }
					onChange={ ( title ) => setAttributes( { title } ) }
					placeholder={ __( 'Heading', 'cobbleandcandle-core' ) }
					aria-label={ __( 'Heading', 'cobbleandcandle-core' ) }
				/>
				{ intro && (
					<RichText
						tagName="p"
						allowedFormats={ [] }
						withoutInteractiveFormatting
						className="sh-intro"
						value={ attributes.intro }
						onChange={ ( value ) =>
							setAttributes( { intro: value } )
						}
						placeholder={ __( 'Intro', 'cobbleandcandle-core' ) }
						aria-label={ __( 'Intro', 'cobbleandcandle-core' ) }
					/>
				) }
			</div>
		</header>
	);
}
