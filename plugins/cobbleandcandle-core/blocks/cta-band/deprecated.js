/**
 * Deprecations for the CTA Band, newest first.
 *
 * v1 (up to 1.7.x): saved only the inner blocks, with no wrapper, and had no anchor support. Its markup no longer
 * matches save.js, so the editor tries this entry, finds that it matches, and upgrades the block in place the next time
 * the post is opened: the inner blocks are kept as they are, and the next save writes the v2 wrapper. Posts that are
 * never re-saved keep rendering correctly, because the theme draws the band from the inner blocks either way.
 */
import { InnerBlocks } from '@wordpress/block-editor';

const v1 = {
	supports: { html: false, align: [ 'full' ] },
	save() {
		return <InnerBlocks.Content />;
	},
};

export default [ v1 ];
