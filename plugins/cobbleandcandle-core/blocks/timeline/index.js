/**
 * Timeline: a section header and an ordered list of milestones. Since 1.12.0 each milestone is a Milestone block on
 * the canvas (cobbleandcandle/milestone) instead of a "Year | Title | Text" line in the sidebar. The block saves its
 * child blocks only; the theme draws the section and the list around them.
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
		{ className: 'timeline' },
		{
			allowedBlocks: metadata.allowedBlocks,
			template: templateFor( attributes ),
			orientation: 'horizontal',
		}
	);
	return (
		<section { ...blockProps }>
			<div className="section section--alt texture">
				<div className="container">
					<SectionHead
						attributes={ attributes }
						setAttributes={ setAttributes }
						center
					/>
					<ol { ...innerBlocksProps } />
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
			child: 'cobbleandcandle/milestone',
			toAttributes( line ) {
				const [ year, title, text ] = pipeCells( line, 3 );
				return { year, title, text };
			},
		} ),
	],
} );
