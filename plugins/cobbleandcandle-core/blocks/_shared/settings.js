/**
 * Sidebar settings for the plugin's block editors: one PanelBody per group of fields, with the right control for each
 * attribute type. Blocks whose settings are plain text, links, switches and numbers describe them as data and let this
 * render them; blocks with richer controls (media, toolbars) build their own.
 */
import {
	PanelBody,
	RangeControl,
	TextControl,
	TextareaControl,
	ToggleControl,
} from '@wordpress/components';

/**
 * One control for one attribute.
 *
 * @param {Object}                   props          Props.
 * @param {Object}                   props.field    { key, label, help?, type: text|url|textarea|toggle|range, min?, max? }.
 * @param {string|number|boolean}    props.value    Current value.
 * @param {(value: unknown) => void} props.onChange Receives the new value.
 * @return {Element} Control.
 */
function Field( { field, value, onChange } ) {
	const { label, help, type = 'text' } = field;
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
				<Field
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
