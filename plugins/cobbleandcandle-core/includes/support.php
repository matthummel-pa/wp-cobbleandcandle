<?php
/**
 * Support tab of Settings → Theme Settings. The left menu lists the guides from the documentation repository
 * (support-docs.php); the right side shows the one you pick, swapped in place without reloading the page. The overview
 * (shown first) is built in, so help is always there even when GitHub cannot be reached.
 *
 * It is a reference tab, not a wizard step: no form, nothing saved, never counted toward setup progress.
 *
 * @package CobbleAndCandleCore
 */

defined( 'ABSPATH' ) || exit;

/**
 * The address support questions go to. Resellers can change it with the filter.
 *
 * @return string
 */
function cobble_support_email() {
	$email = sanitize_email( (string) apply_filters( 'cobble_support_email', 'hello@matthummel.com' ) );
	return is_email( $email ) ? $email : 'hello@matthummel.com';
}

/**
 * The topic open in the Support tab ('' is the overview).
 *
 * @return string
 */
function cobble_support_current_topic() {
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- reading which guide is open, nothing is changed.
	return isset( $_GET['topic'] ) ? sanitize_key( wp_unslash( $_GET['topic'] ) ) : '';
}

/**
 * The built-in overview: how to get help, what to try first, install notes and the system report.
 *
 * @return string HTML.
 */
