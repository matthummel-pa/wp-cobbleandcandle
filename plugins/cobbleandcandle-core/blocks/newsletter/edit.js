/**
 * Newsletter editor: a live server preview, and a link to Theme Settings, where the form's text, fields and service
 * are set (the block has no settings of its own).
 */
import { __ } from '@wordpress/i18n';
import { InspectorControls, useBlockProps } from '@wordpress/block-editor';
import { Button, PanelBody } from '@wordpress/components';
import { ServerPreview } from '../_shared/server-preview';

export default function Edit( { attributes, name } ) {
	const blockProps = useBlockProps();
	const canvas = <ServerPreview block={ name } attributes={ attributes } />;

	return (
		<>
			<InspectorControls>
				<PanelBody title={ __( 'Settings', 'cobbleandcandle-core' ) }>
					<p>
						{ __(
							'The heading, fields and where sign-ups go are set in Settings → Theme Settings → Newsletter.',
							'cobbleandcandle-core'
						) }
					</p>
					<Button
						variant="secondary"
						href="options-general.php?page=cobble-setup&step=newsletter"
						target="_blank"
					>
						{ __( 'Open Theme Settings', 'cobbleandcandle-core' ) }
					</Button>
				</PanelBody>
			</InspectorControls>
			<div { ...blockProps }>{ canvas }</div>
		</>
	);
}
