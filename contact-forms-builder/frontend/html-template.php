<?php
/**
 * wpdevart_template() prints a front-end form for the [wpdevart_forms id=1] shortcode.
 *
 * @package WpDevArt Contact Forms
 * @since   1.0
 */

if ( ! defined( 'ABSPATH' ) ) exit;

/**
 * Value a visitor posted for a field, used to fill the form again after a failed
 * submission without JavaScript.
 *
 * @param string $key       Field name.
 * @param bool   $multiline Whether line breaks are kept.
 * @return string|string[]|null Sanitized value, or null if nothing was posted.
 */
function wpda_form_posted_value( $key, $multiline = false ) {
	// phpcs:disable WordPress.Security.NonceVerification.Missing -- Only used to refill the public form; the value is sanitized and escaped.
	if ( ! isset( $_POST[ $key ] ) ) {
		return null;
	}
	// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Sanitized below.
	$raw = wp_unslash( $_POST[ $key ] );
	// phpcs:enable WordPress.Security.NonceVerification.Missing
	if ( is_array( $raw ) ) {
		$values = array();
		foreach ( $raw as $item ) {
			if ( is_scalar( $item ) ) {
				$values[] = sanitize_text_field( (string) $item );
			}
		}
		return $values;
	}
	if ( ! is_scalar( $raw ) ) {
		return null;
	}
	return $multiline ? sanitize_textarea_field( (string) $raw ) : sanitize_text_field( (string) $raw );
}

/**
 * Prints a form.
 *
 * @param array $atts              Shortcode attributes.
 * @param bool  $use_posted_values Fill the fields with the values the visitor posted.
 * @return void
 */
