/**
 * Gallery Grid editor: choose photos from the sidebar or the toolbar, and see the grid as the theme renders it.
 * Until photos are chosen the grid shows sample tiles, and the editor says so.
 */
import { __ } from '@wordpress/i18n';
import {
	BlockControls,
	InspectorControls,
	MediaUpload,
	MediaUploadCheck,
	useBlockProps,
} from '@wordpress/block-editor';
import { Notice, PanelBody, ToolbarButton } from '@wordpress/components';
import { ServerPreview } from '../_shared/server-preview';
import MediaControl from '../_shared/media-control';

export default function Edit( { attributes, setAttributes, name } ) {
	const imageIds = ( attributes.imageIds || [] ).filter( Boolean );
	const blockProps = useBlockProps();
	const setIds = ( ids ) => setAttributes( { imageIds: ids } );

	return (
		<>
			<BlockControls group="other">
				<MediaUploadCheck>
					<MediaUpload
						allowedTypes={ [ 'image' ] }
						multiple="add"
						gallery
						value={ imageIds }
						onSelect={ ( media ) =>
							setIds( media.map( ( m ) => m.id ) )
						}
						render={ ( { open } ) => (
							<ToolbarButton onClick={ open }>
								{ imageIds.length
									? __(
											'Edit photos',
											'cobbleandcandle-core'
										)
									: __(
											'Choose photos',
											'cobbleandcandle-core'
										) }
							</ToolbarButton>
						) }
					/>
				</MediaUploadCheck>
			</BlockControls>
			<InspectorControls>
				<PanelBody title={ __( 'Photos', 'cobbleandcandle-core' ) }>
					<MediaControl
						multiple
						label={ __( 'Photos', 'cobbleandcandle-core' ) }
						help={ __(
							'The filter chips come from each photo’s Gallery category (Media → Gallery categories), and captions from the photo’s caption or alt text.',
							'cobbleandcandle-core'
						) }
						value={ imageIds }
						onChange={ setIds }
					/>
				</PanelBody>
			</InspectorControls>
			<div { ...blockProps }>
				{ ! imageIds.length && (
					<Notice status="info" isDismissible={ false }>
						{ __(
							'Showing sample tiles. Choose photos to replace them.',
							'cobbleandcandle-core'
						) }
					</Notice>
				) }
				<ServerPreview block={ name } attributes={ attributes } />
			</div>
		</>
	);
}
