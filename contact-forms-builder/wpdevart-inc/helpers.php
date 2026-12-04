<?php
/**
 * Security and utility helpers used by the admin pages, the AJAX handlers
 * and the front-end templates.
 *
 * @package WpDevArt Contact Forms
 * @since   2.2.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * How long a math captcha challenge stays valid, in seconds.
 */
if ( ! defined( 'WPDA_FORM_CAPTCHA_TTL' ) ) {
	define( 'WPDA_FORM_CAPTCHA_TTL', 6 * HOUR_IN_SECONDS );
}

/**
 * Whether one of the wpdevart themes (which add their own admin menu) is active.
 *
 * The raw "Name" header is used on purpose: comparing the WP_Theme object with a
 * string translates the theme name, which loads the theme's text domain too early
 * and triggers the "_load_textdomain_just_in_time was called incorrectly" notice.
 *
 * @return bool
 */
function wpda_form_is_wpdevart_theme() {
	static $is_wpdevart = null;
	if ( null === $is_wpdevart ) {
		$theme_name  = (string) wp_get_theme()->get( 'Name' );
		$is_wpdevart = in_array( $theme_name, array( 'wpdevart', 'wpdevart Child', 'wpdevart Theme', 'wpdevart Child Theme' ), true );
	}
	return $is_wpdevart;
}

/**
 * Reads a value from the form parameters (decoded JSON) without notices.
 *
 * @param array  $params  Form parameters.
 * @param string $key     Parameter name.
 * @param mixed  $default Default value.
 * @return mixed
 */
function wpda_form_param( $params, $key, $default = '' ) {
	if ( is_array( $params ) && isset( $params[ $key ] ) && is_scalar( $params[ $key ] ) ) {
		return $params[ $key ];
	}
	return $default;
}

/**
 * Plain text version of a form parameter (slashes, tags and entities removed).
 *
 * @param array  $params  Form parameters.
 * @param string $key     Parameter name.
 * @param string $default Default value.
 * @return string
 */
function wpda_form_param_text( $params, $key, $default = '' ) {
	$value = (string) wpda_form_param( $params, $key, '' );
	$value = trim( wp_strip_all_tags( html_entity_decode( wp_unslash( $value ), ENT_QUOTES, 'UTF-8' ) ) );
	return ( '' === $value ) ? $default : $value;
}

/**
 * Plain text version of a label stored in the database.
 *
 * @param string $label Stored label.
 * @return string
 */
function wpda_form_plain_label( $label ) {
	return trim( wp_strip_all_tags( html_entity_decode( wp_unslash( (string) $label ), ENT_QUOTES, 'UTF-8' ) ) );
}

/**
 * Allowed HTML for labels, headings and messages shown on the front end.
 *
 * @return array
 */
function wpda_form_allowed_label_html() {
	return array(
		'span'   => array( 'class' => array() ),
		'br'     => array(),
		'strong' => array( 'class' => array() ),
		'b'      => array( 'class' => array() ),
		'i'      => array( 'class' => array() ),
		'h1'     => array( 'class' => array() ),
		'h2'     => array( 'class' => array() ),
		'h3'     => array( 'class' => array() ),
		'h4'     => array( 'class' => array() ),
		'h5'     => array( 'class' => array() ),
		'h6'     => array( 'class' => array() ),
	);
}

/**
 * Label stored in the database, with only a few formatting tags allowed.
 *
 * @param string $label Stored label.
 * @return string Safe HTML.
 */
function wpda_form_label_html( $label ) {
	return wp_kses( wp_unslash( (string) $label ), wpda_form_allowed_label_html() );
}

/* ------------------------------------------------------------------------
 * Attachments
 * --------------------------------------------------------------------- */

/**
 * Path and URL of the folder that stores files uploaded through the forms.
 *
 * @return array { path, url }
 */
function wpda_form_attachments_location() {
	$uploads = wp_upload_dir( null, false );
	return array(
		'path' => untrailingslashit( wp_normalize_path( $uploads['basedir'] ) ) . wpda_form_uploads_dir(),
		'url'  => untrailingslashit( $uploads['baseurl'] ) . wpda_form_uploads_dir(),
	);
}

/**
 * Turns the URL of an uploaded attachment into its file path.
 *
 * Only files that really are inside the attachments folder are returned, so a
 * value that was tampered with can never point to another file of the site.
 *
 * @param string $url Attachment URL as stored in the submissions table.
 * @return string|false Absolute file path, or false.
 */
