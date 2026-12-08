/**
 * Contact Form: an intro and direct contacts beside a form that emails the chosen house.
 *
 * Since 1.12.0 the eyebrow, heading and intro are typed on the canvas, and each direct contact is a Contact Method
 * block (cobbleandcandle/contact-method) instead of a "Label: value" line in the sidebar. The block saves those child
 * blocks only; the form itself is drawn by the theme (topics, houses, consent and the nonce come from the site), so the
 * canvas shows where it goes rather than a working copy.
 *
 * Blocks saved before 1.12.0 are upgraded the first time the page is opened (deprecation below). Until then the
 * front end keeps drawing them from the old lines.
 */
import { __ } from '@wordpress/i18n';
import { registerBlockType } from '@wordpress/blocks';
import {
	RichText,
	useBlockProps,
	useInnerBlocksProps,
} from '@wordpress/block-editor';
import metadata from './block.json';
import { TEMPLATE } from './template';
import {
	linesDeprecation,
	newBlockSettings,
	saveChildren,
} from '../_shared/lines';

const { variations, templateFor } = newBlockSettings(
	metadata,
	'contacts',
	TEMPLATE
);

function Edit( { attributes, setAttributes } ) {
	const blockProps = useBlockProps();
	const innerBlocksProps = useInnerBlocksProps(
		{ className: 'notes' },
		{
			allowedBlocks: metadata.allowedBlocks,
			template: templateFor( attributes ),
		}
	);
	const field = ( key, tagName, className, label ) => (
		<RichText
			tagName={ tagName }
			allowedFormats={ [] }
			withoutInteractiveFormatting
			className={ className || undefined }
			value={ attributes[ key ] }
			onChange={ ( value ) => setAttributes( { [ key ]: value } ) }
			placeholder={ label }
			aria-label={ label }
		/>
	);
	return (
		<div { ...blockProps }>
			<section className="section section--alt">
				<div className="container contact">
					<div>
						{ field(
							'eyebrow',
							'p',
							'eyebrow',
							__( 'Eyebrow', 'cobbleandcandle-core' )
						) }
						{ field(
							'title',
							'h2',
							'h2',
							__( 'Heading', 'cobbleandcandle-core' )
						) }
						{ field(
							'intro',
							'p',
							'',
							__( 'Intro', 'cobbleandcandle-core' )
						) }
						<ul { ...innerBlocksProps } />
					</div>
					<div className="card form" aria-hidden="true">
						<p className="h3">
							{ __( 'Send a message', 'cobbleandcandle-core' ) }
						</p>
						<p className="muted">
							{ __(
								'The form goes here on the site: a topic, name, email, phone, house and message. It emails the house the guest picks.',
								'cobbleandcandle-core'
							) }
						</p>
					</div>
				</div>
			</section>
		</div>
	);
}

registerBlockType( metadata.name, {
	edit: Edit,
	save: saveChildren,
	variations,
	deprecated: [
		linesDeprecation( {
			metadata,
			attribute: 'contacts',
			template: TEMPLATE,
			child: 'cobbleandcandle/contact-method',
			toAttributes( line ) {
				const at = line.indexOf( ':' );
				return at === -1
					? { label: line.trim(), value: '' }
					: {
							label: line.slice( 0, at ).trim(),
							value: line.slice( at + 1 ).trim(),
						};
			},
		} ),
	],
} );