function wpdevart_template( $atts, $use_posted_values = false ) {
	global $wpdb;
	global $wpda_form_table;

	$atts = is_array( $atts ) ? $atts : array();
	if ( ! isset( $atts['id'] ) || '' === $atts['id'] ) {
		echo esc_html( 'Please specify correct shortcode e.g, [wpdevart_forms id=1]' );
		return;
	}

	$form_id = absint( $atts['id'] );
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom table.
	$form = $form_id ? $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$wpdb->wpda_form_forms} WHERE id = %d", $form_id ) ) : null;
	if ( ! $form ) {
		echo esc_html( 'Shortcode [wpdevart_forms id=' . $form_id . '] does not belong to any form. Form has been either deleted or shortcode inserted incorrectly.' );
		return;
	}

	if ( ! isset( $atts['status'] ) && isset( $atts['role'] ) ) {
		echo esc_html( "Please specify status either private or public e.g, [wpdevart_forms id=1 status='private']" );
		return;
	}
	$access_error = wpda_form_access_error( $atts, 'form' );
	if ( '' !== $access_error ) {
		echo esc_html( $access_error ) . '<br />';
		return;
	}

	$show_form_name = isset( $atts['name'] ) ? strtolower( (string) $atts['name'] ) : 'no';

	$form_params = json_decode( (string) $form->params, true );
	if ( ! is_array( $form_params ) ) {
		$form_params = array();
	}
	$frontend_template = wpda_form_frontend_skin( wpda_form_param( $form_params, 'frontend_template', 'default' ) );

	wpda_form_enqueue_frontend_styles_scripts( array( 'frontend_template' => $frontend_template ) );

	// Labels can be hidden in the styling options.
	$hide_field_labels = false;
	$all_styles        = get_option( 'wpdevart_forms_style' );
	if ( is_array( $all_styles ) && isset( $all_styles[ $form_id ]['wpda_form_label_show_hide'] ) && '1' === (string) $all_styles[ $form_id ]['wpda_form_label_show_hide'] ) {
		$hide_field_labels = true;
	}

	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom table.
	$form_fields = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$wpdb->wpda_form_fields} WHERE fk_form_id = %d AND position < 9999 ORDER BY position ASC", $form_id ) );
	?>
	<form name="wpdevart_frontend_form_<?php echo esc_attr( $form_id ); ?>" id="wpdevart-forms-<?php echo esc_attr( $form_id ); ?>" class="wpdevart-forms <?php echo esc_attr( $frontend_template ); ?>-skin forms-general-styling" method="post" action="" enctype="multipart/form-data" data-wpda-form="<?php echo esc_attr( $form_id ); ?>">
	<?php
	if ( 'yes' === $show_form_name ) {
		echo '<h1>' . wpda_form_label_html( $form->name ) . '</h1>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Filtered with wp_kses().
	}

	foreach ( $form_fields as $form_field ) {
		$field_id = (int) $form_field->id;
		$type     = (string) $form_field->fieldtype;
		$required = ( 1 === (int) $form_field->is_required );

		$field_subfields = wpda_form_has_subfield( $form_field, $form_id );

		if ( ! empty( $field_subfields ) ) {
			if ( ! in_array( $type, array( 'radio', 'checkbox', 'options_list' ), true ) ) {
				continue;
			}
			?>
			<div class="wpdevart-sub-fields">
				<?php if ( ! $hide_field_labels ) { ?>
					<label><?php echo wpda_form_label_html( $form_field->label ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Filtered with wp_kses(). ?></label>
				<?php } ?>
				<div class="wpdevart-sub-fields-inner">
				<?php
				if ( 'radio' === $type || 'checkbox' === $type ) {
					$posted  = $use_posted_values ? wpda_form_posted_value( 'sublabel_' . $field_id ) : null;
					$counter = 1;
					foreach ( $field_subfields as $field_subfield ) {
						$option_value = wp_unslash( (string) $field_subfield->label );
						if ( null !== $posted ) {
							$is_checked = in_array( sanitize_text_field( $option_value ), (array) $posted, true );
						} else {
							$is_checked = ( 1 === (int) $field_subfield->selected_value );
						}
						$input_id = 'sublabel_' . $field_id . '_' . $counter;
						?>
						<span class="checkboxradios">
							<input type="<?php echo esc_attr( $type ); ?>" name="sublabel_<?php echo esc_attr( $field_id ); ?>[]" id="<?php echo esc_attr( $input_id ); ?>" value="<?php echo esc_attr( $option_value ); ?>" <?php checked( $is_checked ); ?> />
							<label for="<?php echo esc_attr( $input_id ); ?>"><span></span> <?php echo wpda_form_label_html( $field_subfield->label ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Filtered with wp_kses(). ?></label>
						</span>
						<?php
						$counter++;
					}
				}

				if ( 'options_list' === $type ) {
					$posted = $use_posted_values ? wpda_form_posted_value( 'label_' . $field_id ) : null;
					?>
					<div class="wpdevart-select"><select name="label_<?php echo esc_attr( $field_id ); ?>" class="form-control">
					<?php
					foreach ( $field_subfields as $field_subfield ) {
						$option_value = wpda_form_plain_label( $field_subfield->label );
						if ( is_string( $posted ) ) {
							$is_selected = ( sanitize_text_field( $option_value ) === $posted );
						} else {
							$is_selected = ( 1 === (int) $field_subfield->selected_value );
						}
						?>
						<option value="<?php echo esc_attr( $option_value ); ?>" <?php selected( $is_selected ); ?>><?php echo esc_html( $option_value ); ?></option>
						<?php
					}
					?>
					</select></div>
					<?php
				}
				?>
				</div>
			</div>
			<?php
			continue;
		}

		if ( 'textarea' === $type ) {
			$posted = $use_posted_values ? wpda_form_posted_value( 'label_' . $field_id, true ) : null;
			?>
			<div class="wpdevart-textarea">
				<?php if ( ! $hide_field_labels ) { ?>
					<label><?php echo wpda_form_label_html( $form_field->label ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Filtered with wp_kses(). ?> </label>
				<?php } ?>
				<textarea name="label_<?php echo esc_attr( $field_id ); ?>" placeholder="<?php echo esc_attr( wp_unslash( (string) $form_field->placeholder ) ); ?>" <?php echo $required ? 'required' : ''; ?>><?php echo is_string( $posted ) ? esc_textarea( $posted ) : ''; ?></textarea>
			</div>
			<?php
			continue;
		}

		if ( 'heading' === $type ) {
			echo "<h3 class='wf-custom-heading'>" . wpda_form_label_html( $form_field->label ) . '</h3>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Filtered with wp_kses().
			continue;
		}

		if ( 'separator' === $type ) {
			if ( '' === (string) $form_field->label ) {
				?>
				<div class="separator-with-title">
					<h3 class="separator-before-after"> </h3>
				</div>
				<?php
			} else {
				?>
				<div class="separator-with-title">
					<h3 class="separator-title"><?php echo wpda_form_label_html( $form_field->label ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Filtered with wp_kses(). ?></h3>
				</div>
				<?php
			}
			continue;
		}

		if ( 'recaptcha' === $type ) {
			// Math captcha. Only a signed token is sent to the browser; the answer is
			// checked on the server. The front-end script replaces the challenge with a
			// fresh one when the page loads, so it also works on cached pages.
			$challenge = wpda_form_captcha_create( $form_id, $field_id );
			?>
			<div class="wpdevart-input-field field-captcha" style="margin-bottom:20px;" data-wpda-captcha-field="<?php echo esc_attr( $field_id ); ?>">
				<label class="wpda-captcha-question"><?php echo esc_html( $challenge['question'] ); ?></label>
				<div class="input-text input-field-inner">
					<input type="text" name="wpda_captcha_answer[<?php echo esc_attr( $field_id ); ?>]" placeholder="<?php echo esc_attr( wp_unslash( (string) $form_field->placeholder ) ); ?>" required autocomplete="off" inputmode="numeric" />
					<input type="hidden" name="wpda_captcha_token[<?php echo esc_attr( $field_id ); ?>]" value="<?php echo esc_attr( $challenge['token'] ); ?>" />
				</div>
			</div>
			<?php
			continue;
		}

		// Fields of premium types that the free version does not display.
		if ( in_array( $type, array( 'googlemap', 'googlerecaptcha', 'submit', 'reset', 'cancel' ), true ) ) {
			continue;
		}

		// All other inputs: text, email, url, number, tel, date, password, file.
		$allowed_types = array( 'text', 'email', 'url', 'number', 'password', 'file' );
		$input_type    = ( 'date' === $type || 'tel' === $type || ! in_array( $type, $allowed_types, true ) ) ? 'text' : $type;
		$posted        = ( $use_posted_values && 'password' !== $type && 'file' !== $type ) ? wpda_form_posted_value( 'label_' . $field_id ) : null;

		$wrapper_class = 'wpdevart-input-field';
		if ( 'date' === $type ) {
			$wrapper_class .= ' input-date';
		} elseif ( 'password' === $type ) {
			$wrapper_class .= ' input-password';
		}
		$input_class = 'form-control';
		if ( 'tel' === $type ) {
			$input_class .= ' phonenumber';
		}
		if ( 'date' === $type ) {
			$input_class .= ' date-picker';
		}
		?>
		<div class="<?php echo esc_attr( $wrapper_class ); ?>">
			<?php if ( ! $hide_field_labels ) { ?>
				<label><?php echo wpda_form_label_html( $form_field->label ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Filtered with wp_kses(). ?></label>
			<?php } ?>
			<div class="input-<?php echo esc_attr( sanitize_html_class( $type ) ); ?> input-field-inner">
				<input type="<?php echo esc_attr( $input_type ); ?>"
					id="input-field-<?php echo esc_attr( $field_id ); ?>"
					name="label_<?php echo esc_attr( $field_id ); ?>" <?php echo $required ? 'required' : ''; ?>
					<?php if ( 'file' !== $type ) { ?>value="<?php echo is_string( $posted ) ? esc_attr( $posted ) : ''; ?>"<?php } ?>
					class="<?php echo esc_attr( $input_class ); ?>"
					placeholder="<?php echo esc_attr( wp_unslash( (string) $form_field->placeholder ) ); ?>"
					<?php echo ( 'number' === $type ) ? 'maxlength="10"' : ''; ?>
					<?php echo ( 'password' === $type ) ? 'autocomplete="new-password"' : ''; ?>
				/>
			</div>
		</div>
		<?php
	}

	// Buttons.
	// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom table.
	$buttons = $wpdb->get_results( $wpdb->prepare( "SELECT fieldtype, label, is_required FROM {$wpdb->wpda_form_fields} WHERE fk_form_id = %d AND fieldtype IN ('submit', 'reset', 'cancel')", $form_id ), OBJECT_K );
	$cancel_redirect_url = (string) $wpdb->get_var( $wpdb->prepare( "SELECT selected_value FROM {$wpdb->wpda_form_subfields} WHERE fk_form_id = %d AND label = 'cancellation_url'", $form_id ) );
	// phpcs:enable

	$btn_form_submit_label = isset( $buttons['submit'] ) ? wpda_form_label_html( $buttons['submit']->label ) : '';
	if ( '' === trim( $btn_form_submit_label ) ) {
		$btn_form_submit_label = 'submit';
	}
	$btn_reset_required = isset( $buttons['reset'] ) && 1 === (int) $buttons['reset']->is_required;
	$btn_reset_label    = isset( $buttons['reset'] ) ? wpda_form_label_html( $buttons['reset']->label ) : '';
	if ( '' === trim( $btn_reset_label ) ) {
		$btn_reset_label = ' Reset ';
	}
	$btn_cancel_required = isset( $buttons['cancel'] ) && 1 === (int) $buttons['cancel']->is_required;
	$btn_cancel_label    = isset( $buttons['cancel'] ) ? wpda_form_label_html( $buttons['cancel']->label ) : '';
	if ( '' === trim( $btn_cancel_label ) ) {
		$btn_cancel_label = ' Cancel ';
	}

	// Cancel button target: "#" (do nothing) or a URL; a URL without a scheme gets http://.
	$cancel_redirect_url = trim( wp_unslash( $cancel_redirect_url ) );
	if ( '' === $cancel_redirect_url || '#' === $cancel_redirect_url ) {
		$cancel_redirect_url = '#';
	} else {
		if ( false === stripos( $cancel_redirect_url, 'http' ) ) {
			$cancel_redirect_url = 'http://' . $cancel_redirect_url;
		}
		$cancel_redirect_url = esc_url( $cancel_redirect_url );
		if ( '' === $cancel_redirect_url ) {
			$cancel_redirect_url = '#';
		}
	}
	?>
		<input type="hidden" name="form_id" value="<?php echo esc_attr( $form_id ); ?>" />
		<button type="submit" name="btn_send_form_email" id="btn_send_form_email_<?php echo esc_attr( $form_id ); ?>"><?php echo $btn_form_submit_label; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Filtered with wp_kses(). ?></button>
		<?php if ( $btn_reset_required ) { ?>
			<button type="reset" name="reset" class="ws-reset-form" data-attr="<?php echo esc_attr( $form_id ); ?>"><?php echo $btn_reset_label; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Filtered with wp_kses(). ?></button>
		<?php } ?>
		<?php if ( $btn_cancel_required ) { ?>
			<button type="button" name="btn_cancel_form" class="wpda-form-cancel" data-wpda-cancel-url="<?php echo esc_attr( $cancel_redirect_url ); ?>"><?php echo $btn_cancel_label; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Filtered with wp_kses(). ?></button>
		<?php } ?>
		<span id="loader-icon-<?php echo esc_attr( $form_id ); ?>" style="display:none;" class="form-loader">
			<img src="<?php echo esc_url( wpda_form_PLUGIN_URI . 'assets/images/loader.gif' ); ?>" alt="" />
		</span>
	</form>
	<div id="frontend_form_messages_<?php echo esc_attr( $form_id ); ?>" class="wpda-form-messages" style="margin-top:10px; margin-bottom:10px;"></div>
	<?php
}
