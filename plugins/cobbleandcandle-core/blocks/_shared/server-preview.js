/**
 * Shared editor helpers for the plugin's React block editors. Bundled into each block's index.js by `@wordpress/scripts`
 * (this folder has no block.json, so it is never registered as a block).
 */
import { Disabled, Placeholder, Spinner } from '@wordpress/components';
import { useSelect } from '@wordpress/data';
import { store as coreStore } from '@wordpress/core-data';
import ServerSideRender from '@wordpress/server-side-render';

/**
 * The post being edited, when it is a real post. In the Site Editor the id is a template id ("theme//single"); the
 * block-renderer route takes an integer post_id, so only real ids are passed.
 *
 * @return {number} Post ID, or 0.
 */
export function useEditedPostId() {
	return useSelect( ( select ) => {
		const id = select( 'core/editor' )?.getCurrentPostId?.();
		return typeof id === 'number' ? id : 0;
	}, [] );
}

/**
 * Published locations (cobble_location), for pickers and empty states.
 *
 * @return {{locations: Array<Object>, hasLocationsResult: boolean, isResolving: boolean}} Locations, whether the
 *         request answered, and whether it is still loading.
 */
export function useLocations() {
	return useSelect( ( select ) => {
		const query = {
			per_page: 20,
			status: 'publish',
			orderby: 'menu_order',
			order: 'asc',
			_fields: 'id,title,slug',
		};
		const core = select( coreStore );
		const records = core.getEntityRecords(
			'postType',
			'cobble_location',
			query
		);
		return {
			locations: records || [],
			// False while loading and when the request failed, so a failed query is not mistaken for a site with none.
			hasLocationsResult: Array.isArray( records ),
			isResolving: core.isResolving( 'getEntityRecords', [
				'postType',
				'cobble_location',
				query,
			] ),
		};
	}, [] );
}

/**
 * Live preview of a dynamic block, rendered by the theme's Blade view on the server. Wrapped in Disabled so links and
 * buttons in the preview do not navigate or steal focus while editing.
 *
 * @param {Object} props            Props.
 * @param {string} props.block      Block name.
 * @param {Object} props.attributes Block attributes.
 * @return {Element} Preview.
 */
export function ServerPreview( { block, attributes } ) {
	const postId = useEditedPostId();
	return (
		<Disabled>
			<ServerSideRender
				block={ block }
				attributes={ attributes }
				urlQueryArgs={ postId ? { post_id: postId } : {} }
				LoadingResponsePlaceholder={ () => (
					<Placeholder>
						<Spinner />
					</Placeholder>
				) }
			/>
		</Disabled>
	);
}
