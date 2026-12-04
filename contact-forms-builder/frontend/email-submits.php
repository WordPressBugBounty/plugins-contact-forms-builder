<?php
/**
 * wpda_form_email_submit() validates a submitted front-end form, saves the
 * submission in the database and/or e-mails it to the recipient.
 *
 * It is called by the AJAX handler (ajax/wpdevart-ajax-handling.php) and by the
 * [wpdevart_forms] shortcode when a form is posted without JavaScript.
 *
 * Public contact forms do not use nonces: the form HTML is often served from a
 * page cache, where a nonce would expire and block every visitor. Instead every
 * value is read only for fields that belong to the form, sanitized, and the math
 * captcha is verified on the server.
 *
 * @package WpDevArt Forms
 * @since   1.0
 */

if ( ! defined( 'ABSPATH' ) ) exit;

// phpcs:disable WordPress.Security.NonceVerification.Missing -- See the note above.

/**
 * Processes a submitted form.
 *
 * @param array $atts    Shortcode attributes; only "id" is used.
 * @param bool  $is_ajax Whether the form was sent with AJAX.
 * @return array { html: string (escaped HTML to show), success: bool }
 */
function wpda_form_email_submit( $atts, $is_ajax = false ) {
	global $wpdb;
	global $wpda_form_table;

	$result  = array( 'html' => '', 'success' => false );
	$form_id = ( is_array( $atts ) && isset( $atts['id'] ) ) ? absint( $atts['id'] ) : 0;

	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom table.
	$form_meta = $form_id ? $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$wpdb->wpda_form_forms} WHERE id = %d", $form_id ) ) : null;
	if ( ! $form_meta ) {
		$result['html'] = wpdevart_from_print_errors( array( 'This form does not exist.' ), $form_id );
		return $result;
	}

	$params = json_decode( (string) $form_meta->params, true );
	if ( ! is_array( $params ) ) {
		$params = array();
	}

	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom table.
	$form_fields = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$wpdb->wpda_form_fields} WHERE fk_form_id = %d AND position < 9999 ORDER BY position ASC", $form_id ) );

	// Messages that can be customized in the form settings.
	$error_heading            = wpda_form_param_text( $params, 'error_mgs_heading', 'Please fix the following error(s)' );
	$field_required_msg       = wpda_form_param_text( $params, 'field_required_msg', 'This field is required:' );
	$recaptcha_mismatch_error = wpda_form_param_text( $params, 'recaptcha_mismatch_error', 'The answer to the security question is not correct. Please try again.' );
	$file_size_error          = wpda_form_param_text( $params, 'upload_file_size_error_msg', 'File size is greater than allowed upload limit' );
	$file_extension_error     = wpda_form_param_text( $params, 'upload_file_extension_error_msg', 'File extension not allowed.' );
	$failure_msg              = wpda_form_param_text( $params, 'failure_msg', 'There was a problem sending email. Please try again later.' );
	$success_msg              = wp_unslash( (string) wpda_form_param( $params, 'success_msg', '' ) );
	if ( '' === trim( wp_strip_all_tags( $success_msg ) ) ) {
		$success_msg = 'Form has been submitted successfully. Thanks!';
	}

	// Where submissions go: 1 = database and e-mail, 2 = only database, 3 = only e-mail.
	$get_submissions_on   = (int) wpda_form_param( $params, 'get_submissions_on', 1 );
	$save_form_submission = in_array( $get_submissions_on, array( 1, 2 ), true );
	$send_email_required  = in_array( $get_submissions_on, array( 1, 3 ), true );
	if ( ! in_array( $get_submissions_on, array( 1, 2, 3 ), true ) ) {
		$save_form_submission = true;
		$send_email_required  = true;
	}

	$errors     = array();
	$entries    = array(); // Field values, in the order of the form.
	$uploads    = array(); // Validated uploaded files.
	$has_value  = false;
	$user_email = '';      // First e-mail field: used as Reply-To and for the auto responder.

	$skip_types = array( 'heading', 'separator', 'recaptcha', 'googlerecaptcha', 'googlemap', 'submit', 'reset', 'cancel' );

	foreach ( $form_fields as $field ) {
		$type     = (string) $field->fieldtype;
		$field_id = (int) $field->id;
		if ( in_array( $type, $skip_types, true ) ) {
			continue;
		}
		$label       = wpda_form_plain_label( $field->label );
		$is_required = ( 1 === (int) $field->is_required );

		// File uploads.
		if ( 'file' === $type ) {
			$key = 'label_' . $field_id;
			// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- File data is validated in wpda_form_validate_upload().
			$file = ( isset( $_FILES[ $key ] ) && is_array( $_FILES[ $key ] ) ) ? $_FILES[ $key ] : null;
			if ( ! $file || ! isset( $file['error'] ) || is_array( $file['error'] ) || UPLOAD_ERR_NO_FILE === (int) $file['error'] ) {
				if ( $is_required ) {
					$errors[] = $field_required_msg . ' ' . $label;
				}
				continue;
			}
			$upload_error = wpda_form_validate_upload( $file, $file_size_error, $file_extension_error );
			if ( '' !== $upload_error ) {
				$errors[] = $upload_error;
				continue;
			}
			$uploads[] = array(
				'field_id' => $field_id,
				'label'    => $label,
				'file'     => $file,
			);
			$has_value = true;
			continue;
		}

		// Radio buttons and check boxes are posted as sublabel_{id}[].
		if ( 'radio' === $type || 'checkbox' === $type ) {
			$key = 'sublabel_' . $field_id;
			if ( ! isset( $_POST[ $key ] ) ) {
				if ( $is_required ) {
					$errors[] = $field_required_msg . ' ' . $label;
				}
				continue;
			}
			// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Each value is sanitized below.
			$raw    = wp_unslash( $_POST[ $key ] );
			$values = array();
			foreach ( (array) $raw as $item ) {
				if ( is_scalar( $item ) ) {
					$item = sanitize_text_field( (string) $item );
					if ( '' !== $item ) {
						$values[] = $item;
					}
				}
			}
			$value = implode( ', ', $values );
		} else {
			// All other fields are posted as label_{id}.
			$key = 'label_' . $field_id;
			if ( ! isset( $_POST[ $key ] ) ) {
				if ( $is_required ) {
					$errors[] = $field_required_msg . ' ' . $label;
				}
				continue;
			}
			// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Sanitized below.
			$raw   = wp_unslash( $_POST[ $key ] );
			$raw   = is_scalar( $raw ) ? (string) $raw : '';
			$value = ( 'textarea' === $type ) ? sanitize_textarea_field( $raw ) : sanitize_text_field( $raw );
		}

		if ( '' === $value ) {
			if ( $is_required ) {
				$errors[] = $field_required_msg . ' ' . $label;
			}
		} else {
			$has_value = true;
		}

		if ( 'email' === $type && '' === $user_email && '' !== $value ) {
			$email = sanitize_email( $value );
			if ( is_email( $email ) ) {
				$user_email = $email;
			}
		}

		$entries[] = array(
			'field_id' => $field_id,
			'label'    => $label,
			'value'    => $value,
			'type'     => $type,
		);
	}

	// Nothing was filled in.
	if ( ! $has_value ) {
		$result['html'] = wpdevart_from_print_errors( array( 'Empty form can not be submitted.' ), $form_id, $error_heading );
		return $result;
	}

	// Math captcha: the answer is checked on the server, never in the browser.
	foreach ( $form_fields as $field ) {
		if ( 'recaptcha' !== $field->fieldtype ) {
			continue;
		}
		$field_id = (int) $field->id;
		// phpcs:disable WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Only compared with values computed on the server.
		$answer = ( isset( $_POST['wpda_captcha_answer'] ) && is_array( $_POST['wpda_captcha_answer'] ) && isset( $_POST['wpda_captcha_answer'][ $field_id ] ) ) ? wp_unslash( $_POST['wpda_captcha_answer'][ $field_id ] ) : '';
		$token  = ( isset( $_POST['wpda_captcha_token'] ) && is_array( $_POST['wpda_captcha_token'] ) && isset( $_POST['wpda_captcha_token'][ $field_id ] ) ) ? wp_unslash( $_POST['wpda_captcha_token'][ $field_id ] ) : '';
		// phpcs:enable WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		if ( ! wpda_form_captcha_verify( $form_id, $field_id, $answer, $token ) ) {
			$errors[] = $recaptcha_mismatch_error;
		}
	}

	if ( ! empty( $errors ) ) {
		$result['html'] = wpdevart_from_print_errors( $errors, $form_id, $error_heading );
		return $result;
	}

	// The form is valid: store the uploaded files.
	$attachment_urls  = array(); // Label => URL, for the e-mail.
	$stored_files     = array(); // Field ID => URL, for the database.
	$mail_attachments = array(); // Files attached to the e-mail when submissions are not saved.

	if ( ! empty( $uploads ) ) {
		if ( $save_form_submission ) {
			if ( ! function_exists( 'wp_handle_upload' ) ) {
				require_once ABSPATH . 'wp-admin/includes/file.php';
			}
			add_filter( 'upload_dir', 'wpda_form_upload_dir_func', 10, 1 );
			foreach ( $uploads as $upload ) {
				$moved = wp_handle_upload( $upload['file'], array( 'test_form' => false ) );
				if ( is_array( $moved ) && empty( $moved['error'] ) && ! empty( $moved['url'] ) ) {
					$stored_files[ $upload['field_id'] ] = $moved['url'];
					$label                               = $upload['label'];
					$suffix                              = 2;
					while ( isset( $attachment_urls[ $label ] ) ) {
						$label = $upload['label'] . ' ' . $suffix++;
					}
					$attachment_urls[ $label ] = $moved['url'];
				} else {
					$errors[] = '[' . sanitize_file_name( $upload['file']['name'] ) . '] ' . ( is_array( $moved ) && ! empty( $moved['error'] ) ? $moved['error'] : 'The file could not be uploaded.' );
				}
			}
			remove_filter( 'upload_dir', 'wpda_form_upload_dir_func', 10 );

			if ( ! empty( $errors ) ) {
				foreach ( $stored_files as $url ) {
					wpda_form_delete_attachment( $url );
				}
				$result['html'] = wpdevart_from_print_errors( $errors, $form_id, $error_heading );
				return $result;
			}
		} else {
			foreach ( $uploads as $upload ) {
				$mail_attachments[] = array(
					'tmp_name' => $upload['file']['tmp_name'],
					'name'     => sanitize_file_name( $upload['file']['name'] ),
				);
			}
		}
	}

	$success_flag = false;

	// Save the submission.
	if ( $save_form_submission ) {
		$inserted = $wpdb->insert( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
			$wpda_form_table['submit_time'],
			array(
				'fk_form_id'  => $form_id,
				'submit_time' => time(),
			),
			array( '%d', '%d' )
		);
		$submit_time_id = $inserted ? (int) $wpdb->insert_id : 0;
		if ( ! $submit_time_id ) {
			foreach ( $stored_files as $url ) {
				wpda_form_delete_attachment( $url );
			}
			$result['html'] = wpdevart_from_print_errors( array( 'Error, please refresh the page and try again. Thanks!' ), $form_id, $error_heading );
			return $result;
		}

		$rows = array();
		foreach ( $entries as $entry ) {
			$rows[] = array( $entry['field_id'], $entry['value'] );
		}
		foreach ( $stored_files as $field_id => $url ) {
			$rows[] = array( $field_id, $url );
		}
		foreach ( $rows as $row ) {
			// Older tables use the 3-byte utf8 character set: characters it cannot store
			// (for example emoji) are removed, otherwise the whole row would be rejected.
			$stripped = $wpdb->strip_invalid_text_for_column( $wpda_form_table['submissions'], 'field_value', $row[1] );
			if ( is_string( $stripped ) ) {
				$row[1] = $stripped;
			}
			$saved = $wpdb->insert( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
				$wpda_form_table['submissions'],
				array(
					'fk_submit_time_id' => $submit_time_id,
					'fk_field_id'       => $row[0],
					'field_value'       => $row[1],
				),
				array( '%d', '%d', '%s' )
			);
			if ( $saved ) {
				$success_flag = true;
			}
		}
	}

	// Send the e-mail.
	if ( $send_email_required ) {
		$body = '';
		foreach ( $entries as $entry ) {
			$value = esc_html( $entry['value'] );
			if ( 'textarea' === $entry['type'] ) {
				$value = nl2br( $value );
			}
			$body .= esc_html( $entry['label'] ) . ': ' . $value . '<br />';
		}
		if ( ! empty( $attachment_urls ) ) {
			$body .= '<br />';
			foreach ( $attachment_urls as $label => $url ) {
				$body .= esc_html( $label ) . ': ' . esc_html( $url ) . '<br />';
			}
		}
		$bottom_msg = wp_unslash( (string) wpda_form_param( $params, 'email_body_bottom_msg', '' ) );
		if ( '' !== $bottom_msg ) {
			$body .= '<br />' . $bottom_msg;
		}
		$body = wp_kses( $body, wpda_form_allowed_label_html() );

		if ( '1' === (string) wpda_form_param( $params, 'isRequiredAutoResponder', '' ) && '' === $user_email ) {
			$body .= '<br />NOTE: You have enabled auto responder but the form has no e-mail field.<br />Please add an e-mail field or turn off the auto responder. Thanks!<br />';
		}

		$sender = wpda_form_mail_sender( $params );
		$sent   = wpdevart_form_send_mail(
			array(
				'html'             => true,
				'email_receiver'   => wpda_form_param_text( $params, 'email_receiver', get_option( 'admin_email' ) ),
				'from_name'        => $sender['name'],
				'from_email'       => $sender['email'],
				'reply_to'         => $user_email,
				'subject'          => wpda_form_header_text( wpda_form_param_text( $params, 'email_subject', 'New form submission' ) ),
				'body'             => $body,
				'attachment'       => $mail_attachments,
				'sending_mail_via' => wpda_form_param_text( $params, 'sending_mail_via', 'phpmailer' ),
				'smtp_host'        => wpda_form_param_text( $params, 'smtp_host' ),
				'smtp_port'        => wpda_form_param_text( $params, 'smtp_port' ),
				'smtp_auth_method' => wpda_form_param_text( $params, 'smtp_auth_method', 'none' ),
				'smtp_username'    => wpda_form_param_text( $params, 'smtp_username' ),
				'smtp_password'    => wp_unslash( (string) wpda_form_param( $params, 'smtp_password', '' ) ),
			)
		);
		if ( true === $sent || 1 === $sent ) {
			$success_flag = true;
		} else {
			$errors[] = $failure_msg;
		}
	}

	if ( ! $success_flag || ! empty( $errors ) ) {
		$result['html'] = wpdevart_from_print_errors( empty( $errors ) ? array( $failure_msg ) : $errors, $form_id, $error_heading );
		return $result;
	}

	// Auto responder (premium setting, kept when a form created with the premium version is used).
	if ( '1' === (string) wpda_form_param( $params, 'isRequiredAutoResponder', '' ) && '' !== $user_email ) {
		$auto_subject = wpda_form_header_text( wpda_form_param_text( $params, 'autoResponderSubject' ) );
		$auto_message = wp_kses_post( wp_unslash( (string) wpda_form_param( $params, 'autoResponderMessage', '' ) ) );
		if ( '' !== $auto_subject && '' !== trim( $auto_message ) ) {
			$sender = wpda_form_mail_sender( $params );
			wpdevart_form_send_mail(
				array(
					'html'             => true,
					'email_receiver'   => $user_email,
					'from_name'        => $sender['name'],
					'from_email'       => $sender['email'],
					'subject'          => $auto_subject,
					'body'             => $auto_message,
					'sending_mail_via' => wpda_form_param_text( $params, 'sending_mail_via', 'phpmailer' ),
					'smtp_host'        => wpda_form_param_text( $params, 'smtp_host' ),
					'smtp_port'        => wpda_form_param_text( $params, 'smtp_port' ),
					'smtp_auth_method' => wpda_form_param_text( $params, 'smtp_auth_method', 'none' ),
					'smtp_username'    => wpda_form_param_text( $params, 'smtp_username' ),
					'smtp_password'    => wp_unslash( (string) wpda_form_param( $params, 'smtp_password', '' ) ),
				)
			);
		}
	}

	$result['success'] = true;
	$result['html']    = wpdevart_from_sucsses_message( $success_msg, $form_id );

	// Redirect after submission (premium setting).
	if ( '1' === (string) wpda_form_param( $params, 'isRequiredEmailSubmitUrlRedirect', '' ) ) {
		$redirect = esc_url( wpda_form_param_text( $params, 'email_submit_redirect_url' ) );
		if ( '' !== $redirect && '#' !== $redirect ) {
			$result['html'] .= '<div class="wpda-form-redirect" data-wpda-redirect="' . esc_attr( $redirect ) . '"><a href="' . $redirect . '">' . esc_html( 'Continue' ) . '</a></div>';
		}
	}

	return $result;
}

