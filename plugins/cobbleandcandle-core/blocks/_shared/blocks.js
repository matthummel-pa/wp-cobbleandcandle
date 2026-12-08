/**
 * Editors for the two kinds of block that need nothing more than settings:
 *
 * - Server blocks: sidebar fields and a live preview rendered by the theme's Blade view. They save nothing (null).
 * - Content blocks: sidebar fields and inner blocks typed on the canvas, starting from a template of core blocks. They
 *   save only their inner blocks, exactly as the old generic editor did (assets/blocks-editor.js before 1.11.0), so
 *   saved pages stay valid with no deprecation.
 *
 * Blocks with richer editors (toolbars, empty states, pickers) write their own edit.js and use the parts directly.
 */
import { registerBlockType } from '@wordpress/blocks';
import {
	InnerBlocks,
	InspectorControls,
	useBlockProps,
	useInnerBlocksProps,
} from '@wordpress/block-editor';
import { Notice } from '@wordpress/components';
import { useSelect } from '@wordpress/data';
import { store as coreStore } from '@wordpress/core-data';
import { decodeEntities } from '@wordpress/html-entities';
import { ServerPreview } from './server-preview';
import { SettingsPanels } from './settings';

/**
 * Sidebar: an optional note, then the panels.
 *
 * @param {Object}                  props               Props.
 * @param {Array<Object>}           props.panels        Panels for SettingsPanels.
 * @param {string}                  [props.notice]      A note above the panels.
 * @param {Object}                  props.attributes    Block attributes.
 * @param {(attrs: Object) => void} props.setAttributes Block setter.
 * @return {Element|null} Inspector controls.
 */
function Sidebar( { panels, notice, attributes, setAttributes } ) {
	if ( ! panels.length && ! notice ) {
		return null;
	}
	return (
		<InspectorControls>
			{ notice && (
				<div style={ { padding: '0 16px 16px' } }>
					<Notice status="info" isDismissible={ false }>
						{ notice }
					</Notice>
				</div>
			) }
			<SettingsPanels
				panels={ panels }
				attributes={ attributes }
				setAttributes={ setAttributes }
			/>
		</InspectorControls>
	);
}

/**
 * Register a server-rendered block: settings in the sidebar, the theme's markup on the canvas, nothing saved.
 *
 * @param {Object}        metadata            block.json.
 * @param {Object}        options             Options.
 * @param {Array<Object>} [options.panels]    Sidebar panels.
 * @param {() => Array}   [options.usePanels] Or a hook that returns them, for options that come from the site.
 * @param {string}        [options.notice]    A note above the panels.
 */
export function registerServerBlock( metadata, { panels, usePanels, notice } ) {
	const useFields = usePanels || ( () => panels );
	registerBlockType( metadata.name, {
		edit: function ServerEdit( { attributes, setAttributes, name } ) {
			const blockProps = useBlockProps();
			const fields = useFields();
			return (
				<>
					<Sidebar
						panels={ fields }
						notice={ notice }
						attributes={ attributes }
						setAttributes={ setAttributes }
					/>
					<div { ...blockProps }>
						<ServerPreview
							block={ name }
							attributes={ attributes }
						/>
					</div>
				</>
			);
		},
		save: () => null,
	} );
}

/**
 * Register a content block: settings in the sidebar, inner blocks on the canvas, the inner blocks saved.
 *
 * @param {Object}        metadata                block.json.
 * @param {Object}        options                 Options.
 * @param {Array<Object>} options.panels          Sidebar panels.
 * @param {Array}         options.template        Starting inner blocks.
 * @param {Array<string>} [options.allowedBlocks] Blocks allowed inside (default: any).
 * @param {string}        [options.notice]        A note above the panels.
 */
export function registerContentBlock(
	metadata,
	{ panels, template, allowedBlocks, notice }
) {
	registerBlockType( metadata.name, {
		edit: function ContentEdit( { attributes, setAttributes } ) {
			const blockProps = useBlockProps( {
				className: 'cobble-content-block',
			} );
			const innerBlocksProps = useInnerBlocksProps( blockProps, {
				template,
				allowedBlocks,
				templateLock: false,
			} );
			return (
				<>
					<Sidebar
						panels={ panels }
						notice={ notice }
						attributes={ attributes }
						setAttributes={ setAttributes }
					/>
					<div { ...innerBlocksProps } />
				</>
			);
		},
		save: () => <InnerBlocks.Content />,
	} );
}

/**
 * Post categories as select options, with a first "any" option. A hook (reads the site's categories).
 *
 * @param {string} anyLabel Label of the empty option.
 * @return {Array<Object>} Options.
 */
export function useCategoryOptions( anyLabel ) {
	const categories = useSelect(
		( select ) =>
			select( coreStore ).getEntityRecords( 'taxonomy', 'category', {
				per_page: 100,
				hide_empty: false,
				_fields: 'id,name,slug',
			} ) || [],
		[]
	);
	return [
		{ value: '', label: anyLabel },
		...categories.map( ( c ) => ( {
			value: c.slug,
			label: decodeEntities( c.name ),
		} ) ),
	];
}

/* Starting copy helpers: real core blocks, styled with the theme's classes. */

/**
 * A paragraph.
 *
 * @param {string} className Class.
 * @param {string} content   Text.
 * @return {Array} Template entry.
 */
export const paragraph = ( className, content ) => [
	'core/paragraph',
	{ className, content },
];

/**
 * A row of buttons.
 *
 * @param {Array<Array<string>>} items [ text, url, style class ] per button.
 * @return {Array} Template entry.
 */
export const buttons = ( items ) => [
	'core/buttons',
	{},
	items.map( ( [ text, url, className ] ) => [
		'core/button',
		{ text, url, className },
	] ),
];
