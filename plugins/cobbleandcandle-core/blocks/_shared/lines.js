/**
 * Upgrading list blocks whose items used to be typed into a sidebar textarea, one per line (before 1.12.0), into
 * parent blocks whose items are child blocks on the canvas.
 *
 * The old blocks saved nothing (save returned null) and the new ones save only their child blocks, so an old block is
 * still "valid" when the editor parses it. The deprecation therefore says when it applies (isEligible: no child blocks
 * yet and some lines in the old attribute) and its migrate() turns each line into a child block, then empties the old
 * attribute so the upgrade runs once. Pages that are never opened keep rendering from the old lines on the front end
 * (the theme's Blade view reads them when the block has no child blocks).
 *
 * Two details of how the editor applies deprecations matter here: an entry that names no `attributes` or `supports`
 * gets none (they are not inherited from the current block), and isEligible() receives the attributes as written in the
 * block comment, so an old block that kept the default lines has no value there at all.
 */
import { createBlock } from '@wordpress/blocks';
import { InnerBlocks } from '@wordpress/block-editor';
import { escapeEditableHTML } from '@wordpress/escape-html';

/**
 * Split "a | b | c" into exactly `columns` trimmed strings. Like PHP explode() with a limit, the last column keeps any
 * further "|" (App\pipe_lines() in the theme reads the lines the same way).
 *
 * @param {string} line    One line.
 * @param {number} columns Columns.
 * @return {Array<string>} Cells.
 */
export function pipeCells( line, columns ) {
	const parts = line.split( '|' );
	const cells = parts.slice( 0, columns - 1 );
	if ( parts.length >= columns ) {
		cells.push( parts.slice( columns - 1 ).join( '|' ) );
	}
	while ( cells.length < columns ) {
		cells.push( '' );
	}
	return cells.map( ( cell ) => cell.trim() );
}

/**
 * Non-empty lines of a textarea value.
 *
 * @param {string} text Value.
 * @return {Array<string>} Lines.
 */
export function textLines( text ) {
	return String( text || '' )
		.split( /\r\n|\r|\n/ )
		.filter( ( line ) => line.trim() !== '' );
}

/**
 * Child text fields are RichText, whose values are HTML. The old lines were plain text, so "&" or "<b>" typed there
 * is encoded to show exactly as it did. Identifiers (such as a Value's icon name) are left alone.
 *
 * @param {Object} attrs Child attributes, plain text.
 * @return {Object} The same attributes with text encoded for RichText.
 */
function toRichText( attrs ) {
	return Object.fromEntries(
		Object.entries( attrs ).map( ( [ key, value ] ) => [
			key,
			key === 'icon' || typeof value !== 'string'
				? value
				: escapeEditableHTML( value ),
		] )
	);
}

/**
 * A parent's settings for new blocks: inserted from the picker, a new block starts with the starting child blocks
 * and an empty old attribute, so deleting every child later leaves the section empty instead of bringing back the
 * old default lines. The editor template is only a fallback for blocks that still hold the old default (a block
 * created in code, say); a block whose old attribute is empty never gets children it did not ask for.
 *
 * @param {Object} metadata  The block's block.json.
 * @param {string} attribute The old textarea attribute.
 * @param {Array}  template  Starting child blocks, [ name, attributes ] each.
 * @return {{variations: Array<Object>, templateFor: (attributes: Object) => (Array|undefined)}} Settings.
 */
export function newBlockSettings( metadata, attribute, template ) {
	return {
		variations: [
			{
				name: 'default',
				title: metadata.title,
				description: metadata.description,
				isDefault: true,
				scope: [ 'inserter', 'transform' ],
				attributes: { [ attribute ]: '', canvasText: true },
				innerBlocks: template,
			},
		],
		templateFor: ( attributes ) =>
			attributes[ attribute ] === '' ? undefined : template,
	};
}

/**
 * The deprecation that turns textarea lines into child blocks.
 *
 * @param {Object}                   options              Options.
 * @param {Object}                   options.metadata     The block's block.json (attributes and supports).
 * @param {string}                   options.attribute    The old textarea attribute (kept in block.json). Pages that
 *                                                        never changed its default get the translated starting
 *                                                        blocks (`template`) instead.
 * @param {Array}                    options.template     Starting child blocks, [ name, attributes ] each.
 * @param {string}                   options.child        Child block name.
 * @param {(line: string) => Object} options.toAttributes One line to the child's attributes.
 * @return {Object} Deprecation entry.
 */
export function linesDeprecation( {
	metadata,
	attribute,
	template,
	child,
	toAttributes,
} ) {
	// Pages that never changed the old default get the translated starting blocks (`template`) instead.
	const legacyDefault = metadata.attributes[ attribute ].default;
	return {
		attributes: metadata.attributes,
		supports: metadata.supports,
		save: () => null,
		isEligible( attributes, innerBlocks ) {
			const value = attributes[ attribute ];
			return (
				! innerBlocks.length &&
				( value === undefined ||
					( typeof value === 'string' && value.trim() !== '' ) )
			);
		},
		migrate( attributes ) {
			const value = attributes[ attribute ] ?? legacyDefault;
			const rows =
				value === legacyDefault
					? template
					: textLines( value ).map( ( line ) => [
							child,
							toAttributes( line ),
						] );
			// The section header moves from sidebar text to RichText too.
			const head = {};
			for ( const key of [ 'eyebrow', 'title', 'intro' ] ) {
				if ( typeof attributes[ key ] === 'string' ) {
					head[ key ] = escapeEditableHTML( attributes[ key ] );
				}
			}
			return [
				{ ...attributes, ...head, [ attribute ]: '', canvasText: true },
				rows.map( ( [ name, attrs ] ) =>
					createBlock( name, toRichText( attrs ) )
				),
			];
		},
	};
}

/**
 * Saved markup for a parent of child blocks: the child blocks only. The theme draws the parent around them.
 *
 * @return {Element} Inner blocks.
 */
export function saveChildren() {
	return <InnerBlocks.Content />;
}