/**
 * Checks an uploaded file before it is stored: upload errors, size and real file type.
 *
 * @param array  $file            One entry of $_FILES.
 * @param string $size_error      Message for files that are too big.
 * @param string $extension_error Message for file types that are not allowed.
 * @return string Error message, or an empty string when the file is valid.
 */
function wpda_form_validate_upload( $file, $size_error, $extension_error ) {
	$name = isset( $file['name'] ) && is_string( $file['name'] ) ? sanitize_file_name( $file['name'] ) : '';
	if ( ! isset( $file['tmp_name'], $file['size'], $file['error'] ) || ! is_string( $file['tmp_name'] ) || UPLOAD_ERR_OK !== (int) $file['error'] || ! is_uploaded_file( $file['tmp_name'] ) ) {
		return '[' . $name . '] The file could not be uploaded.';
	}

	$max_size = wp_max_upload_size();
	if ( (int) $file['size'] > $max_size ) {
		return '[' . $name . '] ' . $size_error . ' (' . size_format( $max_size ) . ')';
	}

	$check = wp_check_filetype_and_ext( $file['tmp_name'], $name );
	if ( empty( $check['ext'] ) || empty( $check['type'] ) ) {
		return '[' . $name . '] ' . $extension_error;
	}

	return '';
}

/**
 * Sends an e-mail with PHPMailer (optionally through SMTP) or with wp_mail().
 *
 * @param array $params Mail parameters.
 * @return bool|int|string 1 or true on success, an error string on failure.
 */
