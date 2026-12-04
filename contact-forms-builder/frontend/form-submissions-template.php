<?php
/**
 * wpdevart_form_submissions_template() prints the submissions of a form for the
 * [wpdevart_forms_submissions id=1] shortcode.
 *
 * Attributes:
 *  - status="public" (default) or status="private" with role="editor,author" and/or author="user_login".
 *  - editable="yes" shows edit and delete buttons. They are only shown to logged-in
 *    users: administrators, and for private lists the users allowed by role/author.
 *
 * @package WpDevArt Contact Forms
 * @since   1.0
 */

if ( ! defined( 'ABSPATH' ) ) exit;

/**
 * Prints the submissions of a form.
 *
 * @param array $atts Shortcode attributes.
 * @return void
 */
function wpdevart_form_submissions_template( $atts ) {
	global $wpdb;
	global $wpda_form_table;

	$atts = is_array( $atts ) ? $atts : array();
	if ( empty( $atts ) ) {
		echo "<h3 class='wpdevart-fst-error'>ERROR(s)</h3>" . esc_html( '1. ERROR: shortcode inserted incorrectly, please follow correct procedure e.g [wpdevart_forms_submissions id=1]' );
		return;
	}
	if ( ! isset( $atts['id'] ) || '' === $atts['id'] ) {
		echo esc_html( 'Please specify correct shortcode e.g, [wpdevart_forms_submissions id=1]' );
		return;
	}

	// Personal data: only shown when the shortcode was placed by a trusted user.
	if ( ! wpda_form_submissions_placement_allowed() ) {
		if ( current_user_can( 'edit_post', get_the_ID() ) ) {
			echo '<p>' . esc_html( 'The form submissions are hidden: only editors and administrators can publish the [wpdevart_forms_submissions] shortcode.' ) . '</p>';
		}
		return;
	}

	$access_error = wpda_form_access_error( $atts, 'submissions' );
	if ( '' !== $access_error ) {
		echo "<h3 class='wpdevart-fst-error'>ERROR(s)</h3>" . esc_html( '1. ' . $access_error ) . '<br>';
		return;
	}

	$form_id = absint( $atts['id'] );
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom table.
	$confirm_form_id = $form_id ? (int) $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$wpdb->wpda_form_forms} WHERE id = %d", $form_id ) ) : 0;
	if ( ! $confirm_form_id ) {
		echo esc_html( 'Shortcode [wpdevart_forms_submissions id=' . $form_id . '] does not belong to any form. Form has been either deleted or shortcode inserted incorrectly.' );
		return;
	}

	$status   = isset( $atts['status'] ) ? strtolower( trim( (string) $atts['status'] ) ) : 'public';
	$editable = isset( $atts['editable'] ) && 'yes' === strtolower( trim( (string) $atts['editable'] ) );
	// Editing is limited to logged-in users: administrators, and the users a private list allows.
	$can_edit = $editable && is_user_logged_in() && ( current_user_can( 'manage_options' ) || 'private' === $status );
	$nonce    = $can_edit ? wp_create_nonce( 'wpda_form_frontend_edit_' . $form_id ) : '';

	// Update a submission from the edit window.
	$submission_updated_flag = false;
	// phpcs:disable WordPress.Security.NonceVerification.Missing -- The nonce is verified before anything is changed.
	if ( $can_edit && isset( $_POST['update_submission_form_entry_record'], $_POST['wpda_form_id'], $_POST['submit_time_fk_id'], $_POST['_wpda_form_nonce'] ) && absint( $_POST['wpda_form_id'] ) === $form_id
		&& wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['_wpda_form_nonce'] ) ), 'wpda_form_frontend_edit_' . $form_id ) ) {
		$submission_updated_flag = wpda_form_update_submission_from_request( $form_id, absint( $_POST['submit_time_fk_id'] ) );
	}
	// phpcs:enable WordPress.Security.NonceVerification.Missing

	wpda_form_enqueue_frontend_styles_scripts_submissions();
	wpda_form_enqueue_frontend_styles_scripts();

	// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom table.
	$form_fields = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$wpdb->wpda_form_fields} WHERE fk_form_id = %d AND fieldtype NOT IN ('heading','separator','recaptcha','googlerecaptcha','googlemap') AND position != 9999 ORDER BY position ASC", $form_id ) );
	echo "<div class='wpdevart-forms-submission-template' data-wpda-submissions='" . esc_attr( $form_id ) . "' data-wpda-nonce='" . esc_attr( $nonce ) . "' data-wpda-updated='" . ( $submission_updated_flag ? '1' : '0' ) . "'>";
	if ( ! $form_fields ) {
		echo esc_html( "This form doesn't have any fields/columns." );
		echo '</div>';
		return;
	}

	$total_records = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$wpdb->wpda_form_submit_time} WHERE fk_form_id = %d", $form_id ) );
	$per_page      = 2;
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Page number only.
	$cur_page = isset( $_GET['cpage'] ) ? max( 1, absint( $_GET['cpage'] ) ) : 1;
	$offset   = ( $cur_page - 1 ) * $per_page;

	if ( $total_records > 0 ) {
		$submited_forms_record = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$wpdb->wpda_form_submit_time} WHERE fk_form_id = %d ORDER BY id DESC LIMIT %d OFFSET %d", $form_id, $per_page, $offset ) );
		?>
		<table id="show_submissions_table" class="col-md-12 table-bordered table-striped table-condensed cf">
			<thead class="cf">
				<tr>
					<?php if ( $can_edit ) { ?>
						<th style="min-width:80px !important;"> </th>
					<?php } ?>
					<th> # </th>
					<?php
					$empty_field_num = 1;
					foreach ( $form_fields as $form_field ) {
						$label = wpda_form_plain_label( $form_field->label );
						if ( '' === $label ) {
							$label = 'Empty Label ' . $empty_field_num;
							$empty_field_num++;
						}
						echo '<th>' . esc_html( $label ) . '</th>';
					}
					?>
					<th>Date - Time (GMT)</th>
				</tr>
			</thead>
			<tbody>
			<?php
			$form_num = $offset + 1;
			$modals   = '';
			foreach ( $submited_forms_record as $submited_form_record ) {
				$record_id = (int) $submited_form_record->id;
				$rows      = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$wpdb->wpda_form_submissions} WHERE fk_submit_time_id = %d", $record_id ) );
				$values    = array(); // Field ID => value.
				$row_ids   = array(); // Field ID => row ID in the submissions table.
				foreach ( $rows as $row ) {
					$values[ (int) $row->fk_field_id ]  = wp_unslash( (string) $row->field_value );
					$row_ids[ (int) $row->fk_field_id ] = (int) $row->id;
				}
				?>
				<tr id="<?php echo esc_attr( $record_id ); ?>">
					<?php if ( $can_edit ) { ?>
						<td data-title="Delete">
							<a class="btn red deleteForm delFormRecord" data-id="<?php echo esc_attr( $record_id ); ?>" data-toggle="modal" data-target="#delete-record"><i class="fa fa-trash"></i></a>
							<a class="btn green editForm" data-id="<?php echo esc_attr( $record_id ); ?>" data-toggle="modal" data-target="#form_submission_record_modal_<?php echo esc_attr( $form_num ); ?>"><i class="fa fa-edit"></i></a>
						</td>
					<?php } ?>
					<td><?php echo esc_html( $form_num ); ?></td>
					<?php
					foreach ( $form_fields as $form_field ) {
						$field_id = (int) $form_field->id;
						$value    = isset( $values[ $field_id ] ) ? $values[ $field_id ] : '';
						echo '<td>';
						if ( 'file' === $form_field->fieldtype ) {
							$url = esc_url( $value, array( 'http', 'https' ) );
							if ( '' !== $url ) {
								echo '<a href="' . $url . '" target="_blank" rel="noopener noreferrer">attachment</a>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped with esc_url() above.
							}
						} else {
							echo esc_html( $value );
						}
						echo '</td>';
					}
					?>
					<td><?php echo esc_html( wpda_form_datetime( $submited_form_record->submit_time ) ); ?></td>
				</tr>
				<?php
				if ( $can_edit ) {
					ob_start();
					?>
					<div id="form_submission_record_modal_<?php echo esc_attr( $form_num ); ?>" class="modal fade content-large wpdevart_edit_submission_form_popup">
						<div class="modal-dialog">
							<form name="form_submission_record_form" method="post" action="">
								<div class="modal-content">
									<h2 class="noBottomPadding">Edit submission #<?php echo esc_html( $form_num ); ?></h2>
									<input type="hidden" name="submit_time_fk_id" value="<?php echo esc_attr( $record_id ); ?>" />
									<input type="hidden" name="wpda_form_id" value="<?php echo esc_attr( $form_id ); ?>" />
									<input type="hidden" name="_wpda_form_nonce" value="<?php echo esc_attr( $nonce ); ?>" />
									<div class="form-group ">
										<?php
										$empty_field_num = 1;
										foreach ( $form_fields as $form_field ) {
											$field_id = (int) $form_field->id;
											if ( ! isset( $row_ids[ $field_id ] ) || 'file' === $form_field->fieldtype ) {
												continue;
											}
											$label = wpda_form_plain_label( $form_field->label );
											if ( '' === $label ) {
												$label = 'Empty Label ' . $empty_field_num;
												$empty_field_num++;
											}
											$name = 'submission_temp_id_' . $row_ids[ $field_id ];
											echo '<label>' . esc_html( $label ) . '</label>';
											if ( 'date' === $form_field->fieldtype ) {
												echo '<input type="text" class="date-picker" name="' . esc_attr( $name ) . '" value="' . esc_attr( $values[ $field_id ] ) . '" />';
											} elseif ( 'textarea' === $form_field->fieldtype ) {
												echo '<textarea rows="5" style="width:100%; color:#555;" name="' . esc_attr( $name ) . '">' . esc_textarea( $values[ $field_id ] ) . '</textarea>';
											} else {
												echo '<input type="text" name="' . esc_attr( $name ) . '" value="' . esc_attr( $values[ $field_id ] ) . '" />';
											}
										}
										?>
									</div>
									<div class="margin-top-20">
										<button type="submit" class="btn green" name="update_submission_form_entry_record">Update</button>
										<button type="button" class="btn red " data-dismiss="modal" aria-label="Close">Cancel</button>
									</div>
								</div>
							</form>
						</div>
					</div>
					<?php
					$modals .= ob_get_clean();
				}
				$form_num++;
			}
			?>
			</tbody>
		</table>
		<?php
		// The edit windows are printed after the table (a <div> is not allowed inside <tbody>).
		echo $modals; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Built above, every value is escaped.

		if ( $can_edit ) {
			?>
			<div id="record-deleted" class="modal fade">
				<div class="modal-dialog">
					<button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
					<div class="modal-content">
						<h2><i class="fa fa-check"></i>Record has been deleted successfully.</h2>
					</div>
				</div>
			</div>
			<div id="submissions_updated_modal" class="modal fade">
				<div class="modal-dialog">
					<button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
					<div class="modal-content">
						<h2><i class="fa fa-check"></i>Submission updated successfully </h2>
					</div>
				</div>
			</div>
			<div id="delete-record" class="modal fade">
				<div class="modal-dialog">
					<button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
					<div class="modal-content">
						<h2>Are you sure to delete this record?</h2>
						<div class="margin-top-20">
							<button type="submit" class="btn red" id="del-record-ok" data-id="">Delete</button>
							<button type="button" class="btn green" data-dismiss="modal" aria-label="Close">Cancel</button>
							<span id="loader-icon-delete-submission" style="display:none;" class="form-loader">
								<img src="<?php echo esc_url( wpda_form_PLUGIN_URI . 'assets/images/loader.gif' ); ?>" alt="" />
							</span>
						</div>
					</div>
				</div>
			</div>
			<?php
		}
	} else {
		echo '<p>' . esc_html( 'There are no submissions for this form yet.' ) . '</p>';
	}
	// phpcs:enable

	// Pagination.
	if ( $total_records > 0 ) {
		$pages = paginate_links(
			array(
				'base'      => add_query_arg( 'cpage', '%#%' ),
				'format'    => '',
				'prev_text' => '&laquo;',
				'next_text' => '&raquo;',
				'total'     => (int) ceil( $total_records / $per_page ),
				'current'   => $cur_page,
				'type'      => 'array',
			)
		);
		if ( $pages ) {
			echo '<div class="wf-frontend-pagination pagination-container text-center margin-top-20 "><ul class="pagination">';
			foreach ( $pages as $page ) {
				echo '<li>' . wp_kses_post( $page ) . '</li>';
			}
			echo '</ul></div>';
		}
	}

	echo '</div>';
}