function cobble_support_overview_html() {
	$email   = cobble_support_email();
	$status  = admin_url( 'tools.php?page=cobble-status' );
	$subject = sprintf(
		/* translators: 1: site name, 2: theme version. */
		__( 'Cobble & Candle support: %1$s (theme %2$s)', 'cobbleandcandle-core' ),
		wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ),
		wp_get_theme( get_template() )->get( 'Version' )
	);
	$mailto = 'mailto:' . $email . '?subject=' . rawurlencode( $subject );

	ob_start();
	?>
	<h3><?php esc_html_e( 'Get help', 'cobbleandcandle-core' ); ?></h3>
	<ul class="cobble-docs-list">
		<li>
			<?php
			printf(
				/* translators: 1: link to the ticket form, 2: support email address as a link. */
				esc_html__( '%1$s, or email %2$s. Updates and support come with an active licence.', 'cobbleandcandle-core' ),
				'<a href="' . esc_url( cobble_setup_url( 'ticket' ) ) . '">' . esc_html__( 'Create a ticket', 'cobbleandcandle-core' ) . '</a>',
				'<a href="' . esc_url( $mailto ) . '">' . esc_html( $email ) . '</a>'
			);
			?>
		</li>
		<li><?php esc_html_e( 'Purchase questions, licences and refunds go through the store where you bought the theme.', 'cobbleandcandle-core' ); ?></li>
		<li>
			<?php
			printf(
				/* translators: %s: security address. */
				esc_html__( 'Found a security problem? Please email %s with “Security” in the subject. Don’t post it publicly.', 'cobbleandcandle-core' ),
				'<a href="' . esc_url( 'mailto:' . $email . '?subject=' . rawurlencode( 'Security' ) ) . '">' . esc_html( $email ) . '</a>'
			);
			?>
		</li>
	</ul>

	<h3><?php esc_html_e( 'Try these first', 'cobbleandcandle-core' ); ?></h3>
	<ol class="cobble-docs-list">
		<li>
			<?php
			printf(
				/* translators: %s: link to the Status page. */
				esc_html__( 'Open %s and fix anything marked Problem or Check. Most issues (emails not arriving, pages not found, wrong times) show up there.', 'cobbleandcandle-core' ),
				'<a href="' . esc_url( $status ) . '">' . esc_html__( 'Tools → Cobble & Candle status', 'cobbleandcandle-core' ) . '</a>'
			);
			?>
		</li>
		<li><?php esc_html_e( 'Click Send a test email to me on that page. If it fails, install an SMTP plugin such as WP Mail SMTP. Guests’ requests are still saved under Messages meanwhile.', 'cobbleandcandle-core' ); ?></li>
		<li><?php esc_html_e( 'If you use a page cache (LiteSpeed, WP Rocket, your host’s cache), purge it.', 'cobbleandcandle-core' ); ?></li>
		<li><?php esc_html_e( 'Check that the theme Cobble & Candle and the plugin Cobble & Candle Core are both active and up to date.', 'cobbleandcandle-core' ); ?></li>
		<li>
			<?php
			printf(
				/* translators: 1: link to Permalinks settings, 2: link to General settings. */
				esc_html__( 'Check that “Post name” is chosen under %1$s and that a city timezone is set under %2$s.', 'cobbleandcandle-core' ),
				'<a href="' . esc_url( admin_url( 'options-permalink.php' ) ) . '">' . esc_html__( 'Settings → Permalinks', 'cobbleandcandle-core' ) . '</a>',
				'<a href="' . esc_url( admin_url( 'options-general.php' ) ) . '">' . esc_html__( 'Settings → General', 'cobbleandcandle-core' ) . '</a>'
			);
			?>
		</li>
	</ol>

	<h3><?php esc_html_e( 'Common questions', 'cobbleandcandle-core' ); ?></h3>
	<ul class="cobble-docs-list">
		<li><?php esc_html_e( 'The Journal page is missing or shows a plain blog list: go to Settings → Reading, choose “A static page”, and pick your Journal page as the Posts page. Import the demo content or create a page called Journal first.', 'cobbleandcandle-core' ); ?></li>
		<li>
			<?php
			printf(
				/* translators: %s: link to the Newsletter tab. */
				esc_html__( 'Newsletter sign-ups do not arrive in Mailchimp: open %s and save again. It checks the API key and audience ID and tells you what Mailchimp says. Constant Contact works through its pasted form code or sign-up page link.', 'cobbleandcandle-core' ),
				'<a href="' . esc_url( cobble_setup_url( 'newsletter' ) ) . '">' . esc_html__( 'Theme Settings: Newsletter', 'cobbleandcandle-core' ) . '</a>'
			);
			?>
		</li>
		<li>
			<?php
			printf(
				/* translators: %s: link to the Social tab. */
				esc_html__( 'A share button or footer icon is missing: pick them under %s. Footer icons show for each profile address you filled in.', 'cobbleandcandle-core' ),
				'<a href="' . esc_url( cobble_setup_url( 'social' ) ) . '">' . esc_html__( 'Theme Settings: Social & sharing', 'cobbleandcandle-core' ) . '</a>'
			);
			?>
		</li>
		<li><?php esc_html_e( 'The edit screen for a dish, event or room looks different from the usual WordPress editor on purpose: it is a plain form with all the details in one place. Menus, sections and categories are in the right-hand column.', 'cobbleandcandle-core' ); ?></li>
		<li><?php esc_html_e( 'The demo content has no photos or has dates in the past: run the demo import again with the update option (wp cobbleandcandle seed --update), or replace it with your own.', 'cobbleandcandle-core' ); ?></li>
	</ul>

	<h3><?php esc_html_e( 'Install and update', 'cobbleandcandle-core' ); ?></h3>
	<ol class="cobble-docs-list">
		<li><?php esc_html_e( 'Requirements: WordPress 6.9 or newer and PHP 8.3 or newer. Ask your host if you are not sure of the PHP version.', 'cobbleandcandle-core' ); ?></li>
		<li><?php esc_html_e( 'Install: Appearance → Themes → Add New → Upload Theme, choose cobbleandcandle.zip, then Install and Activate.', 'cobbleandcandle-core' ); ?></li>
		<li><?php esc_html_e( 'Cobble & Candle Core installs itself the first time you open the dashboard after activating. If your host does not allow that, a notice offers an Install & activate button.', 'cobbleandcandle-core' ); ?></li>
		<li><?php esc_html_e( 'If the upload says 413 Request Entity Too Large, the host’s web server refuses big uploads. Put cobbleandcandle.zip in wp-content/themes with your host’s File Manager or SFTP, extract it there, delete the zip, then activate the theme under Appearance → Themes.', 'cobbleandcandle-core' ); ?></li>
		<li><?php esc_html_e( 'If the upload stops at “Unpacking the package…” with a critical error, PHP ran out of time while copying the theme’s roughly 4,500 files. Install the same way (File Manager or SFTP), or ask your host to raise max_execution_time to 120 seconds or more.', 'cobbleandcandle-core' ); ?></li>
		<li><?php esc_html_e( 'Update: with an active licence, updates are offered under Dashboard → Updates or Appearance → Themes. You can also upload the newer zip the same way and choose Replace current with uploaded. Your content is untouched. Purge your page cache afterwards.', 'cobbleandcandle-core' ); ?></li>
	</ol>

	<h3><?php esc_html_e( 'Good to know', 'cobbleandcandle-core' ); ?></h3>
	<ul class="cobble-docs-list">
		<li><?php esc_html_e( 'Licence: enter the key from your purchase email on the licence screen when you first activate the theme. If a licence expires, your site keeps working; you just stop receiving updates and support.', 'cobbleandcandle-core' ); ?></li>
		<li><?php esc_html_e( 'Backups: the Brand tab can export, import or reset your theme settings. It does not include your pages, posts, locations or media, so keep your usual site backups too.', 'cobbleandcandle-core' ); ?></li>
		<li><?php esc_html_e( 'Bookings are requests you confirm. Cobble & Candle does not take card payments for tables or rooms, and it is not a point-of-sale or online-ordering system: link your ordering page on each location instead.', 'cobbleandcandle-core' ); ?></li>
	</ul>

	<h3><?php esc_html_e( 'Report a bug', 'cobbleandcandle-core' ); ?></h3>
	<p><?php esc_html_e( 'Email what you did, what you expected and what happened (screenshots help), the page address, and the browser or device if it looks wrong. Paste the system report below. It lists versions and settings, never passwords, email addresses or guest details. Please don’t send guest names, emails, phone numbers or passwords.', 'cobbleandcandle-core' ); ?></p>
	<p>
		<label class="screen-reader-text" for="cobble-support-report"><?php esc_html_e( 'System report', 'cobbleandcandle-core' ); ?></label>
		<textarea id="cobble-support-report" class="large-text code" rows="10" readonly onfocus="this.select()"><?php echo esc_textarea( function_exists( 'cobble_status_report' ) ? cobble_status_report() : '' ); ?></textarea>
	</p>
	<p class="description"><?php esc_html_e( 'Click in the box and copy it (Ctrl+C, or Cmd+C on a Mac).', 'cobbleandcandle-core' ); ?></p>
	<p>
		<a class="button button-primary" href="<?php echo esc_url( cobble_setup_url( 'ticket' ) ); ?>"><?php esc_html_e( 'Create a ticket', 'cobbleandcandle-core' ); ?></a>
		<a class="button" href="<?php echo esc_url( $mailto ); ?>"><?php esc_html_e( 'Email support', 'cobbleandcandle-core' ); ?></a>
		<a class="button" href="<?php echo esc_url( $status ); ?>"><?php esc_html_e( 'Open the status page', 'cobbleandcandle-core' ); ?></a>
	</p>
	<?php
	return (string) ob_get_clean();
}

