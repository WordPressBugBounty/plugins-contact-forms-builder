<?php
/**
 * AJAX handlers: deleting forms, fields, sub-fields and submissions (admin),
 * submitting front-end forms and refreshing the math captcha (public).
 *
 * The action name "get_post_information" is kept for the front-end form so that
 * pages cached before the update keep sending their forms.
 *
 * @package wpdevart Forms
 * @since   1.0
 */

if ( ! defined( 'ABSPATH' ) ) exit;

add_action( 'wp_ajax_get_post_information', 'wpda_form_ajax_get_post_information' );
add_action( 'wp_ajax_nopriv_get_post_information', 'wpda_form_ajax_get_post_information' );

add_action( 'wp_ajax_wpda_form_captcha', 'wpda_form_ajax_captcha' );
add_action( 'wp_ajax_nopriv_wpda_form_captcha', 'wpda_form_ajax_captcha' );

/**
 * Verifies a nonce sent in the request.
 *
 * @param string $field  Request field that holds the nonce.
 * @param string $action Nonce action.
 * @return bool
 */
function wpda_form_ajax_nonce_ok( $field, $action ) {
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- This function is the nonce check.
	return isset( $_REQUEST[ $field ] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_REQUEST[ $field ] ) ), $action );
}

/**
 * Integer value from the request.
 *
 * @param string $key Field name.
 * @return int
 */
function wpda_form_ajax_int( $key ) {
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Callers verify the nonce first.
	return isset( $_REQUEST[ $key ] ) ? absint( $_REQUEST[ $key ] ) : 0;
}

/**
 * Main AJAX handler.
 *
 * @return void
 */
