<?php
/**
 * Saving forms from the "Add New" and "Edit" admin pages.
 *
 * @package WpDevArt Contact Forms
 * @since   2.2.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// phpcs:disable WordPress.Security.NonceVerification.Missing -- These functions are only called after the nonce was verified.

/**
 * Field types a form can contain.
 *
 * @return string[]
 */
function wpda_form_allowed_field_types() {
	return array( 'text', 'email', 'url', 'number', 'tel', 'date', 'file', 'password', 'textarea', 'radio', 'checkbox', 'options_list', 'heading', 'separator', 'recaptcha', 'googlemap', 'googlerecaptcha' );
}

/**
 * A field type from the request, limited to the known types.
 *
 * @param mixed  $value   Posted value.
 * @param string $default Default type.
 * @return string
 */
function wpda_form_sanitize_field_type( $value, $default = 'text' ) {
	$value = is_scalar( $value ) ? sanitize_key( wp_unslash( $value ) ) : '';
	return in_array( $value, wpda_form_allowed_field_types(), true ) ? $value : $default;
}

/**
 * Text value from $_POST.
 *
 * @param string $key     Field name.
 * @param string $default Default value.
 * @return string
 */
function wpda_form_request_text( $key, $default = '' ) {
	if ( ! isset( $_POST[ $key ] ) || ! is_scalar( $_POST[ $key ] ) ) {
		return $default;
	}
	return sanitize_text_field( wp_unslash( $_POST[ $key ] ) );
}

/**
 * Form settings from the request.
 *
 * @param string $form_name Form name (used in default texts).
 * @param array  $existing  Current settings of the form; settings that are not
 *                          edited here (for example premium settings) are kept.
 * @param bool   $is_new    Whether the form is being created.
 * @return array
 */
function wpda_form_params_from_request( $form_name, $existing = array(), $is_new = false ) {
	$params = is_array( $existing ) ? $existing : array();

	$email_receiver = wpda_form_request_text( 'email_receiver' );
	if ( '' === $email_receiver ) {
		$email_receiver = get_option( 'admin_email' );
	}

	$email_subject = wpda_form_request_text( 'email_subject' );
	$bottom_msg    = wpda_form_request_text( 'email_body_bottom_msg' );
	$success_msg   = wpda_form_request_text( 'success_msg' );
	$failure_msg   = wpda_form_request_text( 'failure_msg' );
	if ( $is_new ) {
		$email_subject = str_replace( 'form name', $form_name, $email_subject );
		$bottom_msg    = str_replace( 'form name', $form_name, $bottom_msg );
		if ( '' === $email_subject ) {
			$email_subject = 'Query from ' . $form_name . ' Form';
		}
		if ( '' === $bottom_msg ) {
			$bottom_msg = 'This e-mail was sent from "' . $form_name . '" form created on ' . get_bloginfo( 'name' ) . ' (' . get_site_url() . ')';
		}
		if ( '' === $success_msg ) {
			$success_msg = "Form has been submitted successfully. We'll respond your request shortly. Thanks.";
		}
		if ( '' === $failure_msg ) {
			$failure_msg = 'There was a problem sending email. Please try again later. Thanks!';
		}
	}

	$get_submissions_on = isset( $_POST['get_submissions_on'] ) ? absint( $_POST['get_submissions_on'] ) : 1;
	if ( ! in_array( $get_submissions_on, array( 1, 2, 3 ), true ) ) {
		$get_submissions_on = 1;
	}

	$sending_mail_via = wpda_form_request_text( 'sending_mail_via', 'phpmailer' );
	if ( ! in_array( $sending_mail_via, array( 'phpmailer', 'wp_mail' ), true ) ) {
		$sending_mail_via = 'phpmailer';
	}
	$smtp_auth_method = wpda_form_request_text( 'smtp_auth_method', 'none' );
	if ( ! in_array( $smtp_auth_method, array( 'none', 'ssl', 'tsl', 'tls' ), true ) ) {
		$smtp_auth_method = 'none';
	}
	$smtp_port = isset( $_POST['smtp_port'] ) ? absint( $_POST['smtp_port'] ) : 0;

	// The SMTP password is stored as typed (only line breaks and other control
	// characters are removed); it is never printed without escaping.
	$smtp_password = '';
	if ( isset( $_POST['smtp_password'] ) && is_scalar( $_POST['smtp_password'] ) ) {
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Sanitized by removing control characters.
		$smtp_password = preg_replace( '/[\x00-\x1F\x7F]/', '', (string) wp_unslash( $_POST['smtp_password'] ) );
	}

	$from_email = sanitize_email( wpda_form_request_text( 'email_from_email' ) );

	$new_params = array(
		'frontend_template'               => isset( $params['frontend_template'] ) ? sanitize_key( $params['frontend_template'] ) : 'default',
		'email_receiver'                  => $email_receiver,
		'email_subject'                   => $email_subject,
		'email_body_bottom_msg'           => $bottom_msg,
		'get_submissions_on'              => $get_submissions_on,
		'success_msg'                     => $success_msg,
		'failure_msg'                     => $failure_msg,
		'error_mgs_heading'               => wpda_form_request_text( 'error_mgs_heading' ),
		'field_required_msg'              => wpda_form_request_text( 'field_required_msg' ),
		'recaptcha_mismatch_error'        => wpda_form_request_text( 'recaptcha_mismatch_error' ),
		'upload_btn_label'                => isset( $params['upload_btn_label'] ) && '' !== $params['upload_btn_label'] ? sanitize_text_field( $params['upload_btn_label'] ) : 'Choose File',
		'upload_file_size_error_msg'      => wpda_form_request_text( 'upload_file_size_error_msg', isset( $params['upload_file_size_error_msg'] ) ? sanitize_text_field( $params['upload_file_size_error_msg'] ) : '' ),
		'upload_file_extension_error_msg' => wpda_form_request_text( 'upload_file_extension_error_msg', isset( $params['upload_file_extension_error_msg'] ) ? sanitize_text_field( $params['upload_file_extension_error_msg'] ) : '' ),
		'sending_mail_via'                => $sending_mail_via,
		'smtp_host'                       => wpda_form_request_text( 'smtp_host' ),
		'smtp_port'                       => $smtp_port ? (string) $smtp_port : '',
		'smtp_auth_method'                => $smtp_auth_method,
		'smtp_username'                   => wpda_form_request_text( 'smtp_username' ),
		'smtp_password'                   => $smtp_password,
		'email_from_name'                 => wpda_form_request_text( 'email_from_name' ),
		'email_from_email'                => is_email( $from_email ) ? $from_email : '',
	);

	return array_merge( $params, $new_params );
}

