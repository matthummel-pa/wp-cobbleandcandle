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
			return [
				{ ...attributes, [ attribute ]: '' },
				rows.map( ( [ name, attrs ] ) => createBlock( name, attrs ) ),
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
