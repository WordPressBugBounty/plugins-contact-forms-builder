<?php 
/**
 * Duplicates Contact Forms by clicking duplicate icon including all 
 * all form structure and its relevant submission
 *
 * @package WpDevArt Forms
 * @since	1.0
 */
 if ( ! defined( 'ABSPATH' ) ) exit;
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- This template is included inside a class method; its variables are local.
 if ( ! current_user_can('manage_options') ) exit;
global $wpdb;  
global $wpda_form_table; 
$update_flag = 0;
?>
<div id="wpdevart">
 <div id="wpdevart-forms">
	<form class="wpdevart-general-form" method="post" action="">
		<?php require_once( wpda_form_PLUGIN_DIR .'/wpdevart-layout/header.php');?>
		<?php require_once( wpda_form_PLUGIN_DIR .'/wpdevart-layout/sidebar.php');?>
			<main class="pull-left">
				<div id="update-status" class="modal fade">
				  <div class="modal-dialog">
                  	<button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">×</span></button>
					<div class="modal-content">
						<h2><i class="fa fa-check"></i>Form updated successfully </h2>
					</div><!-- /.modal-content -->
				  </div><!-- /.modal-dialog -->
				</div><!-- /update-status -->
                
                
                <div id="delete-field-modal" class="modal fade">
				  <div class="modal-dialog">
                  	<button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">×</span></button>
					<div class="modal-content">
						<h2>Are you sure you want to remove this field?</h2>
						<div class="margin-top-20">
							<button type="submit" class="btn red" id="delMainFieldOk" data-attr="">Delete</button>
							<button type="button" class="btn green" data-dismiss="modal" aria-label="Close">Cancel</button>
                             <span id="loader-icon-delete-field-modal" style="display:none;" class="form-loader">
                            	<img src="<?php echo esc_url( wpda_form_PLUGIN_URI . 'assets/images/loader.gif' ); ?>" />
                          	 </span>
					   </div>
					</div><!-- /.modal-content -->
				  </div><!-- /.modal-dialog -->
				</div><!-- /delete-field-modal -->
               
               <div id="delete-gm-subfield-modal" class="modal fade">
				  <div class="modal-dialog">
                  	<button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">×</span></button>
					<div class="modal-content">
						<h2>Are you sure you want to remove selected sub-fields?</h2>
						<div class="margin-top-20">
							<button type="submit" class="btn red" id="delGMSubFields" data-attr="">Delete</button>
							<button type="button" class="btn green" data-dismiss="modal" aria-label="Close">Cancel</button>
                             <span id="loader-icon-delete-gm-subfield-modal" style="display:none;" class="form-loader">
                            	<img src="<?php echo esc_url( wpda_form_PLUGIN_URI . 'assets/images/loader.gif' ); ?>" />
                          	 </span>
					   </div>
					</div><!-- /.modal-content -->
				  </div><!-- /.modal-dialog -->
				</div><!-- /delete-field-modal -->
                
                 <div id="deleted-field-modal" class="modal fade">
				  <div class="modal-dialog">
                  	<button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">×</span></button>
					<div class="modal-content">
						<h2><i class="fa fa-check"></i> Field deleted successfully</h2>
					</div><!-- /.modal-content -->
				  </div><!-- /.modal-dialog -->
				</div><!-- /delete-field-modal -->
               
               <div id="deleted-gm-subfield-modal" class="modal fade">
				  <div class="modal-dialog">
                  	<button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">×</span></button>
					<div class="modal-content">
						<h2><i class="fa fa-check"></i> Sub-fields deleted successfully</h2>
					</div><!-- /.modal-content -->
				  </div><!-- /.modal-dialog -->
				</div><!-- /deleted--gm-subfield-modal -->
                
                
                 <div id="delete-subfield-modal" class="modal fade">
				  <div class="modal-dialog">
                  	<button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">×</span></button>
					<div class="modal-content">
						<h2>Are you sure you want to delete this sub-field ?</h2>
						<div class="margin-top-20">
							<button type="submit" class="btn red" id="delSubFieldOk" data-attr="">Delete</button>
							<button type="button" class="btn green" data-dismiss="modal" aria-label="Close">Cancel</button>
                            <span id="loader-icon-delete-subfield-modal" style="display:none;" class="form-loader">
                            	<img src="<?php echo esc_url( wpda_form_PLUGIN_URI . 'assets/images/loader.gif' ); ?>" />
                          	 </span>
					   </div>
					</div><!-- /.modal-content -->
				  </div><!-- /.modal-dialog -->
				</div><!-- /delete-subfield-modal -->
                
                <div id="deleted-subfield-modal" class="modal fade">
				  <div class="modal-dialog">
                  	<button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">×</span></button>
					<div class="modal-content">
						<h2><i class="fa fa-check"></i> Sub-field deleted successfully</h2>
					</div><!-- /.modal-content -->
				  </div><!-- /.modal-dialog -->
				</div><!-- /delete-subfield-modal -->
                
				<div id="form-created-modal" class="modal fade">
				  <div class="modal-dialog">
                  	<button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">×</span></button>
					<div class="modal-content">
						<h2><i class="fa fa-check"></i> Form created successfully  </h2>
					</div><!-- /.modal-content -->
				  </div><!-- /.modal-dialog -->
				</div><!-- /form-created-modal -->
                
				<div id="setting-saved" class="modal fade">
				  <div class="modal-dialog">
                  	<button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">×</span></button>
					<div class="modal-content">
						<h2><i class="fa fa-check"></i>Settings have been saved </h2>
					</div><!-- /.modal-content -->
				  </div><!-- /.modal-dialog -->
				</div><!-- /reset-status -->
				<?php require_once( wpda_form_PLUGIN_DIR .'/wpdevart-layout/help.php');?>
				<div class="tab-content wpdevart-tabs"> 
					<div role="tabpanel" class="tab-pane fade active in" id="add-new">
					  <a href="#" class="btn pull-right fields-info" data-toggle="modal" data-target="#fields-details"><i class="fa fa-question-circle"></i></a>
					   <h1>Edit</h1>
						<?php
						// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Form ID used to load the page.
						$form_id = isset( $_GET['form_id'] ) ? absint( $_GET['form_id'] ) : 0;
						// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom table.
						if ( $form_id && ! $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$wpdb->wpda_form_forms} WHERE id = %d", $form_id ) ) ) {
							$form_id = 0;
						}
						if ( $form_id ) {
							// Save the form.
							if ( isset( $_POST['btn_save_wpdevart_form'], $_POST['wpdevart_form_add_edit_new_nonce_name'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['wpdevart_form_add_edit_new_nonce_name'] ) ), 'wpdevart_form_add_edit_new_nonce_value' ) ) {
								$update_flag = wpda_form_handle_edit_form( $form_id ) ? 1 : 0;
							}

							// Current settings of the form.
							// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom table.
							$form_meta = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$wpdb->wpda_form_forms} WHERE id = %d", $form_id ) );
							$params    = json_decode( (string) $form_meta->params, true );
							if ( ! is_array( $params ) ) {
								$params = array();
							}
							$form_name             = wp_unslash( (string) $form_meta->name );
							$email_receiver        = wp_unslash( (string) wpda_form_param( $params, 'email_receiver' ) );
							$email_subject         = wp_unslash( (string) wpda_form_param( $params, 'email_subject' ) );
							$success_msg           = wp_unslash( (string) wpda_form_param( $params, 'success_msg' ) );
							$email_body_bottom_msg = wp_unslash( (string) wpda_form_param( $params, 'email_body_bottom_msg' ) );
							$failure_msg           = wp_unslash( (string) wpda_form_param( $params, 'failure_msg' ) );
							// Where submissions go: 1 = back-end and e-mail, 2 = only back-end, 3 = only e-mail.
							$get_submissions_on = (string) wpda_form_param( $params, 'get_submissions_on', '1' );
							if ( ! is_numeric( $get_submissions_on ) ) {
								$get_submissions_on = '1';
							}
							$sending_mail_via = (string) wpda_form_param( $params, 'sending_mail_via', 'phpmailer' );
							$smtp_host        = wp_unslash( (string) wpda_form_param( $params, 'smtp_host' ) );
							$smtp_port        = wp_unslash( (string) wpda_form_param( $params, 'smtp_port' ) );
							$smtp_auth_method = (string) wpda_form_param( $params, 'smtp_auth_method', 'none' );
							$smtp_username    = wp_unslash( (string) wpda_form_param( $params, 'smtp_username' ) );
							$smtp_password    = (string) wpda_form_param( $params, 'smtp_password' );
							$email_from_name  = wp_unslash( (string) wpda_form_param( $params, 'email_from_name' ) );
							$email_from_email = wp_unslash( (string) wpda_form_param( $params, 'email_from_email' ) );

							// Extra settings.
							$error_mgs_heading               = wp_unslash( (string) wpda_form_param( $params, 'error_mgs_heading' ) );
							$field_required_msg              = wp_unslash( (string) wpda_form_param( $params, 'field_required_msg' ) );
							$recaptcha_mismatch_error        = wp_unslash( (string) wpda_form_param( $params, 'recaptcha_mismatch_error' ) );
							$upload_btn_label                = wp_unslash( (string) wpda_form_param( $params, 'upload_btn_label' ) );
							$upload_file_size_error_msg      = wp_unslash( (string) wpda_form_param( $params, 'upload_file_size_error_msg' ) );
							$upload_file_extension_error_msg = wp_unslash( (string) wpda_form_param( $params, 'upload_file_extension_error_msg' ) );
							?>
								<div id="addNewForm" class="generalForm">
									<div class="row">
										<div class="col-sm-4">
											<div class="form-group">
												<label>Form name</label>
												<input type="text" class="form-control" name="form_name"  value="<?php echo esc_attr( $form_name ); ?>" placeholder="Form name"/>
											</div><!-- form-group-->
										</div>
										<div class="col-sm-4">
											<div class="form-group">
												<label>Shortcode</label>
												<input type="text" class="form-control"  placeholder="Shortcode" 
												value="[wpdevart_forms id=<?php echo esc_attr( $form_id ); ?>]" onclick="this.select()" data-trigger="focus" data-toggle="tooltip"  data-placement="bottom" data-title="Copy this shortcode and paste it anywhere you want to display this form." readonly/>
											</div><!-- form-group-->
										</div>
										<div class="col-sm-2" >
										<button class="btn btn-setting" type="button" data-toggle="collapse" data-target="#settings1" aria-expanded="false" aria-controls="settings1">Settings <i class="fa fa-plus margin-left-5"></i></button>
										</div>
                                        
                                        <div class="col-sm-2">
										<button    class="btn btn-setting" type="button" data-toggle="collapse" data-target="#settings2" aria-expanded="false" aria-controls="settings2"> Extras <i class="fa fa-plus margin-left-5"></i></button>
										</div>
                                        
										<div class="clearfix"></div> 
									</div>
									<div class="collapse" id="settings1">
										<div class="collapse-body">
											<div class="col-sm-6">
												<div class="form-group">
													<label>Recipient's email</label>
													<input name="email_receiver" value="<?php echo esc_attr( $email_receiver ); ?>" class="form-control"  placeholder="<?php echo esc_attr( get_option( 'admin_email' ) ); ?>" data-trigger="focus" data-toggle="tooltip" data-placement="bottom" data-title="On submitting this form ,its data will be sent to the email id provided in the recepient's email field."/>
												</div><!-- form-group-->
											</div>
											<div class="col-sm-6">
												<div class="form-group">
													<label>Subject</label>
													<input type="text" name="email_subject" value="<?php echo esc_attr( $email_subject ); ?>" class="form-control"  placeholder='Query from "<?php echo esc_attr( $form_name ); ?>" Form' data-trigger="focus" data-toggle="tooltip"  data-placement="bottom" data-title="Here you can provide the subject of the form."/>
												</div><!-- form-group-->
											</div>
                                            
                                            <div class="col-sm-12">
												<div class="form-group">
													<label>Append custom body message for email at bottom</label>
													<input type="text" name="email_body_bottom_msg" value="<?php echo esc_attr( $email_body_bottom_msg ); ?>" class="form-control"  placeholder="What message you want to append in email message body" data-trigger="focus" data-toggle="tooltip"  data-placement="bottom" data-title="What message you want to append in email message body"/>
												</div><!-- form-group-->
											</div>
											
											<div class="col-sm-6">
												<div class="form-group">
													<label>Success message</label>
													<input type="text" name="success_msg"  value="<?php echo esc_attr( $success_msg ); ?>" class="form-control"  placeholder="Form has been submitted successfully. We'll respond your request shortly. Thanks!" data-trigger="focus" data-toggle="tooltip" data-placement="bottom" data-title="This message will be shown at front end when form is being submitted successfully."/>
												</div><!-- form-group-->
                                                
												
												<div class="form-group">
                                                	<label>Form submissions should be received on</label>
                                                    <div class="wpdevart-select">
														<select name="get_submissions_on" class="form-control">
														  <option  value="1" <?php selected($get_submissions_on, '1') ?>>Backend & Email</option>
                                                          <option  value="2" <?php selected($get_submissions_on, '2') ?>>Only Backend </option>
                                                          <option  value="3" <?php selected($get_submissions_on, '3') ?>>Only Email</option>
                                                    	</select>
                                                	</div>
                                                </div>
                                                <div class="form-group text-left">
                                                    <input type="checkbox"   name="isRequiredEmailSubmitUrlRedirect"  id="isRequiredEmailSubmitUrlRedirect" class="wpdevart_pro cboc-content" value="1">
                                                    <label for="isRequiredEmailSubmitUrlRedirect"><span></span> Redirect URL (PRO)</label>
                                                </div>
                                                
												<div class="toggle radio-url email_submit_redirect_url" >
													<div class="form-group">
														<label>Redirect URL </label>
														<input type="text" name="email_submit_redirect_url" value="#" class="form-control"  placeholder="http://example-website.com/specific-page/" data-trigger="focus" data-toggle="tooltip"  data-placement="bottom" data-title="If you want to redirect user to some other url after form submission then you can opt for yes and it will toggle a filed for url address." />
													</div><!-- form-group-->
												</div>
                                                
											</div>
											<div class="col-sm-6">
												<div class="form-group">
													<label>Failure message</label>
													<input type="text" name="failure_msg" value="<?php echo esc_attr( $failure_msg ); ?>" class="form-control"  placeholder="There was a problem sending email. Please try again later. Thanks!" data-trigger="focus" data-toggle="tooltip" data-placement="bottom" data-title="In case of failure this message will be shown at frontend."/>
												</div><!-- form-group-->
												<div class="form-group">
                                                	
													<label>Select front-end template skin <span class="wpdevart_pro_span">(PRO)</span></label>
                                                    	<div class="wpdevart-select">
                                                        	<select name="frontend_template" class="form-control wpdevart_pro">
                                                               <option  value="default"> Default</option>
                                                           <option  value="default_inline"> Default Inline</option>
                                                   		  <option  value="default_rounded"> Default - rounded fields</option>
                                                   		  <option  value="default_full_rounded"> Default - full rounded fields</option>      
                                                    	  <option  value="dark_small" >Dark - small size fields</option>
														  <option  value="dark_medium">Dark - medium size fields</option>
														  <option  value="dark_large" >Dark - large size fields</option>
														  <option  value="dark_inline_small">Dark Inline - small size fields</option>
														  <option  value="dark_inline_medium">Dark Inline - medium size fields</option>
														  <option  value="dark_inline_large">Dark Inline - large size fields</option>
                                                    	  <option  value="light_small" >Light - small size fields</option>
														  <option  value="light_medium">Light - medium size fields</option>
														  <option  value="light_large">Light - large size fields</option>
														  <option  value="light_inline_small" >Light Inline - small size fields</option>
														  <option  value="light_inline_medium">Light Inline - medium size fields</option>
														  <option  value="light_inline_large" >Light Inline - large size fields</option>
														  <option  value="green_small" >Green - small size fields</option>
                                                          <option  value="green_medium" >Green - medium size fields</option>
                                                          <option  value="green_large" >Green - large size fields</option>
                                                          <option  value="green_inline_small" >Green Inline - small size fields</option>
                                                          <option  value="green_inline_medium">Green Inline - medium size fields</option>
                                                          <option  value="green_inline_large" >Green Inline - large size fields</option>
                                                          <option  value="purple_small" >Purple - small size fields</option>
                                                          <option  value="purple_medium">Purple - medium size fields</option>
                                                          <option  value="purple_large">Purple - large size fields</option>
                                                          <option  value="purple_inline_small" >Purple Inline - small size fields</option>
                                                          <option  value="purple_inline_medium" >Purple Inline - medium size fields</option>
                                                          <option  value="purple_inline_large" >Purple Inline - large size fields</option>
                                                          <option  value="newsletter">Newsletter - inline fields</option>
                                                    	</select>
                                                    </div>
												</div>
												
                                                <div class="after_submit_hide_form"  >
                                                    <div class="form-group text-left">
                                                        <input type="checkbox" name="after_submit_hide_form" id="after_submit_hide_form" class="wpdevart_pro cboc-content" value="0">
                                                     	<label for="after_submit_hide_form"><span></span> Hide form after form submission(PRO)</label>
                                                    </div>
                                            	</div>
                                                
											</div>
                                            
                                            <div class="col-md-12">
                                            	<div class="form-group">
                                                    <input type="checkbox" name="isRequiredAutoResponder" id="isRequiredAutoResponder" class="wpdevart_pro cboc-content" value="1" >
                                                    <label for="isRequiredAutoResponder"><span></span>Enable auto responder?(PRO)</label>
                                                </div>												
                                            </div>                                            
											<div class="clearfix"></div>
											 <!-- mail sending type-->
                                            <div class="col-sm-6">										
												<div class="form-group">
													<label>Select mail server type</label>
                                                    <div class="wpdevart-select">
														<select name="sending_mail_via" class="form-control sending_mail_via_class">
														  <option <?php selected($sending_mail_via,"phpmailer"); ?>  value="phpmailer">PHPMailer</option>
                                                          <option <?php selected($sending_mail_via,"wp_mail"); ?> value="wp_mail">WordPress mail(wp_mail)</option>                                                   		 
                                                    	</select>
                                                	</div>
												</div>							
											</div>
                                            <div class="col-sm-12"></div>
											<div class="all_mail_config" style="">
												 <div class="col-sm-6 smtp_config" style="<?php echo $sending_mail_via=="wp_mail"?"display:none":""; ?>">	
													<div class="form-group">
														<label>SMTP Host</label>
														<input type="text" name="smtp_host" placeholder='Type SMTP Host' class="form-control" value="<?php echo esc_attr( $smtp_host ); ?>"/>
														<label>SMTP Port</label>
														<input type="text" name="smtp_port" placeholder='type SMTP Port' class="form-control" value="<?php echo esc_attr( $smtp_port ); ?>"/>
														<label>Encryption</label>
													   	<select name="smtp_auth_method" class="form-control smtp_auth_method_class">
														  <option <?php selected($smtp_auth_method,"none"); ?>  value="none">None</option>
                                                          <option <?php selected($smtp_auth_method,"ssl"); ?>  value="ssl">SSL</option>
                                                          <option <?php selected($smtp_auth_method,"tsl"); ?>  value="tsl">TLS</option>                                                                                                           		 
                                                    	</select>
                                                    	<div class="smtp_auth_config" style="<?php echo $smtp_auth_method=="none"?"display:none":""; ?>">
															<label>SMTP Username</label>
															<input type="text" name="smtp_username" placeholder='SMTP Username' class="form-control" value="<?php echo esc_attr( $smtp_username ); ?>"/>
															<label>SMTP Password</label>
															<input type="password" name="smtp_password" placeholder='SMTP Password' class="form-control" autocomplete="new-password" value="<?php echo esc_attr( $smtp_password ); ?>"/>
														</div>
                                                    </div><!-- form-group-->
												</div>
												 <div class="col-sm-6">	
													<div class="form-group">
                                                   		<label>From Name</label>
														<input type="text" name="email_from_name" placeholder='Type From Name' class="form-control" value="<?php echo esc_attr( $email_from_name ); ?>"/>
														<label>From Email</label>
														<input type="text" name="email_from_email" placeholder='Type From Email' class="form-control" value="<?php echo esc_attr( $email_from_email ); ?>"/>
                                                    </div><!-- form-group-->
												</div>
											</div>                                           
											<div class="clearfix"></div>
											<div class="col-sm-12"> 
												<button class="btn btn-default pull-right margin-left-10" type="button" data-toggle="collapse" data-target="#settings1" aria-expanded="false" aria-controls="settings1">Close</button>
												<!--<a href="#" class="btn green pull-right" data-toggle="modal" data-target="#setting-saved">Save</a>-->
												<input type="submit"  class="btn green pull-right" value="save" name="btn_save_wpdevart_form" />
												
											</div>
											<div class="clearfix margin-bottom-20"></div>
										</div>
									</div>
                                    
                                    <div class="clearfix"></div>
                                    
                                    
                                    <div class="collapse" id="settings2">
                                        <div class="collapse-body">
                                        
                                        	<div class="alert alert-warning">
                                                Customize error/success messages in your own language. Helpful for multi-language forms.
                                            </div>
                                            
                                            <div class="col-sm-6">
                                                <div class="form-group">
                                                    <label>Error message text</label>
                                                    <input type="text" name="error_mgs_heading" value='<?php echo esc_attr( $error_mgs_heading ); ?>' class="form-control"  placeholder='Please fix the following error(s)' data-trigger="focus" data-toggle="tooltip"  data-placement="bottom" data-title="Please fix the following error(s)"/>
                                                </div><!-- form-group-->
                                            </div>
                                            <div class="col-sm-6">
                                                <div class="form-group">
                                                    <label>Message for the Required Field</label>
                                                    <input type="text" name="field_required_msg" value='<?php echo esc_attr( $field_required_msg ); ?>' class="form-control"  placeholder='Field is required for label:' data-trigger="focus" data-toggle="tooltip"  data-placement="bottom" data-title="Field is required for label:"/>
                                                </div><!-- form-group-->
                                            </div>
                                            <div class="clearfix"></div>
                                             
                                             <div class="col-sm-6">
                                                <div class="form-group">
                                                    <label>ReCaptch mis-match error</label>
                                                    <input type="text" name="recaptcha_mismatch_error" value="<?php echo esc_attr( $recaptcha_mismatch_error ); ?>" class="form-control"  placeholder="Upload" data-trigger="focus" data-toggle="tooltip" data-placement="bottom" data-title="What message to show if reCapcha value was mis-matched"/>
                                                </div><!-- form-group-->
                                            </div>
                                            <div class="col-sm-6">
                                                <div class="form-group">
                                                    <label>Upload button label.<span class="wpdevart_pro_span"> (PRO)</span></label>
                                                    <input type="text" name="upload_btn_label" value="Upload" class="wpdevart_pro form-control"  placeholder="Upload" data-trigger="focus" data-toggle="tooltip" data-placement="bottom" data-title="What should be the label for upload file button"/>
                                                </div><!-- form-group-->
                                            </div>
                                            <div class="clearfix"></div>
                                            
                                             
                                            
                                            <div class="col-sm-6">
                                                <div class="form-group">
                                                    <label>Upload file size error message <span class="wpdevart_pro_span"> (PRO)</span></label>
                                                    <input type="text" name="upload_file_size_error_msg" value='File size is greater than allowed upload limit' class="wpdevart_pro form-control"  placeholder='File size is greater than allowed upload limit' data-trigger="focus" data-toggle="tooltip"  data-placement="bottom" data-title="File size is greater than allowed upload limit"/>
                                                </div><!-- form-group-->
                                            </div>
                                            <div class="col-sm-6">
                                                <div class="form-group">
                                                    <label>Upload file extension error <span class="wpdevart_pro_span"> (PRO)</span></label>
                                                    <input type="text" name="upload_file_extension_error_msg" value='File extension not allowed.' class="wpdevart_pro form-control"  placeholder="File extension not allowed" data-trigger="focus" data-toggle="tooltip" data-placement="bottom" data-title="File extension not allowed"/>
                                                </div><!-- form-group-->
                                            </div>
                                           
                                            <div class="clearfix"></div>
                                            
                                            <div class="col-sm-12"> 
                                                <button class="btn btn-default pull-right margin-left-10" type="button" data-toggle="collapse" data-target="#settings1" aria-expanded="false" aria-controls="settings1">Close</button>
                                                <!--<a href="#" class="btn green pull-right" data-toggle="modal" data-target="#setting-saved">Save</a>-->
                                                <input type="submit"  class="btn green pull-right" value="save" name="btn_save_wpdevart_form" />
        
                                            </div>
                                            <div class="clearfix margin-bottom-20"></div>
                                        </div>
                                    </div>
                                    
                                    
                                    
                                    
									<div class="clearfix margin-bottom-30"></div> 
									
									<div class="addForms">
										<div class="col-sm-1 order hidden-xs"><span >#</span></div>
										<div class="col-sm-3 col-md-3  hidden-xs padding-left-0"><label>Label</label></div>
                                        <div class="col-md-3 col-sm-3  hidden-xs padding-left-0 padding-right-0"><label>Placeholder</label></div>
										<div class="col-md-2 col-sm-2  hidden-xs padding-left-0"><label>Input Type</label></div>
										<div class="col-md-2 col-sm-2  hidden-xs padding-left-0"><label>Required</label></div>
										<div class="col-md-1 col-sm-1  hidden-xs btn-actions"><label>Actions</label></div>
										<div class="clearfix border-bottom-white"></div>
										<ul class="sortable list-unstyled">
											<?php 
											//Getting all the fields for current form from db except advanced fields (cpatch,reset,cancel) and submit button having position 9999
											$form_fields = $wpdb->get_results($wpdb->prepare("SELECT * FROM {$wpdb->wpda_form_fields} WHERE fk_form_id = %d AND position!=9999 ORDER BY position",$form_id)); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom table.
											$i=1;
											if(count($form_fields)>0) {
												 foreach ($form_fields as $form_field) {
												  $form_field->label = wp_unslash( (string) $form_field->label );
												  $form_field->placeholder = wp_unslash( (string) $form_field->placeholder );
												  
												  $box_class= ($i%2 == 0) ? "bg-even":" bg-odd";
												  ?>
													<li id="li_<?php echo esc_attr( $i ); ?>_<?php echo esc_attr( $form_field->id ); ?>" class="ui-state-default ">
													<div class="addFormBox  <?php echo esc_attr( $box_class ); ?>"  id="addForm-<?php echo esc_attr( $i ); ?>">
														<div class="col-sm-1 order"><span><?php echo esc_attr( $i ); ?></span><input type="hidden" name="position_<?php echo esc_attr( $i ); ?>_<?php echo esc_attr( $form_field->id ); ?>"/></div>
														<div class="col-sm-3 col-md-3 padding-left-0">
															<div class="form-group">
																<input type="text" class="form-control"  placeholder="Label" name="label_<?php echo esc_attr( $i ); ?>_<?php echo esc_attr( $form_field->id ); ?>" value="<?php echo esc_attr( $form_field->label ); ?>"/>
															</div><!-- form-group-->
														</div>
                                                        <div class="col-md-3 col-sm-3 padding-right-0 padding-left-0 ">
                                                        	<input type="text" class="form-control"  name="placeholder_<?php echo esc_attr( $i ); ?>_<?php echo esc_attr( $form_field->id ); ?>" data-attr = "Placeholder" placeholder="Placeholder" value="<?php echo esc_attr( $form_field->placeholder ); ?>"/>
                                                        </div>
														<div class="col-md-3 col-sm-3 padding-0">
															<div class="form-group wpdevart-select">
															<select name="fieldtype_<?php echo esc_attr( $i ); ?>_<?php echo esc_attr( $form_field->id ); ?>" class="form-control bs-select">
															 <!-- <option>Select Input Type</option> -->
															  <option value="text"     		<?php if($form_field->fieldtype == "text" )			echo "selected";	?> >	Text Field		</option>
															  <option value="email"    		<?php if($form_field->fieldtype == "email")			echo "selected";	?> >	Email			</option>
															  <option value="url"      		<?php if($form_field->fieldtype == "url")			echo "selected"; 	?> >	URL				</option>
															  <option value="number"   		<?php if($form_field->fieldtype == "number")		echo "selected";	?> >	Number			</option>
                                                              <option value="tel"     		<?php if($form_field->fieldtype == "tel")			echo "selected";	?> >	Telephone Number</option>
															  <option value="date"    	 	<?php if($form_field->fieldtype == "date")   		echo "selected";	?> >	Date/Calendar	</option>
															  <option value="file" <?php echo ( 'file' === $form_field->fieldtype ) ? 'selected' : 'disabled'; ?>>	Upload File(PRO)		</option>
															  <option value="password" 		<?php if($form_field->fieldtype == "password") 		echo "selected";	?> >	Password		</option>
															  <option value="textarea" 		<?php if($form_field->fieldtype == "textarea")		echo "selected";	?> >	Text Area		</option>
															  <option value="radio"    		<?php if($form_field->fieldtype == "radio")			echo "selected";	?> >	Radio Buttons 	</option>
															  <option value="checkbox" 		<?php if($form_field->fieldtype == "checkbox")		echo "selected";	?> >	Check Boxes		</option>
															  <option value="options_list"  <?php if($form_field->fieldtype == "options_list") 	echo "selected";	?> >	Dropdown List	</option>
                                                              <option value="heading" 		<?php if($form_field->fieldtype == "heading") 		echo "selected"; 	?> >	Heading			</option>
                                                              <option value="separator" 	<?php if($form_field->fieldtype == "separator")		echo "selected"; 	?> >	Separator/Divider</option>
															  <option value="recaptcha" 	<?php if($form_field->fieldtype == "recaptcha")		echo "selected"; 	?> >	reCaptcha		 </option>
															  <option value="googlemap" <?php echo ( 'googlemap' === $form_field->fieldtype ) ? 'selected' : 'disabled'; ?>>	Google Map(PRO)		 </option>
                                                              <option value="googlerecaptcha" <?php echo ( 'googlerecaptcha' === $form_field->fieldtype ) ? 'selected' : 'disabled'; ?>>Google reCAPTCHA(PRO)</option>
                                                            </select>    
														  </div><!-- form-group-->   
														</div>
														
														<div class="col-md-1 col-sm-1 padding-right-0">
														   <div class="form-group">
															<input type="checkbox"  name="isRequired_<?php echo esc_attr( $i ); ?>_<?php echo esc_attr( $form_field->id ); ?>" <?php if($form_field->is_required == 1) echo "checked"; ?> value="1" id="addForm-check-<?php echo esc_attr( $i ); ?>" value="1"  class='is-required'/><label for="addForm-check-<?php echo esc_attr( $i ); ?>"><span></span> Yes</label>
                                                            	<span class="pull-right btn-actions padding-left-0"> 
																	<a class="btn green deleteMainField" name="delMainField_<?php echo esc_attr( $form_field->id ); ?>" data-toggle="modal" data-target="#delete-field-modal" href="javascript:void(0)"><i class="fa fa-trash"></i></a>
																</span>
														   </div><!-- form-group-->
														</div>
														
														<div class="draggable-handle"><i class="fa fa-arrows-v"></i></div>
														<div class="clearfix"></div>
														
														<div class="newFields">
														<?php 
														 $form_subfields=wpda_form_has_subfield($form_field, $form_id);
														 $j=1;
                                                         $temp_counter = 0;
                                                         $subli=0;
														 if($form_subfields) { 
															foreach($form_subfields as $form_subfield) {
																$form_subfield->label = wp_unslash( (string) $form_subfield->label );
																if($form_field->fieldtype == "radio" ) {?>
																	<div  class='formField'>
																	   <div class='col-sm-1'></div>
																	   <div class='col-sm-1 col-xs-1 order'><span><?php echo esc_attr( $i ); ?>-<?php echo esc_attr( $j ); ?></span></div>
																	   <div class='col-xs-5'>
																		 <div class='form-group'>
																			<input type='text' id="formField-<?php echo esc_attr( $i ); ?>-<?php echo esc_attr( $j ); ?>" class='form-control' name="sublabel_<?php echo esc_attr( $i ); ?>_<?php echo esc_attr( $form_subfield->id ); ?>[]" value="<?php echo esc_attr( $form_subfield->label ); ?>" placeholder='Radio Button Label'/>
																		 </div><!-- form-group-->
																	   </div>
																	   <div class='col-sm-3 padding-left-0'>
																	   <div class='form-group'>
																		   <input type='radio'  name="isDefaultRadio_<?php echo esc_attr( $i ); ?>"  id="newForm-radio-<?php echo esc_attr( $i ); ?>-<?php echo esc_attr( $j ); ?>" value="<?php echo esc_attr( $j - 1 ); ?>" <?php  if($form_subfield->selected_value == 1) echo "checked";?>/>
																		   <label for='newForm-radio-<?php echo esc_attr( $i ); ?>-<?php echo esc_attr( $j ); ?>'><span></span>Default checked</label>
																		   </div></div>
																		   <div class='col-md-2 col-sm-2 col-xs-12 btn-actions'>
																		   <a class='pull-left btn red  delGMSubField' name="delSubField_<?php echo esc_attr( $form_subfield->id ); ?>" data-toggle="modal" data-target="#delete-subfield-modal"><i class='fa fa-trash'></i></a>
																		   <a class='pull-left btn blue addNewRadio'><i class='fa fa-plus'></i></a>
																		   </div>
																		   <div class='clearfix'>
																	  </div>
																	</div>
																<?php
																}
																if($form_field->fieldtype == "checkbox" ) {?>
																  <div  class='formField'>
																  <div class='col-sm-1'></div>
																  <div class='col-sm-1 col-xs-1 order'><span><?php echo esc_attr( $i ); ?>-<?php echo esc_attr( $j ); ?></span></div>
																  <div class='col-xs-5'>
																	<div class='form-group'>
																		<input type='text' id="formField-<?php echo esc_attr( $i ); ?>-<?php echo esc_attr( $j ); ?>" class='form-control' name="sublabel_<?php echo esc_attr( $i ); ?>_<?php echo esc_attr( $form_subfield->id ); ?>[]" placeholder='Checkbox Label' value="<?php echo esc_attr( $form_subfield->label ); ?>"/>
																	</div><!-- form-group-->
																  </div>
																  <div class='col-sm-3 padding-left-0'>
																	<div class='form-group'>
																		<input type='checkbox'  name="isCheckedCheckbox_<?php echo esc_attr( $i ); ?>[]" id='newForm-check-<?php echo esc_attr( $i ); ?>-<?php echo esc_attr( $j ); ?>' value='<?php echo esc_attr( $j - 1 ); ?>' <?php  if($form_subfield->selected_value == 1) echo "checked";?> />
																		<label for='newForm-check-<?php echo esc_attr( $i ); ?>-<?php echo esc_attr( $j ); ?>'><span></span>Default checked</label>
																	</div>
																  </div>
																 <div class='col-md-2 col-sm-2 col-xs-12 btn-actions'>
																	<a class='pull-left btn blue deleteSubField' name="delSubField_<?php echo esc_attr( $form_subfield->id ); ?>" data-toggle="modal" data-target="#delete-subfield-modal"><i class='fa fa-trash'></i></a>
																	<a class='pull-left btn blue addNewCheck'><i class='fa fa-plus'></i></a>
																 </div><div class='clearfix'>
																 </div>
																 </div>
																<?php
																}
																if($form_field->fieldtype == "options_list" ) {?>
																	 <div  class='formField'>
																		<div class='col-sm-1'></div>
																		<div class='col-sm-1 col-xs-1 order'><span><?php echo esc_attr( $i ); ?>-<?php echo esc_attr( $j ); ?></span>
																		</div>
																		<div class='col-xs-5'>
																			<div class='form-group'>
																				<input type='text' id='formField-<?php echo esc_attr( $i ); ?>-<?php echo esc_attr( $j ); ?>' class='form-control' name='sublabel_<?php echo esc_attr( $i ); ?>_<?php echo esc_attr( $form_subfield->id ); ?>[]' value="<?php echo esc_attr( $form_subfield->label ); ?>" placeholder='Option Label'/>
																			</div><!-- form-group-->
																		</div><div class='col-sm-3 padding-left-0'>
																		<div class='form-group'>
																		
																			<input type='radio'  name='isDefaultOption_<?php echo esc_attr( $i ); ?>' id='newForm-option-<?php echo esc_attr( $i ); ?>-<?php echo esc_attr( $j ); ?>' value='<?php echo esc_attr( $j - 1 ); ?>' <?php  if($form_subfield->selected_value == 1) echo "checked";?> />
																			<label for='newForm-option-<?php echo esc_attr( $i ); ?>-<?php echo esc_attr( $j ); ?>'><span></span>Default selected</label>
																			</div>
																		</div>
																		<div class='col-md-2 col-sm-2 col-xs-12 btn-actions'>
																			<a class='pull-left btn red deleteSubField' name="delSubField_<?php echo esc_attr( $form_subfield->id ); ?>" data-toggle="modal" data-target="#delete-subfield-modal"><i class='fa fa-trash'></i></a>
																			<a class='pull-left btn blue addNewOption'><i class='fa fa-plus'></i></a>
																		</div>
																	   <div class='clearfix'>
																	   </div>
																	 </div>
																
																 <?php
																}	 
                                                               
                                                               
                                                                
																$j++;
                                                                
															}
														 }
														?>
														</div><!--class="newFields" -->
														
													</div><!-- addFormBox -->
													<div class="clearfix"></div>
												  </li>
												 <div class="clearfix"></div>
												 <?php $i++; 
												 } //foreach ?>
											  <?php 
											} ?>
										</ul>
									</div>
									<?php
										 
									 //getting the form submit button and advanced options
									 
									 $form_fields_submit_btn_label = $wpdb->get_var( $wpdb->prepare("SELECT label FROM {$wpdb->wpda_form_fields} WHERE fk_form_id = %d  AND fieldtype='submit'",$form_id)   ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom table.
									 
									 $form_fields_submit_btn_label = wp_unslash( (string) $form_fields_submit_btn_label );
									 									 
									 $reset_btn_required = $wpdb->get_var($wpdb->prepare("SELECT is_required FROM {$wpdb->wpda_form_fields} WHERE fk_form_id = %d AND fieldtype='reset'",$form_id)  ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom table.
									 $reset_btn_required = $reset_btn_required;
									 
									 $reset_btn_label = $wpdb->get_var($wpdb->prepare("SELECT label FROM {$wpdb->wpda_form_fields} WHERE fk_form_id = %d  AND fieldtype='reset'",$form_id)   ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom table.
									 $reset_btn_label = wp_unslash( (string) $reset_btn_label );
									
									 
									 
									 $cancel_btn_required = $wpdb->get_var($wpdb->prepare("SELECT is_required FROM {$wpdb->wpda_form_fields} WHERE fk_form_id = %d  AND fieldtype='cancel'",$form_id)   ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom table.
									 $cancel_btn_required = $cancel_btn_required;
									 
									 $cancel_btn_label = $wpdb->get_var($wpdb->prepare("SELECT label FROM {$wpdb->wpda_form_fields} WHERE fk_form_id = %d AND fieldtype='cancel'",$form_id)   ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom table.
									 $cancel_btn_label = wp_unslash( (string) $cancel_btn_label );
								
									
									
									 $cancel_redirect_url = $wpdb->get_var($wpdb->prepare("SELECT selected_value FROM {$wpdb->wpda_form_subfields} WHERE fk_form_id = %d  AND label='cancellation_url' ",$form_id)); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom table.
									 $cancel_redirect_url = wp_unslash( (string) $cancel_redirect_url );
									  
								   ?>
									<div class="row">
										<div class="col-sm-4">
											<div class="form-group">
												<label >Type the Submit Button Text</label>
												<input type="text" class="form-control"  name="submit_btn_label" value="<?php echo esc_attr( $form_fields_submit_btn_label ); ?>" placeholder="Enter Submit Button Label"/>
											</div><!-- form-group-->
											<div class="margin-bottom-15"></div>
											<input type="submit" name="btn_save_wpdevart_form" class="btn btn-lg green" value="SAVE FORM"/>
										</div>
										<div class="col-sm-8">
                                        	<button class="pull-right btn btn-sm btn-default addNewFormRow margin-bottom-10 margin-top-10"><i class="fa fa-plus"></i> Add New Field</button>
                                            <div class="clearfix"></div>
											<button class="btn btn-setting btn-setting-1 pull-right" type="button" data-toggle="collapse" data-target="#settings3" aria-expanded="false" aria-controls="settings3">Advanced Options <i class="fa fa-plus margin-left-5"></i></button>
											<div class="clearfix"></div>
											<div class="collapse" id="settings3">
												<div class="collapse-body">
													<div class="col-sm-12">
														<div class="form-group">
															<label class="col-sm-8 padding-left-0">Display the Reset Button</label>
															<div class="col-sm-4 padding-right-0 padding-left-0">
																<input type="radio"  name="reset" <?php if($reset_btn_required == 1) echo "checked"; ?> class="radio_1 reset-btn" id="reset-btn-1" value="1"/><label for="reset-btn-1"><span></span> Yes</label>                             
																<input type="radio"  name="reset" <?php if($reset_btn_required == 0) echo "checked"; ?> class="radio_2 reset-btn" id="reset-btn-2" value="0" /><label for="reset-btn-2"><span></span> No</label>           
															</div>        
														</div><!-- form-group-->
													</div>
                                                    
                                                    <div class="col-sm-12">
                                                        <div class="toggle styling-none reset-btn row">
                                                            <div class="col-sm-12">
                                                                <div class="form-group">
                                                                    <label>Type the text for the Reset Button</label>
                                                                    <input type="text" name="reset_btn_label"  class="form-control"  value="<?php echo esc_attr( $reset_btn_label ); ?>" <?php if($reset_btn_required == 1) {echo 'required';} ?>  placeholder="Reset" />
                                                                </div><!-- form-group-->
                                                            </div>
                                                            <div class="clearfix"></div>
                                                        </div><!-- toggle-->
                                                	</div>
                                                    <div class="clearfix"></div>
                                                    
													<div class="col-sm-12">
														<div class="form-group">
															<label class="col-sm-8 padding-left-0">Display the Cancel/Close button</label>
															<div class="col-sm-4 padding-right-0 padding-left-0">
                                                                <input type="radio"  name="cancel" <?php if($cancel_btn_required == 1) echo "checked"; ?>  class="radio_1 cancel-btn"  name="forms-radio-cancel" id="forms-radio-cancel-yes" value="1"/><label for="forms-radio-cancel-yes"><span></span> Yes</label>
                                                                <input type="radio"  name="cancel"  <?php if($cancel_btn_required == 0) echo "checked"; ?> class="radio_2 cancel-btn" name="forms-radio-cancel" id="forms-radio-cancel-no" value="0" /><label for="forms-radio-cancel-no" ><span></span> No</label>
															</div>
														</div><!-- form-group-->
													</div>
													<div class="clearfix"></div>
													 <div class="col-sm-12">
															<div class="toggle styling-none cancel-btn row">
																<div class="col-sm-12">
																	<div class="form-group">
																		<label>Type the text for the Cancel Button</label>
																		<input type="text"  name="cancel_btn_label" value="<?php echo esc_attr( $cancel_btn_label ); ?>" <?php if($cancel_btn_required == 1) {echo "required";} ?>  class="form-control"  placeholder="Cancle"/>
																	</div><!-- form-group-->
																</div>
																<div class="col-sm-12">
																	<div class="form-group">
																		<label>After cancellation, redirect URL to a specific location</label>
																		<input  type="text" name="cancel_redirect_url" value="<?php echo esc_attr( '' !== $cancel_redirect_url ? $cancel_redirect_url : '#' ); ?>" <?php if($cancel_btn_required == 1) {echo "required";} ?> class="form-control"  placeholder="http://www.example.com"/>
																	</div><!-- form-group-->
																</div>
																<div class="clearfix"></div>
															</div><!-- toggle-->
														</div>
													 <div class="clearfix"></div>
												</div>
											</div>
										</div>                                       
									</div>
								</div></div><!-- / add-new --></div><!-- .tab-content -->
						 <?php } else {echo "please specify form id ";} ?>
			</main><!-- / main .pull-left -->
			<div class="clearfix"></div>
		</div><!-- / .options-area -->
		<?php require_once( wpda_form_PLUGIN_DIR .'/wpdevart-layout/footer.php');
		wp_nonce_field( 'wpdevart_form_add_edit_new_nonce_value','wpdevart_form_add_edit_new_nonce_name' );
		?>
	</form><!-- #wpdevart-general-form -->
  </div><!-- / #wpdevart-forms -->
</div><!-- / wpdevart -->
<?php
// Messages after the form was created or updated (shown by assets/wpdevart.js).
if ( get_transient( 'wpda_form_form_created_flag' ) ) {
	delete_transient( 'wpda_form_form_created_flag' );
	echo '<span data-wpda-show-modal="form-created-modal"></span>';
}
if ( 1 === $update_flag ) {
	echo '<span data-wpda-show-modal="update-status"></span>';
}