function wpda_form_attachment_path_from_url( $url ) {
	if ( ! is_string( $url ) ) {
		return false;
	}
	$url = trim( $url );
	if ( '' === $url || false !== strpos( $url, "\0" ) ) {
		return false;
	}

	$location = wpda_form_attachments_location();
	$base_url = trailingslashit( preg_replace( '#^https?:#i', '', $location['url'] ) );
	$file_url = preg_replace( '#^https?:#i', '', $url );
	$file_url = preg_replace( '/[?#].*$/', '', $file_url );

	if ( 0 !== strpos( $file_url, $base_url ) ) {
		return false;
	}

	$relative = rawurldecode( substr( $file_url, strlen( $base_url ) ) );
	if ( '' === $relative || false !== strpos( $relative, "\0" ) ) {
		return false;
	}

	$dir  = realpath( $location['path'] );
	$file = realpath( $location['path'] . '/' . $relative );
	if ( false === $dir || false === $file || ! is_file( $file ) ) {
		return false;
	}

	$dir  = trailingslashit( wp_normalize_path( $dir ) );
	$file = wp_normalize_path( $file );
	if ( 0 !== strpos( $file, $dir ) ) {
		return false;
	}

	$name = strtolower( basename( $file ) );
	if ( in_array( $name, array( 'index.html', 'index.php', '.htaccess' ), true ) ) {
		return false;
	}

	return $file;
}

/**
 * Deletes an uploaded attachment, but only if it is inside the attachments folder.
 *
 * @param string $url Attachment URL.
 * @return bool True if a file was deleted.
 */
function wpda_form_delete_attachment( $url ) {
	$file = wpda_form_attachment_path_from_url( $url );
	if ( ! $file ) {
		return false;
	}
	wp_delete_file( $file );
	return ! file_exists( $file );
}

/**
 * Deletes the attachments that belong to the given submissions.
 *
 * @param int[] $submit_time_ids IDs from the submit_time table.
 * @return void
 */
function wpda_form_delete_submission_attachments( $submit_time_ids ) {
	global $wpdb, $wpda_form_table;

	$ids = array_values( array_filter( array_map( 'absint', (array) $submit_time_ids ) ) );
	if ( empty( $ids ) ) {
		return;
	}
	$placeholders = implode( ',', array_fill( 0, count( $ids ), '%d' ) );
	// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom tables; the placeholders are built above.
	$values = $wpdb->get_col( $wpdb->prepare( "SELECT s.field_value FROM {$wpdb->wpda_form_submissions} s INNER JOIN {$wpdb->wpda_form_fields} f ON f.id = s.fk_field_id WHERE f.fieldtype = 'file' AND s.fk_submit_time_id IN ($placeholders)", $ids ) );
	foreach ( (array) $values as $value ) {
		wpda_form_delete_attachment( $value );
	}
}

/**
 * Deletes every attachment of a form, or of one field of a form.
 *
 * @param int $form_id  Form ID.
 * @param int $field_id Optional field ID.
 * @return void
 */
function wpda_form_delete_form_attachments( $form_id, $field_id = 0 ) {
	global $wpdb, $wpda_form_table;

	$form_id  = absint( $form_id );
	$field_id = absint( $field_id );
	if ( ! $form_id && ! $field_id ) {
		return;
	}
	if ( $field_id ) {
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom table.
		$values = $wpdb->get_col( $wpdb->prepare( "SELECT s.field_value FROM {$wpdb->wpda_form_submissions} s INNER JOIN {$wpdb->wpda_form_fields} f ON f.id = s.fk_field_id WHERE f.fieldtype = 'file' AND f.id = %d", $field_id ) );
	} else {
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom table.
		$values = $wpdb->get_col( $wpdb->prepare( "SELECT s.field_value FROM {$wpdb->wpda_form_submissions} s INNER JOIN {$wpdb->wpda_form_fields} f ON f.id = s.fk_field_id WHERE f.fieldtype = 'file' AND f.fk_form_id = %d", $form_id ) );
	}
	foreach ( (array) $values as $value ) {
		wpda_form_delete_attachment( $value );
	}
}

/* ------------------------------------------------------------------------
 * Math captcha (verified on the server)
 * --------------------------------------------------------------------- */

/**
 * Signature of a captcha challenge.
 *
 * @param string $kind     "token" for the challenge itself, "answer" for the answer.
 * @param int    $form_id  Form ID.
 * @param int    $field_id Captcha field ID.
 * @param string $expires  Expiry timestamp.
 * @param string $salt     Random string.
 * @param int    $answer   Answer (only for "answer").
 * @return string
 */
function wpda_form_captcha_sign( $kind, $form_id, $field_id, $expires, $salt, $answer = 0 ) {
	$data = $kind . '|' . absint( $form_id ) . '|' . absint( $field_id ) . '|' . $expires . '|' . $salt . '|' . (int) $answer;
	return hash_hmac( 'sha256', $data, wp_salt( 'nonce' ) . 'wpda_form_captcha' );
}

