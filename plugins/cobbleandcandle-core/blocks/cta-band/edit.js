/**
 * CTA Band editor: the band's own markup (section.cta-band) around the inner blocks, so the canvas matches the site.
 */
import { useBlockProps, useInnerBlocksProps } from '@wordpress/block-editor';
import { ALLOWED_BLOCKS, TEMPLATE } from './template';

export default function Edit() {
	const blockProps = useBlockProps();
	const innerBlocksProps = useInnerBlocksProps(
		{ className: 'container cta-band-in' },
		{
			allowedBlocks: ALLOWED_BLOCKS,
			template: TEMPLATE,
			templateLock: false,
		}
	);
	return (
		<div { ...blockProps }>
			<section className="cta-band texture">
				<div { ...innerBlocksProps } />
			</section>
		</div>
	);
}
