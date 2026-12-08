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
import { iconNames } from '../_shared/icons';
import { linesDeprecation, pipeCells, saveChildren } from '../_shared/lines';

function Edit( { attributes, setAttributes } ) {
	const blockProps = useBlockProps();
	const innerBlocksProps = useInnerBlocksProps(
		{ className: 'grid-3 vals' },
		{
			allowedBlocks: metadata.allowedBlocks,
			template: TEMPLATE,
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
	deprecated: [
		linesDeprecation( {
			metadata,
			attribute: 'items',
			template: TEMPLATE,
			child: 'cobbleandcandle/value',
			toAttributes( line ) {
				const [ icon, title, text ] = pipeCells( line, 3 );
				// The theme draws an unknown icon as a star, so the block says so too.
				return {
					icon: iconNames().includes( icon ) ? icon : 'star',
					title,
					text,
				};
			},
		} ),
	],
} );