function wpda_form_ajax_get_post_information() {
	global $wpdb;
	global $wpda_form_table;

	// phpcs:disable WordPress.Security.NonceVerification.Recommended, WordPress.Security.NonceVerification.Missing -- Every admin action below checks a nonce; the public form submission cannot use one (see frontend/email-submits.php).

	// Delete a form (InnoDB foreign keys delete its fields, sub-fields and submissions).
	if ( isset( $_REQUEST['delForm'] ) ) {
		if ( ! current_user_can( 'manage_options' ) || ! wpda_form_ajax_nonce_ok( 'wpdevart_form_list_actions_nonce_name', 'wpdevart_form_list_actions_nonce_value' ) ) {
			wp_die( '-1', 403 );
		}
		$form_id = wpda_form_ajax_int( 'formId' );
		if ( $form_id ) {
			wpda_form_delete_form_attachments( $form_id );
			$wpdb->delete( $wpda_form_table['wpdevart_forms'], array( 'id' => $form_id ), array( '%d' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery

			$wpda_form_styles = get_option( 'wpdevart_forms_style' );
			if ( is_array( $wpda_form_styles ) && array_key_exists( $form_id, $wpda_form_styles ) ) {
				unset( $wpda_form_styles[ $form_id ] );
				if ( count( $wpda_form_styles ) >= 1 ) {
					update_option( 'wpdevart_forms_style', $wpda_form_styles );
				} else {
					delete_option( 'wpdevart_forms_style' );
				}
			}
		}
		wp_die();
	}

	// Delete a field of a form.
	if ( isset( $_REQUEST['deleteMainField'] ) ) {
		if ( ! current_user_can( 'manage_options' ) || ! wpda_form_ajax_nonce_ok( 'wpdevart_form_add_edit_new_nonce_name', 'wpdevart_form_add_edit_new_nonce_value' ) ) {
			wp_die( '-1', 403 );
		}
		$field_id = wpda_form_ajax_int( 'fieldId' );
		if ( $field_id ) {
			wpda_form_delete_form_attachments( 0, $field_id );
			$wpdb->delete( $wpda_form_table['fields'], array( 'id' => $field_id ), array( '%d' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
		}
		wp_die();
	}

	// Delete the three sub-fields of a Google map field (premium field type).
	if ( isset( $_REQUEST['delGMSubFields'] ) ) {
		if ( ! current_user_can( 'manage_options' ) || ! wpda_form_ajax_nonce_ok( 'wpdevart_form_add_edit_new_nonce_name', 'wpdevart_form_add_edit_new_nonce_value' ) ) {
			wp_die( '-1', 403 );
		}
		$subfield_id = wpda_form_ajax_int( 'fieldId' );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom table.
		$parent_id = $subfield_id ? (int) $wpdb->get_var( $wpdb->prepare( "SELECT fk_field_id FROM {$wpdb->wpda_form_subfields} WHERE id = %d", $subfield_id ) ) : 0;
		if ( $parent_id ) {
			foreach ( array( $subfield_id, $subfield_id - 1, $subfield_id - 2 ) as $id ) {
				$wpdb->delete( $wpda_form_table['subfields'], array( 'id' => $id, 'fk_field_id' => $parent_id ), array( '%d', '%d' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
			}
		}
		wp_die();
	}

	// Delete a sub-field (radio button, check box or list option).
	if ( isset( $_REQUEST['deleteSubField'] ) ) {
		if ( ! current_user_can( 'manage_options' ) || ! wpda_form_ajax_nonce_ok( 'wpdevart_form_add_edit_new_nonce_name', 'wpdevart_form_add_edit_new_nonce_value' ) ) {
			wp_die( '-1', 403 );
		}
		$subfield_id = wpda_form_ajax_int( 'subfield_id' );
		if ( $subfield_id ) {
			$wpdb->delete( $wpda_form_table['subfields'], array( 'id' => $subfield_id ), array( '%d' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
		}
		wp_die();
	}

	// Delete one submission: from the admin submissions page, or from a front-end
	// submissions list where the current user is allowed to edit (see form-submissions-template.php).
	if ( isset( $_POST['delSubmitedFormRecord'] ) ) {
		$record_id = wpda_form_ajax_int( 'submitedFormRecordId' );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom table.
		$form_id = $record_id ? (int) $wpdb->get_var( $wpdb->prepare( "SELECT fk_form_id FROM {$wpdb->wpda_form_submit_time} WHERE id = %d", $record_id ) ) : 0;

		$allowed = false;
		if ( current_user_can( 'manage_options' ) && wpda_form_ajax_nonce_ok( 'wpdevart_form_submision_update_name', 'wpdevart_form_submision_update' ) ) {
			$allowed = true;
		} elseif ( $form_id && is_user_logged_in() && wpda_form_ajax_nonce_ok( 'wpda_frontend_nonce', 'wpda_form_frontend_edit_' . $form_id ) ) {
			$allowed = true;
		}
		if ( ! $allowed ) {
			wp_die( '-1', 403 );
		}
		if ( ! $form_id ) {
			echo 'Error: the record does not exist.';
			wp_die();
		}

		wpda_form_delete_submission_attachments( array( $record_id ) );
		$deleted = $wpdb->delete( $wpda_form_table['submit_time'], array( 'id' => $record_id ), array( '%d' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
		echo ( 1 === (int) $deleted ) ? '1' : 'Error: the record could not be deleted.';
		wp_die();
	}

	// Delete all submissions of a form.
	if ( isset( $_POST['delAllSubmissions'] ) ) {
		if ( ! current_user_can( 'manage_options' ) || ! wpda_form_ajax_nonce_ok( 'wpdevart_form_submision_update_name', 'wpdevart_form_submision_update' ) ) {
			wp_die( '-1', 403 );
		}
		$form_id = wpda_form_ajax_int( 'formId' );
		$deleted = 0;
		if ( $form_id ) {
			wpda_form_delete_form_attachments( $form_id );
			$deleted = $wpdb->delete( $wpda_form_table['submit_time'], array( 'fk_form_id' => $form_id ), array( '%d' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
		}
		echo (int) $deleted;
		wp_die();
	}

	// Front-end form sent with AJAX.
	if ( isset( $_POST['process_ajax'] ) ) {
		$atts = array();
		if ( isset( $_POST['atts'] ) && is_string( $_POST['atts'] ) ) {
			// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Decoded JSON; only the form ID is used, as an integer.
			$decoded = json_decode( wp_unslash( $_POST['atts'] ), true );
			if ( is_array( $decoded ) && isset( $decoded['id'] ) && is_scalar( $decoded['id'] ) ) {
				$atts['id'] = absint( $decoded['id'] );
			}
		}
		if ( empty( $atts['id'] ) && isset( $_POST['form_id'] ) ) {
			$atts['id'] = absint( $_POST['form_id'] );
		}

		$result = wpda_form_email_submit( $atts, true );
		echo wp_kses_post( $result['html'] );
		wp_die();
	}

	// phpcs:enable WordPress.Security.NonceVerification.Recommended, WordPress.Security.NonceVerification.Missing

	wp_die( '0' );
}

/**
 * Returns new math captcha challenges for a form.
 *
 * The front-end script calls this when a page is loaded, so that every visitor
 * gets their own challenge even when the page itself comes from a cache.
 *
 * @return void
 */
function wpda_form_ajax_captcha() {
	global $wpdb;
	global $wpda_form_table;

	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Public, read-only request (a nonce would expire on cached pages).
	$form_id = isset( $_REQUEST['form_id'] ) ? absint( $_REQUEST['form_id'] ) : 0;
	if ( ! $form_id ) {
		wp_send_json_error();
	}

	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom table.
	$field_ids  = $wpdb->get_col( $wpdb->prepare( "SELECT id FROM {$wpdb->wpda_form_fields} WHERE fk_form_id = %d AND fieldtype = 'recaptcha' AND position < 9999", $form_id ) );
	$challenges = array();
	foreach ( (array) $field_ids as $field_id ) {
		$challenges[ (int) $field_id ] = wpda_form_captcha_create( $form_id, (int) $field_id );
	}

	nocache_headers();
	wp_send_json_success( $challenges );
}
