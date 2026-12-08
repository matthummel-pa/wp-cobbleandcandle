/**
 * Press and Diner Quotes: quote cards from journal posts in one category.
 * Editor: sidebar settings and a live preview from the theme's Blade view; the block saves nothing (dynamic).
 */
import { __ } from '@wordpress/i18n';
import metadata from './block.json';
import { registerServerBlock, useCategoryOptions } from '../_shared/blocks';

registerServerBlock( metadata, {
	usePanels() {
		const categories = useCategoryOptions(
			__( 'Choose a category', 'cobbleandcandle-core' )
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
				title: __( 'Quotes', 'cobbleandcandle-core' ),
				fields: [
					{
						key: 'category',
						type: 'select',
						label: __( 'Category', 'cobbleandcandle-core' ),
						help: __(
							'Posts in this category with a pull quote become cards.',
							'cobbleandcandle-core'
						),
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