function wpdevart_form_send_mail( $params = array() ) {
	$defaults = array(
		'html'             => true,
		'email_receiver'   => '',
		'from_name'        => '',
		'from_email'       => '',
		'reply_to'         => '',
		'subject'          => '',
		'body'             => '',
		'attachment'       => array(),
		'sending_mail_via' => 'phpmailer',
		'smtp_host'        => '',
		'smtp_port'        => '',
		'smtp_auth_method' => 'none',
		'smtp_username'    => '',
		'smtp_password'    => '',
	);
	$mail = array_merge( $defaults, array_intersect_key( (array) $params, $defaults ) );

	$recipients = wpda_form_parse_recipients( $mail['email_receiver'] );
	if ( empty( $recipients ) ) {
		$recipients = wpda_form_parse_recipients( get_option( 'admin_email' ) );
	}
	if ( empty( $recipients ) ) {
		return 'No valid recipient e-mail address.';
	}

	$from_email = sanitize_email( $mail['from_email'] );
	if ( ! is_email( $from_email ) ) {
		$from_email = wpda_form_default_from_email();
	}
	$from_name = wpda_form_header_text( $mail['from_name'] );
	$reply_to  = sanitize_email( $mail['reply_to'] );
	$reply_to  = is_email( $reply_to ) ? $reply_to : '';
	$subject   = wpda_form_header_text( $mail['subject'] );

	if ( 'phpmailer' === $mail['sending_mail_via'] ) {
		if ( file_exists( ABSPATH . WPINC . '/PHPMailer/PHPMailer.php' ) ) {
			require_once ABSPATH . WPINC . '/PHPMailer/PHPMailer.php';
			require_once ABSPATH . WPINC . '/PHPMailer/Exception.php';
			if ( ! class_exists( '\PHPMailer\PHPMailer\SMTP', false ) ) {
				require_once ABSPATH . WPINC . '/PHPMailer/SMTP.php';
			}
			$mailer = new \PHPMailer\PHPMailer\PHPMailer();
		} else {
			require_once ABSPATH . WPINC . '/class-phpmailer.php';
			$mailer = new PHPMailer();
		}

		try {
			$mailer->CharSet = get_option( 'blog_charset' ); // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase
			if ( $mail['smtp_host'] ) {
				$mailer->Host = $mail['smtp_host']; // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase
			}
			if ( $mail['smtp_port'] ) {
				$mailer->Port = (int) $mail['smtp_port']; // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase
			}
			if ( 'none' !== $mail['smtp_auth_method'] ) {
				$mailer->SMTPAuth   = true; // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase
				$mailer->SMTPSecure = $mail['smtp_auth_method']; // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase
				$mailer->Username   = $mail['smtp_username']; // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase
				$mailer->Password   = $mail['smtp_password']; // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase
				$mailer->isSMTP();
			}
			if ( $mail['html'] ) {
				$mailer->isHTML( true );
			}
			foreach ( $recipients as $recipient ) {
				$mailer->addAddress( $recipient );
			}
			if ( ! $mailer->setFrom( $from_email, $from_name, false ) ) {
				$mailer->setFrom( wpda_form_default_from_email(), $from_name, false );
			}
			if ( $reply_to ) {
				$mailer->addReplyTo( $reply_to );
			}
			$mailer->Subject = $subject; // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase
			$mailer->Body    = $mail['body']; // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase
			foreach ( (array) $mail['attachment'] as $file ) {
				if ( isset( $file['tmp_name'], $file['name'] ) ) {
					$mailer->addAttachment( $file['tmp_name'], $file['name'] );
				}
			}
			if ( $mailer->send() ) {
				return 1;
			}
		} catch ( Exception $e ) {
			return 'We have error for sending mail please try again later';
		}
		return 'We have error for sending mail please try again later';
	}

	$headers   = array();
	$headers[] = 'Content-Type: text/html; charset=' . get_option( 'blog_charset' );
	$headers[] = 'From: ' . ( '' !== $from_name ? '"' . $from_name . '" ' : '' ) . '<' . $from_email . '>';
	if ( $reply_to ) {
		$headers[] = 'Reply-To: ' . $reply_to;
	}
	$attachments = array();
	foreach ( (array) $mail['attachment'] as $file ) {
		if ( isset( $file['tmp_name'], $file['name'] ) ) {
			// Since WordPress 6.2 the array key is used as the file name.
			$attachments[ (string) $file['name'] ] = $file['tmp_name'];
		}
	}
	return wp_mail( $recipients, $subject, $mail['body'], $headers, $attachments );
}

