/**
 * Values: a section header and a row of promises. Since 1.12.0 each promise is a Value block on the canvas
 * (cobbleandcandle/value), so it can be moved, copied and edited in place instead of typed as "icon | Title | Text"
 * lines in the sidebar. The block saves its child blocks only; the theme draws the section around them.
 *
 * Blocks saved before 1.12.0 are upgraded the first time the page is opened (deprecation below). Until then the
 * front end keeps drawing them from the old lines.
 */
import { registerBlockType } from '@wordpress/blocks';
import { useBlockProps, useInnerBlocksProps } from '@wordpress/block-editor';
import metadata from './block.json';
import { TEMPLATE } from './template';
import { SectionHead } from '../_shared/section-head';
import {
	linesDeprecation,
	newBlockSettings,
	pipeCells,
	saveChildren,
} from '../_shared/lines';

const { variations, templateFor } = newBlockSettings(
	metadata,
	'items',
	TEMPLATE
);

function Edit( { attributes, setAttributes } ) {
	const blockProps = useBlockProps();
	const innerBlocksProps = useInnerBlocksProps(
		{ className: 'grid-3 vals' },
		{
			allowedBlocks: metadata.allowedBlocks,
			template: templateFor( attributes ),
			orientation: 'horizontal',
		}
	);
	return (
		<section { ...blockProps }>
			<div className="section section--alt">
				<div className="container">
					<SectionHead
						attributes={ attributes }
						setAttributes={ setAttributes }
						center
					/>
					<div { ...innerBlocksProps } />
				</div>
			</div>
		</section>
	);
}

registerBlockType( metadata.name, {
	edit: Edit,
	save: saveChildren,
	variations,
	deprecated: [
		linesDeprecation( {
			metadata,
			attribute: 'items',
			template: TEMPLATE,
			child: 'cobbleandcandle/value',
			toAttributes( line ) {
				const [ icon, title, text ] = pipeCells( line, 3 );
				// Kept as typed: the theme draws an icon it does not know as a star.
				return { icon: icon || 'star', title, text };
			},
		} ),
	],
} );
