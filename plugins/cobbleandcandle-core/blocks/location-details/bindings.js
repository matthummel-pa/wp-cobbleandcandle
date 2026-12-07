/**
 * Editor side of the "cobbleandcandle/location" Block Bindings source (server side: includes/bindings.php).
 *
 * Shows a bound attribute's real value on the canvas, and lists the fields in the block's Attributes panel so an editor
 * can bind, say, a Button's link to a location's booking page without code. Values are read-only here: they are edited
 * on the location itself.
 */
import { __ } from '@wordpress/i18n';
import { registerBlockBindingsSource } from '@wordpress/blocks';
import { store as blockEditorStore } from '@wordpress/block-editor';
import { store as coreStore } from '@wordpress/core-data';
import { decodeEntities } from '@wordpress/html-entities';

export const SOURCE = 'cobbleandcandle/location';

/* Same keys as cobble_binding_fields() in PHP. */
const FIELDS = {
	name: __( 'Name', 'cobbleandcandle-core' ),
	address: __( 'Address', 'cobbleandcandle-core' ),
	phone: __( 'Phone', 'cobbleandcandle-core' ),
	tel: __( 'Phone link', 'cobbleandcandle-core' ),
	email: __( 'Email', 'cobbleandcandle-core' ),
	today: __( 'Today’s hours', 'cobbleandcandle-core' ),
	map_url: __( 'Directions link', 'cobbleandcandle-core' ),
	booking_url: __( 'Booking page link', 'cobbleandcandle-core' ),
	order_url: __( 'Order online link', 'cobbleandcandle-core' ),
	url: __( 'Location page link', 'cobbleandcandle-core' ),
	parking: __( 'Parking', 'cobbleandcandle-core' ),
	transit: __( 'Transit', 'cobbleandcandle-core' ),
	accessibility: __( 'Access', 'cobbleandcandle-core' ),
};

/**
 * The one-line street address from a location's meta.
 *
 * @param {Object} meta The location's REST meta.
 * @return {string} Street, town, region and postcode joined with commas.
 */
function addressOf( meta ) {
	return [
		meta.cobble_street,
		meta.cobble_locality,
		meta.cobble_region,
		meta.cobble_postcode,
	]
		.filter( Boolean )
		.join( ', ' );
}

/**
 * One field from a cobble_location REST record (mirrors cobble_location() in PHP, minus computed hours).
 *
 * @param {Object} record The location's REST record.
 * @param {string} key    A FIELDS key.
 * @return {string} The value, or '' when unknown in the editor.
 */
export function fieldValue( record, key ) {
	const meta = record?.meta || {};
	const phone = meta.cobble_phone || '';
	switch ( key ) {
		case 'name':
			return decodeEntities( record?.title?.rendered || '' );
		case 'address':
			return addressOf( meta );
		case 'phone':
			return phone;
		case 'tel':
			return phone ? `tel:${ phone.replace( /[^0-9+]/g, '' ) }` : '';
		case 'email':
			return meta.cobble_email || '';
		case 'map_url':
			return (
				meta.cobble_map_url ||
				( addressOf( meta )
					? `https://www.google.com/maps/search/?api=1&query=${ encodeURIComponent( addressOf( meta ) ) }`
					: '' )
			);
		case 'booking_url':
			return meta.cobble_booking_url || '';
		case 'order_url':
			return meta.cobble_order_url || '';
		case 'url':
			return record?.link || '';
		case 'parking':
		case 'transit':
		case 'accessibility':
			return meta[ `cobble_${ key }` ] || '';
		default:
			return ''; // "today" is computed from the hours on the server.
	}
}

registerBlockBindingsSource( {
	name: SOURCE,
	label: __( 'Cobble & Candle location', 'cobbleandcandle-core' ),
	usesContext: [ 'postId', 'postType' ],

	getValues( { select, context, bindings, clientId } ) {
		const attributes =
			select( blockEditorStore ).getBlockAttributes( clientId ) || {};
		const values = {};
		Object.entries( bindings ).forEach(
			( [ attribute, { args = {} } ] ) => {
				let id =
					Number( args.location ) ||
					Number( attributes.locationId ) ||
					0;
				if ( ! id && context?.postType === 'cobble_location' ) {
					id = Number( context.postId ) || 0;
				}
				const record = id
					? select( coreStore ).getEntityRecord(
							'postType',
							'cobble_location',
							id
						)
					: null;
				const value = record ? fieldValue( record, args.key ) : '';
				// Without a fixed location the value depends on the guest; show which field it is instead.
				values[ attribute ] =
					value ||
					`${ FIELDS[ args.key ] || args.key } (${ __( 'location', 'cobbleandcandle-core' ) })`;
			}
		);
		return values;
	},

	canUserEditValue: () => false,

	getFieldsList() {
		return Object.entries( FIELDS ).map( ( [ key, label ] ) => ( {
			label,
			type: 'string',
			args: { key },
		} ) );
	},
} );