/**
 * Creates a new math challenge. The answer is never sent to the browser.
 *
 * @param int $form_id  Form ID.
 * @param int $field_id Captcha field ID.
 * @return array { question, token }
 */
function wpda_form_captcha_create( $form_id, $field_id ) {
	$num1    = wp_rand( 1, 10 );
	$num2    = wp_rand( 2, 10 );
	$expires = (string) ( time() + WPDA_FORM_CAPTCHA_TTL );
	$salt    = wp_generate_password( 12, false, false );
	$token   = $expires . '.' . $salt
		. '.' . wpda_form_captcha_sign( 'token', $form_id, $field_id, $expires, $salt )
		. '.' . wpda_form_captcha_sign( 'answer', $form_id, $field_id, $expires, $salt, $num1 + $num2 );

	return array(
		'question' => $num1 . ' + ' . $num2 . ' = ?',
		'token'    => $token,
	);
}

/**
 * Checks the answer to a math challenge. Each challenge can be used only once.
 *
 * @param int    $form_id  Form ID.
 * @param int    $field_id Captcha field ID.
 * @param mixed  $answer   Answer typed by the visitor.
 * @param mixed  $token    Token that came with the challenge.
 * @return bool
 */
function wpda_form_captcha_verify( $form_id, $field_id, $answer, $token ) {
	if ( ! is_string( $token ) || ! is_scalar( $answer ) ) {
		return false;
	}
	$parts = explode( '.', $token );
	if ( 4 !== count( $parts ) ) {
		return false;
	}
	list( $expires, $salt, $token_sig, $answer_sig ) = $parts;

	if ( ! preg_match( '/^\d{1,12}$/', $expires ) || (int) $expires < time() || ! preg_match( '/^[A-Za-z0-9]{12}$/', $salt ) ) {
		return false;
	}
	// The challenge must have been created by this site for this field.
	if ( ! hash_equals( wpda_form_captcha_sign( 'token', $form_id, $field_id, $expires, $salt ), $token_sig ) ) {
		return false;
	}

	// One attempt per challenge: a used challenge is remembered until it expires.
	$used_key = 'wpda_form_cap_' . md5( $token_sig );
	if ( get_transient( $used_key ) ) {
		return false;
	}
	set_transient( $used_key, 1, max( MINUTE_IN_SECONDS, (int) $expires - time() ) );

	$answer = trim( (string) $answer );
	if ( ! preg_match( '/^\d{1,3}$/', $answer ) ) {
		return false;
	}
	return hash_equals( wpda_form_captcha_sign( 'answer', $form_id, $field_id, $expires, $salt, (int) $answer ), $answer_sig );
}

/* ------------------------------------------------------------------------
 * Access checks for the [wpdevart_forms] and [wpdevart_forms_submissions]
 * shortcodes.
 * --------------------------------------------------------------------- */

/**
 * Checks the status/role/author attributes of a shortcode for the current user.
 *
 * @param array  $atts Shortcode attributes.
 * @param string $what "form" or "submissions" (only used in messages).
 * @return string Empty string when the user may see the content, otherwise a message.
 */
function wpda_form_access_error( $atts, $what = 'form' ) {
	$noun   = ( 'submissions' === $what ) ? 'these form submissions' : 'this form';
	$status = isset( $atts['status'] ) ? strtolower( trim( (string) $atts['status'] ) ) : 'public';

	if ( 'private' !== $status ) {
		return '';
	}
	if ( ! is_user_logged_in() ) {
		return 'You must be logged in to view ' . $noun . '.';
	}

	$role   = isset( $atts['role'] ) ? trim( (string) $atts['role'] ) : '';
	$author = isset( $atts['author'] ) ? trim( (string) $atts['author'] ) : '';
	if ( '' === $role && '' === $author ) {
		return 'Specify user role or author e.g [wpdevart_forms id=1 status="private" role="administrator"]';
	}

	$allowed = false;
	if ( '' !== $role && wpda_form_cur_user_role_allowed( strtolower( $role ) ) ) {
		$allowed = true;
	}
	if ( '' !== $author && wpda_form_cur_author_allowed( $author ) ) {
		$allowed = true;
	}
	return $allowed ? '' : 'You do not have permission to view ' . $noun . '.';
}

/**
 * Whether the [wpdevart_forms_submissions] shortcode was placed by a trusted user.
 *
 * The shortcode prints visitors' personal data. A contributor or author could put it
 * in a draft and read every submission in the preview, so the list is only shown in
 * content whose author may edit other people's posts (editors and administrators),
 * and in widgets, which only administrators can change.
 *
 * @return bool
 */
