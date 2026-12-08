/**
 * Journal: the blog index. Categories, sort, search and page numbers swap the posts in place (view.js).
 */
import { registerBlockType } from '@wordpress/blocks';
import metadata from './block.json';
import Edit from './edit';

registerBlockType( metadata.name, {
	edit: Edit,
	// Dynamic: the theme renders it (resources/views/blocks/journal.blade.php).
	save: () => null,
} );