/**
 * HTML of the error box.
 *
 * @param string[] $errors  Error messages (plain text).
 * @param int      $form_id Form ID.
 * @param string   $heading Optional heading.
 * @return string
 */
function wpdevart_from_print_errors( $errors, $form_id, $heading = '' ) {
	$form_id = absint( $form_id );
	if ( '' === $heading ) {
		$heading = 'Please fix the following error(s)';
	}
	$html  = '<div class="failure_message failure_message' . $form_id . ' reply_msg reply_msg' . $form_id . '">';
	$html .= '<h3>' . esc_html( $heading ) . '</h3>';
	$num   = 1;
	foreach ( (array) $errors as $error_msg ) {
		$html .= esc_html( $num . ' = ' . wp_strip_all_tags( (string) $error_msg ) ) . '<br />';
		$num++;
	}
	$html .= '</div>';
	return $html;
}

/**
 * HTML of the success message.
 *
 * @param string $message Success message from the form settings.
 * @param int    $form_id Form ID.
 * @return string
 */
function wpdevart_from_sucsses_message( $message, $form_id ) {
	$form_id = absint( $form_id );
	return '<div class="success_message successmsg_ success_message' . $form_id . ' reply_msg reply_msg' . $form_id . '">' . wp_kses_post( $message ) . '</div>';
}

// phpcs:enable WordPress.Security.NonceVerification.Missing