/**
 * What the right-hand pane shows for a topic.
 *
 * @param string $topic Topic slug, '' for the overview.
 * @return array{title: string, html: string, topic: string}
 */
function cobble_support_pane( $topic ) {
	$topic = sanitize_key( $topic );
	if ( '' === $topic ) {
		$intro = '<p class="cobble-docs-lede">' . esc_html__( 'Everything you need to install, set up and get help with Cobble & Candle. The guides in the menu come from the documentation site.', 'cobbleandcandle-core' ) . '</p>';
		return array(
			'title' => __( 'Support', 'cobbleandcandle-core' ),
			'html'  => $intro . cobble_support_overview_html(),
			'topic' => '',
		);
	}

	$page = cobble_docs_page( $topic );
	if ( is_wp_error( $page ) ) {
		$html  = '<div class="notice notice-warning inline"><p>' . esc_html( $page->get_error_message() ) . '</p></div>';
		$html .= '<p><a href="' . esc_url( cobble_support_topic_url() ) . '" class="cobble-docs-internal" data-cobble-topic="">' . esc_html__( 'Back to the support overview', 'cobbleandcandle-core' ) . '</a>';
		$html .= ' · <a href="' . esc_url( cobble_docs_web_url() ) . '" target="_blank" rel="noopener noreferrer">' . esc_html__( 'Open the guides on GitHub', 'cobbleandcandle-core' ) . '<span class="screen-reader-text"> ' . esc_html__( '(opens in a new tab)', 'cobbleandcandle-core' ) . '</span></a></p>';
		return array(
			'title' => __( 'Guide not available', 'cobbleandcandle-core' ),
			'html'  => $html,
			'topic' => $topic,
		);
	}

	$index   = cobble_docs_index();
	$summary = (string) ( $index['topics'][ $topic ]['summary'] ?? '' );
	$html    = '' !== $summary ? '<p class="cobble-docs-lede">' . esc_html( $summary ) . '</p>' : '';
	if ( $page['stale'] ) {
		$html .= '<div class="notice notice-warning inline"><p>' . esc_html__( 'The documentation site could not be reached, so this is the last copy saved on your site.', 'cobbleandcandle-core' ) . '</p></div>';
	}
	$html .= '<div class="cobble-docs-body">' . $page['html'] . '</div>';

	$refresh = wp_nonce_url( admin_url( 'admin-post.php?action=cobble_support_refresh&topic=' . rawurlencode( $topic ) ), 'cobble_support_refresh' );
	$html   .= '<p class="cobble-docs-foot">'
		/* translators: %s: how long ago, such as "2 hours". */
		. esc_html( sprintf( __( 'From the documentation site. Checked %s ago.', 'cobbleandcandle-core' ), human_time_diff( $page['time'] ) ) )
		. ' <a href="' . esc_url( cobble_docs_web_url( $page['file'] ) ) . '" target="_blank" rel="noopener noreferrer">' . esc_html__( 'View on GitHub', 'cobbleandcandle-core' ) . '<span class="screen-reader-text"> ' . esc_html__( '(opens in a new tab)', 'cobbleandcandle-core' ) . '</span></a>'
		. ' · <a href="' . esc_url( $refresh ) . '">' . esc_html__( 'Check for a newer version', 'cobbleandcandle-core' ) . '</a></p>';

	return array(
		'title' => $page['title'],
		'html'  => $html,
		'topic' => $topic,
	);
}

