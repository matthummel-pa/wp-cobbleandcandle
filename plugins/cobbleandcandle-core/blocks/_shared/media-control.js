/**
 * Media Library pickers for the sidebar: one photo (imageId) or a set of photos (imageIds). Shows thumbnails of what is
 * chosen, so editors can see it without opening the library. Bundled into each block that uses it.
 */
import { __, _n, sprintf } from '@wordpress/i18n';
import { MediaUpload, MediaUploadCheck } from '@wordpress/block-editor';
import { BaseControl, Button, Flex } from '@wordpress/components';
import { useSelect } from '@wordpress/data';
import { store as coreStore } from '@wordpress/core-data';

/**
 * Thumbnails for attachment ids (up to 12).
 *
 * @param {Object}   props     Props.
 * @param {number[]} props.ids Attachment ids.
 * @return {Element|null} Thumbnails.
 */
function Thumbs( { ids } ) {
	const media = useSelect(
		( select ) =>
			ids.length
				? select( coreStore ).getEntityRecords(
						'postType',
						'attachment',
						{
							include: ids.slice( 0, 12 ),
							per_page: 12,
							_fields: 'id,alt_text,media_details,source_url',
						}
					) || []
				: [],
		[ ids ]
	);
	if ( ! media.length ) {
		return null;
	}
	return (
		<ul
			style={ {
				display: 'flex',
				flexWrap: 'wrap',
				gap: 4,
				margin: '8px 0',
				padding: 0,
				listStyle: 'none',
			} }
		>
			{ media.map( ( item ) => (
				<li key={ item.id } style={ { margin: 0 } }>
					<img
						src={
							item.media_details?.sizes?.thumbnail?.source_url ||
							item.source_url
						}
						alt={ item.alt_text || '' }
						width="48"
						height="48"
						style={ { objectFit: 'cover', display: 'block' } }
					/>
				</li>
			) ) }
		</ul>
	);
}

/**
 * One photo or several, from the Media Library.
 *
 * @param {Object}                           props            Props.
 * @param {string}                           props.label      Control label.
 * @param {string}                           [props.help]     Help text.
 * @param {number|number[]}                  props.value      Attachment id (0 = none), or ids when multiple.
 * @param {(value: number|number[]) => void} props.onChange   Receives the new id or ids.
 * @param {boolean}                          [props.multiple] Choose several photos (a gallery).
 * @return {Element} Control.
 */
export default function MediaControl( {
	label,
	help,
	value,
	onChange,
	multiple = false,
} ) {
	let ids = [];
	if ( multiple ) {
		ids = Array.isArray( value ) ? value.filter( Boolean ) : [];
	} else if ( value ) {
		ids = [ value ];
	}
	let summary = '';
	if ( ids.length ) {
		summary = multiple
			? sprintf(
					/* translators: %d: number of photos */
					_n(
						'%d photo chosen',
						'%d photos chosen',
						ids.length,
						'cobbleandcandle-core'
					),
					ids.length
				)
			: __( 'Photo chosen', 'cobbleandcandle-core' );
	}
	return (
		<MediaUploadCheck>
			<div className="cobble-media-control">
				<BaseControl.VisualLabel>{ label }</BaseControl.VisualLabel>
				<Thumbs ids={ ids } />
				{ summary && (
					<p style={ { margin: '0 0 8px' } }>{ summary }</p>
				) }
				<MediaUpload
					allowedTypes={ [ 'image' ] }
					multiple={ multiple ? 'add' : false }
					gallery={ multiple }
					value={ multiple ? ids : value }
					onSelect={ ( media ) =>
						onChange(
							multiple ? media.map( ( m ) => m.id ) : media.id
						)
					}
					render={ ( { open } ) => (
						<Flex justify="flex-start">
							<Button variant="secondary" onClick={ open }>
								{ ids.length
									? __( 'Replace', 'cobbleandcandle-core' )
									: __( 'Choose', 'cobbleandcandle-core' ) }
							</Button>
							{ ids.length > 0 && (
								<Button
									variant="link"
									isDestructive
									onClick={ () =>
										onChange( multiple ? [] : 0 )
									}
								>
									{ __( 'Remove', 'cobbleandcandle-core' ) }
								</Button>
							) }
						</Flex>
					) }
				/>
				{ help && (
					<p className="components-base-control__help">{ help }</p>
				) }
			</div>
		</MediaUploadCheck>
	);
}
