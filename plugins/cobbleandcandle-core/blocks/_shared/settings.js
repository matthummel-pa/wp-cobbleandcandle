/**
 * Sidebar settings for the plugin's block editors: one PanelBody per group of fields, with the right control for each
 * attribute type. Blocks whose settings are plain text, links, switches and numbers describe them as data and let this
 * render them; blocks with richer controls (media, toolbars) build their own.
 */
import { __, _n, sprintf } from '@wordpress/i18n';
import { MediaUpload, MediaUploadCheck } from '@wordpress/block-editor';
import {
	BaseControl,
	Button,
	PanelBody,
	RangeControl,
	SelectControl,
	TextControl,
	TextareaControl,
	ToggleControl,
} from '@wordpress/components';

/**
 * Pick one photo (an attachment id) or several (an array of ids) from the Media Library.
 *
 * @param {Object}                   props          Props.
 * @param {Object}                   props.field    The field ({ label, help?, type: image|images }).
 * @param {number|Array<number>}     props.value    Current id or ids.
 * @param {(value: unknown) => void} props.onChange Receives the new id or ids.
 * @return {Element} Control.
 */
function MediaField( { field, value, onChange } ) {
	const multiple = field.type === 'images';
	let ids = [];
	if ( multiple ) {
		ids = Array.isArray( value ) ? value : [];
	} else if ( value ) {
		ids = [ value ];
	}
	let status = '';
	if ( ids.length ) {
		status = multiple
			? sprintf(
					/* translators: %d: number of photos */
					_n(
						'%d photo selected',
						'%d photos selected',
						ids.length,
						'cobbleandcandle-core'
					),
					ids.length
				)
			: __( 'Photo selected', 'cobbleandcandle-core' );
	}
	return (
		<BaseControl
			__nextHasNoMarginBottom
			id={ `cobble-media-${ field.key }` }
			label={ field.label }
			help={ field.help }
		>
			<MediaUploadCheck>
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
						<div>
							<Button
								variant="secondary"
								id={ `cobble-media-${ field.key }` }
								onClick={ open }
							>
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
									style={ { marginInlineStart: 8 } }
								>
									{ __( 'Remove', 'cobbleandcandle-core' ) }
								</Button>
							) }
							{ status && (
								<p style={ { margin: '6px 0 0' } }>
									{ status }
								</p>
							) }
						</div>
					) }
				/>
			</MediaUploadCheck>
		</BaseControl>
	);
}

/**
 * One control for one attribute.
 *
 * @param {Object}                   props          Props.
 * @param {Object}                   props.field    { key, label, help?, type: text|url|textarea|toggle|range|select|image|images, min?, max?, options? }.
 * @param {string|number|boolean}    props.value    Current value.
 * @param {(value: unknown) => void} props.onChange Receives the new value.
 * @return {Element} Control.
 */
function Field( { field, value, onChange } ) {
	const { label, help, type = 'text' } = field;
	if ( type === 'image' || type === 'images' ) {
		return (
			<MediaField field={ field } value={ value } onChange={ onChange } />
		);
	}
	if ( type === 'select' ) {
		return (
			<SelectControl
				__next40pxDefaultSize
				__nextHasNoMarginBottom
				label={ label }
				help={ help }
				value={ value }
				options={ field.options }
				onChange={ onChange }
			/>
		);
	}
	if ( type === 'toggle' ) {
		return (
			<ToggleControl
				__nextHasNoMarginBottom
				label={ label }
				help={ help }
				checked={ !! value }
				onChange={ onChange }
			/>
		);
	}
	if ( type === 'range' ) {
		return (
			<RangeControl
				__next40pxDefaultSize
				__nextHasNoMarginBottom
				label={ label }
				help={ help }
				value={ value }
				min={ field.min }
				max={ field.max }
				onChange={ ( v ) => onChange( Number( v ) || field.min ) }
			/>
		);
	}
	if ( type === 'textarea' ) {
		return (
			<TextareaControl
				__nextHasNoMarginBottom
				label={ label }
				help={ help }
				value={ value }
				onChange={ onChange }
			/>
		);
	}
	return (
		<TextControl
			__next40pxDefaultSize
			__nextHasNoMarginBottom
			type={ type === 'url' ? 'url' : 'text' }
			label={ label }
			help={ help }
			value={ value }
			onChange={ onChange }
		/>
	);
}

/**
 * A field with room below it, so stacked controls do not touch.
 *
 * @param {Object} props Props passed to Field.
 * @return {Element} Field.
 */
function SpacedField( props ) {
	return (
		<div style={ { marginBottom: 16 } }>
			<Field { ...props } />
		</div>
	);
}

/**
 * Panels of fields, each field bound to the attribute of the same key.
 *
 * @param {Object}                  props               Props.
 * @param {Array<Object>}           props.panels        [{ title, initialOpen?, fields: [field…] }].
 * @param {Object}                  props.attributes    Block attributes.
 * @param {(attrs: Object) => void} props.setAttributes Block setter.
 * @return {Element} Panels.
 */
export function SettingsPanels( { panels, attributes, setAttributes } ) {
	return panels.map( ( panel ) => (
		<PanelBody
			key={ panel.title }
			title={ panel.title }
			initialOpen={ panel.initialOpen ?? true }
		>
			{ panel.fields.map( ( field ) => (
				<SpacedField
					key={ field.key }
					field={ field }
					value={ attributes[ field.key ] }
					onChange={ ( value ) =>
						setAttributes( { [ field.key ]: value } )
					}
				/>
			) ) }
		</PanelBody>
	) );
}