/**
 * The Support tab's right-hand pane.
 *
 * @param string $topic Topic slug, '' for the overview.
 */
function cobble_render_support_tab( $topic = '' ) {
	$pane = cobble_support_pane( $topic );
	?>
	<div class="cobble-support" id="cobble-support-pane" data-topic="<?php echo esc_attr( $pane['topic'] ); ?>">
		<div class="screen-reader-text" role="status" id="cobble-support-status"></div>
		<h2 class="cobble-support-title" id="cobble-support-title" tabindex="-1"><?php echo esc_html( $pane['title'] ); ?></h2>
		<div class="cobble-support-content" id="cobble-support-content"><?php echo $pane['html']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built from escaped text, or run through wp_kses in support-docs.php. ?></div>
	</div>
	<?php
}

/**
 * What the Support toggle shows as "open now".
 *
 * @param string $topic Topic slug, '' for the overview.
 * @return string
 */
function cobble_support_topic_label( $topic ) {
	if ( '' === $topic ) {
		return __( 'Overview', 'cobbleandcandle-core' );
	}
	$topics = cobble_docs_index()['topics'];
	return isset( $topics[ $topic ] ) ? $topics[ $topic ]['title'] : __( 'Guide', 'cobbleandcandle-core' );
}

/**
 * The guides in the Support toggle of the left menu. On the Support tab the list is brought up to date from GitHub if it
 * is due; on other tabs only the saved list is used, so those pages never wait on a network request.
 *
 * @param string $topic Topic open now.
 * @param bool   $fetch Refresh the list if it is due.
 */
function cobble_render_support_topics( $topic, $fetch = true ) {
	$topics = $fetch ? cobble_docs_index()['topics'] : cobble_docs_saved_topics();
	if ( ! $topics ) {
		if ( $fetch && cobble_docs_enabled() ) {
			echo '<p class="cobble-nav-note">' . esc_html__( 'The guides could not be loaded right now. The overview still works.', 'cobbleandcandle-core' ) . '</p>';
		}
		return;
	}
	echo '<p class="cobble-nav-sub" id="cobble-nav-guides">' . esc_html__( 'Guides', 'cobbleandcandle-core' ) . '</p>';
	echo '<ul class="cobble-nav-topics" role="list" aria-labelledby="cobble-nav-guides">';
	foreach ( $topics as $slug => $item ) {
		printf(
			'<li><a href="%1$s" data-cobble-topic="%2$s"%3$s>%4$s</a></li>',
			esc_url( cobble_support_topic_url( $slug ) ),
			esc_attr( $slug ),
			$slug === $topic ? ' aria-current="page"' : '',
			esc_html( $item['title'] )
		);
	}
	echo '</ul>';
}

/**
 * Load a topic without reloading the page.
 */
