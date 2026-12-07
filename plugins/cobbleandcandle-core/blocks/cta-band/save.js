/**
 * Saved markup (v2, since 1.8.0): the inner blocks inside a wrapper that carries the block's classes and its anchor.
 * The theme replaces the wrapper with its own band markup when it renders; without the theme, this is what shows.
 */
import { InnerBlocks, useBlockProps } from '@wordpress/block-editor';

export default function save() {
	return (
		<div { ...useBlockProps.save() }>
			<InnerBlocks.Content />
		</div>
	);
}