/**
 * Creates a form from the "Add New" page.
 *
 * @return int ID of the new form, 0 on failure.
 */
function wpda_form_handle_add_new_form() {
	global $wpdb;
	global $wpda_form_table;

	if ( ! current_user_can( 'manage_options' ) || ! isset( $_POST['btn_save_wpdevart_form'], $_POST['wpdevart_form_add_edit_new_nonce_name'] )
		|| ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['wpdevart_form_add_edit_new_nonce_name'] ) ), 'wpdevart_form_add_edit_new_nonce_value' ) ) {
		return 0;
	}

	$form_name = wpda_form_request_text( 'form_name' );
	if ( '' === $form_name ) {
		$form_name = 'Untitled Form';
	}
	$params = wpda_form_params_from_request( $form_name, array(), true );

	$inserted = $wpdb->insert( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
		$wpda_form_table['wpdevart_forms'],
		array(
			'name'     => wpda_form_append_integer_similiar_names( $form_name ),
			'params'   => wp_json_encode( $params ),
			'datetime' => wpda_form_datetime( time() ),
		),
		array( '%s', '%s', '%s' )
	);
	$form_id = $inserted ? (int) $wpdb->insert_id : 0;
	if ( ! $form_id ) {
		return 0;
	}

	// Fields are posted as label_{position}, fieldtype_{position}, placeholder_{position},
	// isRequired_{position} and, for lists, sublabel_{position}[].
	$positions = array();
	foreach ( array_keys( $_POST ) as $name ) {
		if ( preg_match( '/^label_(\d+)$/', (string) $name, $match ) ) {
			$positions[] = (int) $match[1];
		}
	}

	foreach ( $positions as $position ) {
		$type = wpda_form_sanitize_field_type( isset( $_POST[ 'fieldtype_' . $position ] ) ? wp_unslash( $_POST[ 'fieldtype_' . $position ] ) : '' ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Sanitized by wpda_form_sanitize_field_type().
		$wpdb->insert( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
			$wpda_form_table['fields'],
			array(
				'label'       => wpda_form_request_text( 'label_' . $position ),
				'fieldtype'   => $type,
				'placeholder' => wpda_form_request_text( 'placeholder_' . $position ),
				'is_required' => isset( $_POST[ 'isRequired_' . $position ] ) ? 1 : 0,
				'fk_form_id'  => $form_id,
				'position'    => $position,
			),
			array( '%s', '%s', '%s', '%d', '%d', '%d' )
		);
		$field_id = (int) $wpdb->insert_id;

		if ( ! $field_id || ! in_array( $type, array( 'radio', 'checkbox', 'options_list' ), true ) ) {
			continue;
		}
		$sublabels = ( isset( $_POST[ 'sublabel_' . $position ] ) && is_array( $_POST[ 'sublabel_' . $position ] ) ) ? array_values( wp_unslash( $_POST[ 'sublabel_' . $position ] ) ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Each label is sanitized below.
		$checked   = ( isset( $_POST[ 'isCheckedCheckbox_' . $position ] ) && is_array( $_POST[ 'isCheckedCheckbox_' . $position ] ) ) ? array_map( 'absint', wp_unslash( $_POST[ 'isCheckedCheckbox_' . $position ] ) ) : array();
		$default   = -1;
		if ( 'radio' === $type && isset( $_POST[ 'isDefaultRadio_' . $position ] ) && is_numeric( $_POST[ 'isDefaultRadio_' . $position ] ) ) {
			$default = absint( $_POST[ 'isDefaultRadio_' . $position ] );
		}
		if ( 'options_list' === $type && isset( $_POST[ 'isDefaultOption_' . $position ] ) && is_numeric( $_POST[ 'isDefaultOption_' . $position ] ) ) {
			$default = absint( $_POST[ 'isDefaultOption_' . $position ] );
		}
		foreach ( $sublabels as $index => $sublabel ) {
			$sublabel = is_scalar( $sublabel ) ? sanitize_text_field( $sublabel ) : '';
			if ( '' === $sublabel ) {
				$sublabel = 'untitled';
			}
			$selected = ( 'checkbox' === $type ) ? in_array( $index, $checked, true ) : ( $index === $default );
			$wpdb->insert( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
				$wpda_form_table['subfields'],
				array(
					'fk_form_id'     => $form_id,
					'fk_field_id'    => $field_id,
					'label'          => $sublabel,
					'selected_value' => $selected ? 1 : 0,
				),
				array( '%d', '%d', '%s', '%d' )
			);
		}
	}

	// Submit, reset and cancel buttons (position 9999).
	$buttons = array(
		'submit' => array( wpda_form_request_text( 'submit_btn_label', 'Submit' ), 1 ),
		'reset'  => array( wpda_form_request_text( 'reset_btn_label', 'Reset' ), isset( $_POST['reset'] ) ? absint( $_POST['reset'] ) : 0 ),
		'cancel' => array( wpda_form_request_text( 'cancel_btn_label', 'Cancel' ), isset( $_POST['cancel'] ) ? absint( $_POST['cancel'] ) : 0 ),
	);
	$defaults = array(
		'submit' => 'Submit',
		'reset'  => 'Reset',
		'cancel' => 'Cancel',
	);
	foreach ( $buttons as $type => $button ) {
		$wpdb->insert( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
			$wpda_form_table['fields'],
			array(
				'label'       => '' !== $button[0] ? $button[0] : $defaults[ $type ],
				'fieldtype'   => $type,
				'placeholder' => '',
				'is_required' => $button[1] ? 1 : 0,
				'fk_form_id'  => $form_id,
				'position'    => 9999,
			),
			array( '%s', '%s', '%s', '%d', '%d', '%d' )
		);
		if ( 'cancel' === $type ) {
			$cancel_url = wpda_form_request_text( 'cancel_redirect_url', '#' );
			$wpdb->insert( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
				$wpda_form_table['subfields'],
				array(
					'fk_form_id'     => $form_id,
					'fk_field_id'    => (int) $wpdb->insert_id,
					'label'          => 'cancellation_url',
					'selected_value' => '' !== $cancel_url ? $cancel_url : '#',
				),
				array( '%d', '%d', '%s', '%s' )
			);
		}
	}

	set_transient( 'wpda_form_form_created_flag', 'true', 30 );
	return $form_id;
}

/**
 * Saves a form posted from the "Edit" page. The caller verifies the nonce.
 *
 * Existing fields are posted as label_{position}_{field id} (and fieldtype_,
 * placeholder_, isRequired_ with the same suffix), new fields as label_{position}.
 * Existing list options are posted as sublabel_{position}_{option id}[], new ones
 * as sublabel_{position}[]. Every update is limited to rows of this form.
 *
 * @param int $form_id Form ID.
 * @return bool
 */
function wpda_form_handle_edit_form( $form_id ) {
	global $wpdb;
	global $wpda_form_table;

	$form_id = absint( $form_id );
	if ( ! $form_id || ! current_user_can( 'manage_options' ) ) {
		return false;
	}
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom table.
	$existing_params = $wpdb->get_var( $wpdb->prepare( "SELECT params FROM {$wpdb->wpda_form_forms} WHERE id = %d", $form_id ) );
	$existing_params = json_decode( (string) $existing_params, true );

	$form_name = wpda_form_request_text( 'form_name' );
	if ( '' === $form_name ) {
		$form_name = 'Untitled Form';
	}
	$params = wpda_form_params_from_request( $form_name, is_array( $existing_params ) ? $existing_params : array(), false );
	$wpdb->update( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
		$wpda_form_table['wpdevart_forms'],
		array(
			'name'   => wpda_form_append_integer_similiar_names( $form_name, $form_id ),
			'params' => wp_json_encode( $params ),
		),
		array( 'id' => $form_id ),
		array( '%s', '%s' ),
		array( '%d' )
	);

	// Read the posted fields and options in the order of the page.
	$fields        = array(); // position => array( 'id' => field id or 0 ).
	$existing_subs = array(); // position => array( option id => label ).
	$new_subs      = array(); // position => array( label ).
	foreach ( array_keys( $_POST ) as $name ) {
		$name = (string) $name;
		if ( preg_match( '/^label_(\d+)_(\d+)$/', $name, $m ) ) {
			$fields[ (int) $m[1] ] = array( 'id' => (int) $m[2], 'suffix' => $m[1] . '_' . $m[2] );
		} elseif ( preg_match( '/^label_(\d+)$/', $name, $m ) ) {
			$fields[ (int) $m[1] ] = array( 'id' => 0, 'suffix' => $m[1] );
		} elseif ( preg_match( '/^sublabel_(\d+)_(\d+)$/', $name, $m ) ) {
			$value = wp_unslash( $_POST[ $name ] ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized, WordPress.Security.ValidatedSanitizedInput.InputNotValidated -- $name is a key of $_POST; sanitized below.
			$value = is_array( $value ) ? reset( $value ) : $value;
			$existing_subs[ (int) $m[1] ][ (int) $m[2] ] = is_scalar( $value ) ? sanitize_text_field( $value ) : '';
		} elseif ( preg_match( '/^sublabel_(\d+)$/', $name, $m ) && is_array( $_POST[ $name ] ) ) { // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotValidated -- $name is a key of $_POST.
			foreach ( wp_unslash( $_POST[ $name ] ) as $value ) { // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized, WordPress.Security.ValidatedSanitizedInput.InputNotValidated -- $name is a key of $_POST; sanitized below.
				$new_subs[ (int) $m[1] ][] = is_scalar( $value ) ? sanitize_text_field( $value ) : '';
			}
		}
	}

	foreach ( $fields as $position => $field ) {
		$suffix = $field['suffix'];
		$type   = wpda_form_sanitize_field_type( isset( $_POST[ 'fieldtype_' . $suffix ] ) ? wp_unslash( $_POST[ 'fieldtype_' . $suffix ] ) : '' ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Sanitized by wpda_form_sanitize_field_type().
		$record = array(
			'label'       => wpda_form_request_text( 'label_' . $suffix ),
			'fieldtype'   => $type,
			'placeholder' => wpda_form_request_text( 'placeholder_' . $suffix ),
			'is_required' => isset( $_POST[ 'isRequired_' . $suffix ] ) ? 1 : 0,
			'position'    => $position,
		);
		if ( $field['id'] ) {
			$wpdb->update( $wpda_form_table['fields'], $record, array( 'id' => $field['id'], 'fk_form_id' => $form_id ), array( '%s', '%s', '%s', '%d', '%d' ), array( '%d', '%d' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
			$field_id = $field['id'];
		} else {
			$record['fk_form_id'] = $form_id;
			$inserted             = $wpdb->insert( $wpda_form_table['fields'], $record, array( '%s', '%s', '%s', '%d', '%d', '%d' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
			$field_id             = $inserted ? (int) $wpdb->insert_id : 0;
		}
		if ( ! $field_id || ! in_array( $type, array( 'radio', 'checkbox', 'options_list' ), true ) ) {
			continue;
		}

		// Default option(s): the index counts the existing options first, then the new ones.
		$checked = ( isset( $_POST[ 'isCheckedCheckbox_' . $position ] ) && is_array( $_POST[ 'isCheckedCheckbox_' . $position ] ) ) ? array_map( 'absint', wp_unslash( $_POST[ 'isCheckedCheckbox_' . $position ] ) ) : array();
		$default = -1;
		if ( 'radio' === $type && isset( $_POST[ 'isDefaultRadio_' . $position ] ) && is_numeric( $_POST[ 'isDefaultRadio_' . $position ] ) ) {
			$default = absint( $_POST[ 'isDefaultRadio_' . $position ] );
		}
		if ( 'options_list' === $type && isset( $_POST[ 'isDefaultOption_' . $position ] ) && is_numeric( $_POST[ 'isDefaultOption_' . $position ] ) ) {
			$default = absint( $_POST[ 'isDefaultOption_' . $position ] );
		}

		$index = 0;
		if ( isset( $existing_subs[ $position ] ) ) {
			foreach ( $existing_subs[ $position ] as $subfield_id => $label ) {
				$selected = ( 'checkbox' === $type ) ? in_array( $index, $checked, true ) : ( $index === $default );
				$wpdb->update( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
					$wpda_form_table['subfields'],
					array(
						'label'          => '' !== $label ? $label : 'Untitled',
						'selected_value' => $selected ? 1 : 0,
					),
					array( 'id' => $subfield_id, 'fk_form_id' => $form_id ),
					array( '%s', '%d' ),
					array( '%d', '%d' )
				);
				$index++;
			}
		}
		if ( isset( $new_subs[ $position ] ) ) {
			foreach ( $new_subs[ $position ] as $label ) {
				$selected = ( 'checkbox' === $type ) ? in_array( $index, $checked, true ) : ( $index === $default );
				$wpdb->insert( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
					$wpda_form_table['subfields'],
					array(
						'fk_form_id'     => $form_id,
						'fk_field_id'    => $field_id,
						'label'          => '' !== $label ? $label : 'untitled',
						'selected_value' => $selected ? 1 : 0,
					),
					array( '%d', '%d', '%s', '%d' )
				);
				$index++;
			}
		}
	}

	// Buttons.
	if ( isset( $_POST['submit_btn_label'] ) ) {
		$wpdb->update( $wpda_form_table['fields'], array( 'label' => wpda_form_request_text( 'submit_btn_label' ) ), array( 'fieldtype' => 'submit', 'fk_form_id' => $form_id ), array( '%s' ), array( '%s', '%d' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
	}
	if ( isset( $_POST['reset'] ) ) {
		$wpdb->update( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
			$wpda_form_table['fields'],
			array(
				'label'       => wpda_form_request_text( 'reset_btn_label' ),
				'is_required' => absint( $_POST['reset'] ) ? 1 : 0,
			),
			array( 'fieldtype' => 'reset', 'fk_form_id' => $form_id ),
			array( '%s', '%d' ),
			array( '%s', '%d' )
		);
	}
	if ( isset( $_POST['cancel'] ) ) {
		$wpdb->update( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
			$wpda_form_table['fields'],
			array(
				'label'       => wpda_form_request_text( 'cancel_btn_label' ),
				'is_required' => absint( $_POST['cancel'] ) ? 1 : 0,
			),
			array( 'fieldtype' => 'cancel', 'fk_form_id' => $form_id ),
			array( '%s', '%d' ),
			array( '%s', '%d' )
		);
		$cancel_url = wpda_form_request_text( 'cancel_redirect_url', '#' );
		$wpdb->update( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
			$wpda_form_table['subfields'],
			array( 'selected_value' => '' !== $cancel_url ? $cancel_url : '#' ),
			array( 'label' => 'cancellation_url', 'fk_form_id' => $form_id ),
			array( '%s' ),
			array( '%s', '%d' )
		);
	}

	return true;
}

// phpcs:enable WordPress.Security.NonceVerification.Missing