function cobble_ajax_support_topic() {
	check_ajax_referer( 'cobble_support', 'nonce' );
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_send_json_error( array( 'message' => __( 'You are not allowed to do that.', 'cobbleandcandle-core' ) ), 403 );
	}
	$topic = isset( $_POST['topic'] ) ? sanitize_key( wp_unslash( $_POST['topic'] ) ) : '';
	$pane  = cobble_support_pane( $topic );
	wp_send_json_success(
		array(
			'title' => $pane['title'],
			'html'  => $pane['html'],
			'topic' => $pane['topic'],
			'url'   => cobble_support_topic_url( $pane['topic'] ),
		)
	);
}
add_action( 'wp_ajax_cobble_support_topic', 'cobble_ajax_support_topic' );

/**
 * "Check for a newer version": fetch the guide list and the guides again.
 */
function cobble_support_refresh() {
	check_admin_referer( 'cobble_support_refresh' );
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'You are not allowed to do that.', 'cobbleandcandle-core' ), '', array( 'response' => 403 ) );
	}
	$topic = isset( $_GET['topic'] ) ? sanitize_key( wp_unslash( $_GET['topic'] ) ) : '';
	delete_transient( 'cobble_docs_backoff' ); // The owner asked for a fresh look: try even if a request failed a moment ago.
	$fresh = cobble_docs_index( true );
	if ( $fresh['topics'] && ! $fresh['stale'] ) {
		cobble_docs_pages_forget(); // Keep the new guide list; guides are fetched again as they are opened.
		$notice = 'docs-refreshed';
	} else {
		$notice = 'docs-failed'; // Keep the saved copies: they are better than nothing.
	}
	wp_safe_redirect( add_query_arg( 'notice', $notice, cobble_support_topic_url( $topic ) ) );
	exit;
}
add_action( 'admin_post_cobble_support_refresh', 'cobble_support_refresh' );

/**
 * Script for switching guides in place (only on the Support tab).
 *
 * @param string $hook Current admin page hook.
 */
function cobble_support_enqueue( $hook ) {
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- reading which tab is open, nothing is changed.
	if ( 'settings_page_cobble-setup' !== $hook || ! isset( $_GET['step'] ) || 'support' !== sanitize_key( wp_unslash( $_GET['step'] ) ) ) {
		return;
	}
	wp_enqueue_script( 'cobble-support', COBBLE_CORE_URL . 'assets/support.js', array(), COBBLE_CORE_VERSION, true );
	wp_localize_script(
		'cobble-support',
		'cobbleSupport',
		array(
			'ajaxUrl'  => admin_url( 'admin-ajax.php' ),
			'nonce'    => wp_create_nonce( 'cobble_support' ),
			'loading'  => __( 'Loading…', 'cobbleandcandle-core' ),
			'overview' => __( 'Overview', 'cobbleandcandle-core' ),
		)
	);
}
add_action( 'admin_enqueue_scripts', 'cobble_support_enqueue' );

/**
 * The browser tab title names the open tab (and the open guide): "Look ‹ Theme Settings ‹ Site — WordPress". Without
 * this every tab and every guide is just "Theme Settings", which makes History and Back useless and fails WCAG 2.4.2.
 *
 * @param string $admin_title The title WordPress built.
 * @return string
 */
function cobble_support_admin_title( $admin_title ) {
	global $plugin_page;
	if ( 'cobble-setup' !== $plugin_page ) {
		return $admin_title;
	}
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- reading which tab is open, nothing is changed.
	$step  = isset( $_GET['step'] ) ? sanitize_key( wp_unslash( $_GET['step'] ) ) : 'brand';
	$steps = cobble_setup_steps();
	if ( 'ticket' === $step ) {
		$label = __( 'Create a ticket', 'cobbleandcandle-core' );
	} elseif ( 'support' === $step ) {
		$topic  = cobble_support_current_topic();
		$topics = '' === $topic ? array() : cobble_docs_saved_topics(); // No request: the saved list only.
		$label  = isset( $topics[ $topic ] ) ? $topics[ $topic ]['title'] : __( 'Support', 'cobbleandcandle-core' );
	} else {
		$label = $steps[ $step ] ?? reset( $steps );
	}
	return $label . ' ‹ ' . $admin_title;
}
add_filter( 'admin_title', 'cobble_support_admin_title' );
