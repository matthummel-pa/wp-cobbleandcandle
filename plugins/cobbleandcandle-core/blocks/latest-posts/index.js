/**
 * Latest from the Journal: the newest posts as cards.
 * Editor: sidebar settings and a live preview from the theme's Blade view; the block saves nothing (dynamic).
 */
import { __ } from '@wordpress/i18n';
import metadata from './block.json';
import { registerServerBlock, useCategoryOptions } from '../_shared/blocks';

registerServerBlock( metadata, {
	usePanels() {
		const categories = useCategoryOptions(
			__( 'Any category', 'cobbleandcandle-core' )
		);
		return [
			{
				title: __( 'Heading', 'cobbleandcandle-core' ),
				fields: [
					{
						key: 'eyebrow',
						label: __( 'Eyebrow', 'cobbleandcandle-core' ),
					},
					{
						key: 'title',
						label: __( 'Heading', 'cobbleandcandle-core' ),
					},
				],
			},
			{
				title: __( 'Posts', 'cobbleandcandle-core' ),
				fields: [
					{
						key: 'category',
						type: 'select',
						label: __( 'Category', 'cobbleandcandle-core' ),
						options: categories,
					},
					{
						key: 'count',
						type: 'range',
						label: __( 'How many', 'cobbleandcandle-core' ),
						min: 1,
						max: 6,
					},
				],
			},
		];
	},
} );
