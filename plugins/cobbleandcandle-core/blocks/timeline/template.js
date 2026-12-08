/**
 * Starting milestones for a new Timeline block, and for an old one that never changed the default lines.
 */
import { __ } from '@wordpress/i18n';

/**
 * @param {string} year  Year.
 * @param {string} title Title.
 * @param {string} text  Text.
 * @return {Array} Template entry.
 */
const milestone = ( year, title, text ) => [
	'cobbleandcandle/milestone',
	{ year, title, text },
];

export const TEMPLATE = [
	milestone(
		'1888',
		__( 'The first supper', 'cobbleandcandle-core' ),
		__(
			'Lamplighter Josiah Wren opens his parlour to the evening tide.',
			'cobbleandcandle-core'
		)
	),
	milestone(
		'1931',
		__( 'The cellar opens', 'cobbleandcandle-core' ),
		__(
			'The old coal store becomes a wine cellar of 400 bins.',
			'cobbleandcandle-core'
		)
	),
	milestone(
		'1998',
		__( 'Cathedral Close', 'cobbleandcandle-core' ),
		__(
			'A second house opens in a former vestry beside the cathedral.',
			'cobbleandcandle-core'
		)
	),
	milestone(
		'2014',
		__( 'Chef Margot', 'cobbleandcandle-core' ),
		__(
			'Margot Ellery takes the pass and rewrites the bill of fare.',
			'cobbleandcandle-core'
		)
	),
];
