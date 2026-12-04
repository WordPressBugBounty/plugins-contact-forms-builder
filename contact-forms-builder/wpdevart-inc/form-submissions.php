<?php
/**
 * Lists all form submissions of the relevant form
 *
 * @package WpDevArt Contact Forms
 * @since	1.0
 */
if ( ! defined( 'ABSPATH' ) ) exit;
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- This template is included inside a class method; its variables are local.
global $wpdb;
global $wpda_form_table;

// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom table.

$form_id = isset( $_GET['form_id'] ) ? absint( $_GET['form_id'] ) : 0;
if ( ! $form_id || ! current_user_can( 'manage_options' ) || ! isset( $_GET['wpdevart_form_submision_update_name'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_GET['wpdevart_form_submision_update_name'] ) ), 'wpdevart_form_submision_update' ) ) {
	echo esc_html( 'Please specify the correct form id in url.' );
	return;
}
$form_exists = (int) $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$wpdb->wpda_form_forms} WHERE id = %d", $form_id ) );
if ( $form_exists !== $form_id ) {
	echo esc_html( 'The form you are trying to access does not exist.' );
	return;
}

// Update a submission from its edit window.
$submission_updated_flag = false;
if ( isset( $_POST['update_submission_form_entry_record'], $_POST['submit_time_fk_id'], $_POST['wpdevart_form_submision_update_name'] )
	&& wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['wpdevart_form_submision_update_name'] ) ), 'wpdevart_form_submision_update' ) ) {
	$submit_time_id = absint( $_POST['submit_time_fk_id'] );
	$belongs        = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$wpdb->wpda_form_submit_time} WHERE id = %d AND fk_form_id = %d", $submit_time_id, $form_id ) );
	if ( $belongs ) {
		$rows = $wpdb->get_results( $wpdb->prepare( "SELECT s.id, f.fieldtype FROM {$wpdb->wpda_form_submissions} s INNER JOIN {$wpdb->wpda_form_fields} f ON f.id = s.fk_field_id WHERE s.fk_submit_time_id = %d AND f.fk_form_id = %d", $submit_time_id, $form_id ) );
		foreach ( $rows as $row ) {
			$key = 'submission_temp_id_' . (int) $row->id;
			if ( 'file' === $row->fieldtype || ! isset( $_POST[ $key ] ) || ! is_scalar( $_POST[ $key ] ) ) {
				continue;
			}
			$raw   = (string) wp_unslash( $_POST[ $key ] ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Sanitized below.
			$value = ( 'textarea' === $row->fieldtype ) ? sanitize_textarea_field( $raw ) : sanitize_text_field( $raw );
			$wpdb->update(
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
		$submission_updated_flag = true;
	}
}
?>
<div id="wpdevart">
<div id="wpdevart-forms">
	<div class="wpdevart-general-form">
		<?php require_once( wpda_form_PLUGIN_DIR . '/wpdevart-layout/header.php' ); ?>
		<?php require_once( wpda_form_PLUGIN_DIR . '/wpdevart-layout/sidebar.php' ); ?>
			<main class="pull-left">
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
								<button type="submit" class="btn red" id="del-record-ok" attachment-exists="" data-id="">Delete</button>
								<button type="button" class="btn green" data-dismiss="modal" aria-label="Close">Cancel</button>
								<span id="loader-icon-delete-submission" style="display:none;" class="form-loader">
									<img src="<?php echo esc_url( wpda_form_PLUGIN_URI . 'assets/images/loader.gif' ); ?>" alt="" />
								</span>
							</div>
						</div>
					</div>
				</div>

				<div id="del-all-records" class="modal fade">
					<div class="modal-dialog">
						<button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
						<div class="modal-content">
							<h2>Are you sure to  delete all submissions of this form?</h2>
							<div class="margin-top-20">
								<button type="submit" class="btn red" id="del-all-records-ok" data-attr="<?php echo esc_attr( $form_id ); ?>">Delete</button>
								<button type="button" class="btn green" data-dismiss="modal" aria-label="Close">Cancel</button>
								<span id="loader-icon-delete-all-submissions" style="display:none;" class="form-loader">
									<img src="<?php echo esc_url( wpda_form_PLUGIN_URI . 'assets/images/loader.gif' ); ?>" alt="" />
								</span>
							</div>
						</div>
					</div>
				</div>
				<?php require_once( wpda_form_PLUGIN_DIR . '/wpdevart-layout/help.php' ); ?>

				<div class="tab-content wpdevart-tabs">
					<div role="tabpanel" class="tab-pane fade active in" id="form-styling">
						<?php
						// The nonce used by the AJAX buttons (delete one / delete all).
						wp_nonce_field( 'wpdevart_form_submision_update', 'wpdevart_form_submision_update_name' );

						$form_fields = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$wpdb->wpda_form_fields} WHERE fk_form_id = %d AND fieldtype NOT IN ('heading','separator','recaptcha','googlerecaptcha','googlemap') AND position != 9999 ORDER BY position ASC", $form_id ) );

						if ( $form_fields ) {
							$total_records = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$wpdb->wpda_form_submit_time} WHERE fk_form_id = %d", $form_id ) );
							$per_page      = 20;
							$cur_page      = isset( $_GET['cpage'] ) ? max( 1, absint( $_GET['cpage'] ) ) : 1;
							$offset        = ( $cur_page - 1 ) * $per_page;

							if ( $total_records > 0 ) {
								$form_name             = $wpdb->get_var( $wpdb->prepare( "SELECT name FROM {$wpdb->wpda_form_forms} WHERE id = %d", $form_id ) );
								$submited_forms_record = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$wpdb->wpda_form_submit_time} WHERE fk_form_id = %d ORDER BY id DESC LIMIT %d OFFSET %d", $form_id, $per_page, $offset ) );
								$first_record          = $offset + 1;
								?>
								<a href="#" class="btn pull-right fields-info" data-toggle="modal" data-target="#fields-details-submission"><i class="fa fa-question-circle"></i></a>
								<h1><?php echo esc_html( wpda_form_plain_label( $form_name ) ); ?> (Total submissions: <?php echo esc_html( $total_records ); ?>)</h1>
								<b><?php echo esc_html( 'Record : ' . $first_record . ' - ' . ( $first_record + count( $submited_forms_record ) - 1 ) . ' of ' . $total_records ); ?></b>
								<a class="btn red margin-left-10 pull-right margin-bottom-20" name="btn_del_all_records" data-toggle="modal" data-target="#del-all-records">DELETE ALL SUBMISSIONS</a>
								<a class="wpdevart_pro btn green margin-left-10 pull-right margin-bottom-20 btn_export_records" name="btn_export_records" data-toggle="modal" data-target="#export-records">Export Records to CSV<span class="wpdevart_pro_span">(PRO)</span></a>

								<div class="clearfix"></div>
								<div class="submission-table">
									<div class="table-condensed-outer">
										<table id="show_submissions_table" class="col-md-12 table-bordered table-striped table-condensed cf">
											<thead class="cf">
												<tr>
													<th style="min-width:80px !important;"> </th>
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
											$form_num = $first_record;
											$modals   = '';
											foreach ( $submited_forms_record as $submited_form_record ) {
												$record_id = (int) $submited_form_record->id;
												$rows      = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$wpdb->wpda_form_submissions} WHERE fk_submit_time_id = %d", $record_id ) );
												$values    = array(); // Field ID => value.
												$row_ids   = array(); // Field ID => row ID.
												foreach ( $rows as $row ) {
													$values[ (int) $row->fk_field_id ]  = wp_unslash( (string) $row->field_value );
													$row_ids[ (int) $row->fk_field_id ] = (int) $row->id;
												}
												?>
												<tr id="<?php echo esc_attr( $record_id ); ?>">
													<td data-title="Delete">
														<a class="btn red deleteForm delFormRecord" attachment-exists="1" data-id="<?php echo esc_attr( $record_id ); ?>" data-toggle="modal" data-target="#delete-record"><i class="fa fa-trash"></i></a>
														<a class="btn green editForm" data-id="<?php echo esc_attr( $record_id ); ?>" data-toggle="modal" data-target="#form_submission_record_modal_<?php echo esc_attr( $form_num ); ?>"><i class="fa fa-edit"></i></a>
													</td>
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
												ob_start();
												?>
												<div id="form_submission_record_modal_<?php echo esc_attr( $form_num ); ?>" class="modal fade content-large wpdevart_edit_submission_form_popup">
													<div class="modal-dialog">
														<form name="form_submission_record_form" method="post" action="">
															<div class="modal-content">
																<h2 class="noBottomPadding">Edit submission #<?php echo esc_html( $form_num ); ?></h2>
																<input type="hidden" name="submit_time_fk_id" value="<?php echo esc_attr( $record_id ); ?>" />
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
																	<?php wp_nonce_field( 'wpdevart_form_submision_update', 'wpdevart_form_submision_update_name', true, true ); ?>
																	<input type="submit" class="btn green" name="update_submission_form_entry_record" value="Update" />
																	<button type="button" class="btn btn-default" data-dismiss="modal" aria-label="Close">Cancel</button>
																</div>
															</div>
														</form>
													</div>
												</div>
												<?php
												$modals .= ob_get_clean();
												$form_num++;
											}
											?>
											</tbody>
										</table>
									</div>
									<?php
									// The edit windows are printed after the table (a <div> is not allowed inside <tbody>).
									echo $modals; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Built above, every value is escaped.
									?>
								</div>
								<?php
							} else {
								echo '<p>' . esc_html( 'There are no submissions for this form yet.' ) . '</p>';
							}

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
									echo '<div class="pagination-container text-center margin-top-20 "><ul class="pagination">';
									foreach ( $pages as $page ) {
										echo '<li>' . wp_kses_post( $page ) . '</li>';
									}
									echo '</ul></div>';
								}
							}
						} else {
							echo esc_html( "This form doesn't have any fields/columns." );
						}
						?>
					</div><!-- tab-pane -->
				</div><!-- .tab-content -->
			</main><!-- / main .pull-left -->
		<div class="clearfix"></div>
		</div><!-- / .options-area -->
		<?php require_once( wpda_form_PLUGIN_DIR . '/wpdevart-layout/footer.php' ); ?>
</div><!-- / #wpdevart-forms -->
</div><!-- / wpdevart -->
<?php
if ( $submission_updated_flag ) {
	echo '<span data-wpda-show-modal="submissions_updated_modal"></span>';
}
// phpcs:enable
