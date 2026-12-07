/**
 * Full Menu editor: layout switch in the block toolbar, grouped settings in the sidebar, and a live server preview.
 */
import { __ } from '@wordpress/i18n';
import {
	BlockControls,
	InspectorControls,
	useBlockProps,
} from '@wordpress/block-editor';
import {
	PanelBody,
	RangeControl,
	TextareaControl,
	TextControl,
	ToggleControl,
	ToolbarButton,
	ToolbarGroup,
	SelectControl,
} from '@wordpress/components';
import { grid, list } from '@wordpress/icons';
import { ServerPreview } from '../_shared/server-preview';

/* Sidebar switches for the menu tools: attribute => label. */
const TOOLS = {
	showSearch: __( 'Search box', 'cobbleandcandle-core' ),
	showAllergenFilter: __(
		'“Hide dishes containing” allergen filter',
		'cobbleandcandle-core'
	),
	showViewToggle: __( 'List / Photos switch', 'cobbleandcandle-core' ),
	showPrint: __( 'Print buttons', 'cobbleandcandle-core' ),
	showCalories: __( 'Calories on each dish', 'cobbleandcandle-core' ),
	showUpdated: __(
		'“Menu updated” date at the bottom',
		'cobbleandcandle-core'
	),
};

export default function Edit( { attributes, setAttributes, name } ) {
	const {
		defaultView,
		columns,
		picks,
		allergenNote,
		orderTitle,
		orderText,
		orderUrl,
		showOrderTop,
		pdfUrl,
	} = attributes;
	const set = ( key ) => ( value ) => setAttributes( { [ key ]: value } );
	const blockProps = useBlockProps();

	return (
		<>
			<BlockControls>
				<ToolbarGroup
					label={ __(
						'Menu layout when the page opens',
						'cobbleandcandle-core'
					) }
				>
					<ToolbarButton
						icon={ list }
						label={ __( 'List', 'cobbleandcandle-core' ) }
						isPressed={ defaultView === 'list' }
						onClick={ () =>
							setAttributes( { defaultView: 'list' } )
						}
					/>
					<ToolbarButton
						icon={ grid }
						label={ __( 'Photos', 'cobbleandcandle-core' ) }
						isPressed={ defaultView === 'photos' }
						onClick={ () =>
							setAttributes( { defaultView: 'photos' } )
						}
					/>
				</ToolbarGroup>
			</BlockControls>

			<InspectorControls>
				<PanelBody title={ __( 'Layout', 'cobbleandcandle-core' ) }>
					<SelectControl
						__next40pxDefaultSize
						__nextHasNoMarginBottom
						label={ __(
							'Layout when the page opens',
							'cobbleandcandle-core'
						) }
						help={ __(
							'Guests can switch, and their choice is remembered on their device.',
							'cobbleandcandle-core'
						) }
						value={ defaultView }
						onChange={ set( 'defaultView' ) }
						options={ [
							{
								value: 'list',
								label: __( 'List', 'cobbleandcandle-core' ),
							},
							{
								value: 'photos',
								label: __( 'Photos', 'cobbleandcandle-core' ),
							},
						] }
					/>
					<SelectControl
						__next40pxDefaultSize
						__nextHasNoMarginBottom
						label={ __(
							'Columns in the list layout',
							'cobbleandcandle-core'
						) }
						value={ String( columns ) }
						onChange={ ( value ) =>
							setAttributes( { columns: Number( value ) } )
						}
						options={ [
							{ value: '1', label: '1' },
							{ value: '2', label: '2' },
						] }
					/>
					<RangeControl
						__next40pxDefaultSize
						__nextHasNoMarginBottom
						label={ __(
							'Chef’s picks to show',
							'cobbleandcandle-core'
						) }
						help={ __(
							'0 hides the chef’s picks row.',
							'cobbleandcandle-core'
						) }
						min={ 0 }
						max={ 6 }
						value={ picks }
						onChange={ ( value ) =>
							setAttributes( { picks: value ?? 0 } )
						}
					/>
				</PanelBody>

				<PanelBody
					title={ __( 'Tools', 'cobbleandcandle-core' ) }
					initialOpen={ false }
				>
					{ Object.entries( TOOLS ).map( ( [ key, label ] ) => (
						<ToggleControl
							key={ key }
							__nextHasNoMarginBottom
							label={ label }
							checked={ !! attributes[ key ] }
							onChange={ set( key ) }
						/>
					) ) }
				</PanelBody>

				<PanelBody
					title={ __( 'Ordering', 'cobbleandcandle-core' ) }
					initialOpen={ false }
				>
					<ToggleControl
						__nextHasNoMarginBottom
						label={ __(
							'Order online button at the top',
							'cobbleandcandle-core'
						) }
						checked={ !! showOrderTop }
						onChange={ set( 'showOrderTop' ) }
					/>
					<TextControl
						__next40pxDefaultSize
						__nextHasNoMarginBottom
						label={ __(
							'Order card title',
							'cobbleandcandle-core'
						) }
						help={ __(
							'Leave empty to hide the order card and the top button.',
							'cobbleandcandle-core'
						) }
						value={ orderTitle }
						onChange={ set( 'orderTitle' ) }
					/>
					<TextControl
						__next40pxDefaultSize
						__nextHasNoMarginBottom
						label={ __(
							'Order card text',
							'cobbleandcandle-core'
						) }
						value={ orderText }
						onChange={ set( 'orderText' ) }
					/>
					<TextControl
						__next40pxDefaultSize
						__nextHasNoMarginBottom
						type="url"
						label={ __(
							'Order online link',
							'cobbleandcandle-core'
						) }
						help={ __(
							'Leave empty to use the ordering links of the guest’s location.',
							'cobbleandcandle-core'
						) }
						value={ orderUrl }
						onChange={ set( 'orderUrl' ) }
					/>
				</PanelBody>

				<PanelBody
					title={ __(
						'Allergens and print',
						'cobbleandcandle-core'
					) }
					initialOpen={ false }
				>
					<TextareaControl
						__nextHasNoMarginBottom
						label={ __( 'Allergen note', 'cobbleandcandle-core' ) }
						value={ allergenNote }
						onChange={ set( 'allergenNote' ) }
						rows={ 4 }
					/>
					<TextControl
						__next40pxDefaultSize
						__nextHasNoMarginBottom
						type="url"
						label={ __(
							'Printable PDF link',
							'cobbleandcandle-core'
						) }
						help={ __(
							'Leave empty to use the PDF set on the location, if any.',
							'cobbleandcandle-core'
						) }
						value={ pdfUrl }
						onChange={ set( 'pdfUrl' ) }
					/>
				</PanelBody>
			</InspectorControls>

			<div { ...blockProps }>
				<ServerPreview block={ name } attributes={ attributes } />
			</div>
		</>
	);
}