function wpda_form_submissions_placement_allowed() {
	if ( doing_filter( 'widget_text' ) || doing_filter( 'widget_text_content' ) || doing_filter( 'widget_block_content' ) ) {
		return true;
	}
	$post = get_post();
	if ( ! $post ) {
		return true;
	}
	$author_id = (int) $post->post_author;
	return user_can( $author_id, 'edit_others_posts' ) || user_can( $author_id, 'manage_options' );
}

/* ------------------------------------------------------------------------
 * CSS values from the styling options
 * --------------------------------------------------------------------- */

/**
 * Keeps only characters that are valid in the CSS values the styling tab produces
 * (colors, sizes, font names), so an option value can never leave its declaration.
 *
 * @param mixed $value Raw option value.
 * @return string
 */
function wpda_form_css_value( $value ) {
	if ( ! is_scalar( $value ) ) {
		return '';
	}
	$value = preg_replace( '/[^a-zA-Z0-9_#%(),.\s\-"\'!]/', '', (string) $value );
	if ( preg_match( '/(url|expression|import|javascript)\s*[\(:]/i', $value ) ) {
		return '';
	}
	return trim( $value );
}

/**
 * Sanitizes every value of a style array (one form's styling options).
 *
 * @param array $style Styling options.
 * @return array
 */
function wpda_form_sanitize_style_array( $style ) {
	$clean = array();
	if ( ! is_array( $style ) ) {
		return $clean;
	}
	foreach ( $style as $key => $value ) {
		$key = sanitize_key( $key );
		if ( '' === $key || is_array( $value ) || is_object( $value ) ) {
			continue;
		}
		$clean[ $key ] = wpda_form_css_value( wp_unslash( $value ) );
	}
	return $clean;
}

/* ------------------------------------------------------------------------
 * E-mail helpers
 * --------------------------------------------------------------------- */

/**
 * Removes characters that are not allowed in an e-mail header value.
 *
 * @param string $text Text.
 * @return string
 */
function wpda_form_header_text( $text ) {
	$text = wp_specialchars_decode( wp_strip_all_tags( (string) $text ), ENT_QUOTES );
	$text = str_replace( array( "\r", "\n", "\t", '"', '<', '>' ), ' ', $text );
	return trim( preg_replace( '/\s+/', ' ', $text ) );
}

/**
 * Default sender address of the site: no-reply@ + the site's domain.
 *
 * @return string
 */
function wpda_form_default_from_email() {
	$host = wp_parse_url( home_url(), PHP_URL_HOST );
	$host = is_string( $host ) ? strtolower( $host ) : '';
	if ( 0 === strpos( $host, 'www.' ) ) {
		$host = substr( $host, 4 );
	}
	if ( '' === $host ) {
		$host = 'localhost';
	}
	return 'no-reply@' . $host;
}

/**
 * Sender of the e-mails sent by a form: always an address of the site.
 *
 * The address set in the form settings is used when it is valid, then the SMTP
 * user name when it is an e-mail address, then no-reply@ + the site's domain.
 * The visitor's address is used as Reply-To instead (see wpda_form_email_submit()).
 *
 * @param array $params Form parameters.
 * @return array { email, name }
 */
function wpda_form_mail_sender( $params ) {
	$email = sanitize_email( wpda_form_param_text( $params, 'email_from_email' ) );
	if ( ! is_email( $email ) ) {
		$email     = '';
		$smtp_user = sanitize_email( wpda_form_param_text( $params, 'smtp_username' ) );
		if ( 'none' !== wpda_form_param_text( $params, 'smtp_auth_method', 'none' ) && is_email( $smtp_user ) ) {
			$email = $smtp_user;
		}
	}
	if ( '' === $email ) {
		$email = wpda_form_default_from_email();
	}

	$name = wpda_form_header_text( wpda_form_param_text( $params, 'email_from_name' ) );
	if ( '' === $name ) {
		$name = wpda_form_header_text( get_bloginfo( 'name' ) );
	}
	if ( '' === $name ) {
		$name = $email;
	}

	return array(
		'email' => $email,
		'name'  => $name,
	);
}

/**
 * Valid recipient addresses from a comma separated list.
 *
 * @param string $list Addresses.
 * @return string[]
 */
function wpda_form_parse_recipients( $list ) {
	$emails = array();
	foreach ( explode( ',', (string) $list ) as $email ) {
		$email = sanitize_email( trim( $email ) );
		if ( is_email( $email ) ) {
			$emails[] = $email;
		}
	}
	return array_values( array_unique( $emails ) );
}
