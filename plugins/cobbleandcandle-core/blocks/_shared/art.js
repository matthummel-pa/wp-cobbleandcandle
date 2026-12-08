/**
 * Placeholder illustrations the theme can draw when a block has no photo (resources/views/art/<kind>.blade.php).
 */
import { __ } from '@wordpress/i18n';

export const ART_OPTIONS = [
	{ value: 'room', label: __( 'Dining room', 'cobbleandcandle-core' ) },
	{ value: 'facade', label: __( 'Façade', 'cobbleandcandle-core' ) },
	{ value: 'street', label: __( 'Street', 'cobbleandcandle-core' ) },
	{ value: 'hearth', label: __( 'Hearth', 'cobbleandcandle-core' ) },
	{ value: 'bar', label: __( 'Bar', 'cobbleandcandle-core' ) },
	{ value: 'cellar', label: __( 'Cellar', 'cobbleandcandle-core' ) },
	{ value: 'table', label: __( 'Table', 'cobbleandcandle-core' ) },
	{ value: 'chef', label: __( 'Chef', 'cobbleandcandle-core' ) },
	{ value: 'map', label: __( 'Map', 'cobbleandcandle-core' ) },
	{ value: 'dish-plate', label: __( 'Plate', 'cobbleandcandle-core' ) },
	{ value: 'dish-duck', label: __( 'Duck', 'cobbleandcandle-core' ) },
	{ value: 'dish-pie', label: __( 'Pie', 'cobbleandcandle-core' ) },
	{ value: 'dish-dessert', label: __( 'Dessert', 'cobbleandcandle-core' ) },
	{ value: 'dish-board', label: __( 'Board', 'cobbleandcandle-core' ) },
];