/**
 * Saves the values posted from the edit window of a submission.
 *
 * Only rows of the given submission, which must belong to the given form, are
 * changed. Attachments cannot be edited.
 *
 * @param int $form_id        Form ID.
 * @param int $submit_time_id Submission ID (submit_time table).
 * @return bool True if the submission was found.
 */
function wpda_form_update_submission_from_request( $form_id, $submit_time_id ) {
	global $wpdb;
	global $wpda_form_table;

	// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom table.
	$belongs = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$wpdb->wpda_form_submit_time} WHERE id = %d AND fk_form_id = %d", $submit_time_id, $form_id ) );
	if ( ! $belongs ) {
		return false;
	}
	$rows = $wpdb->get_results( $wpdb->prepare( "SELECT s.id, f.fieldtype FROM {$wpdb->wpda_form_submissions} s INNER JOIN {$wpdb->wpda_form_fields} f ON f.id = s.fk_field_id WHERE s.fk_submit_time_id = %d AND f.fk_form_id = %d", $submit_time_id, $form_id ) );
	// phpcs:enable

	foreach ( $rows as $row ) {
		$key = 'submission_temp_id_' . (int) $row->id;
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Verified by the caller.
		if ( 'file' === $row->fieldtype || ! isset( $_POST[ $key ] ) || ! is_scalar( $_POST[ $key ] ) ) {
			continue;
		}
		// phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Verified by the caller; sanitized below.
		$raw   = (string) wp_unslash( $_POST[ $key ] );
		$value = ( 'textarea' === $row->fieldtype ) ? sanitize_textarea_field( $raw ) : sanitize_text_field( $raw );
		$wpdb->update( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
			$wpda_form_table['submissions'],
			array( 'field_value' => $value ),
			array(
				'id'                => (int) $row->id,
				'fk_submit_time_id' => $submit_time_id,
			),
			array( '%s' ),
			array( '%d', '%d' )
		);
	}
	return true;
}
