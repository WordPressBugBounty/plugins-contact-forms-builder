<?php
/**
 * Add New Form page.
 *
 * The form is saved by wpda_form_handle_add_new_form() (wpdevart-inc/form-save.php)
 * before this page is printed, then the browser is sent to the edit page.
 *
 * @package WpDevArt Contact Forms
 * @since	1.0
 */
if ( ! defined( 'ABSPATH' ) ) exit;
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- This template is included inside a class method; its variables are local.
if ( ! current_user_can( 'manage_options' ) ) exit;
?>
     <div id="wpdevart">
     <div id="wpdevart-forms">
        <form class="wpdevart-general-form" method="post" action="#">
           <?php require_once( wpda_form_PLUGIN_DIR .'/wpdevart-layout/header.php');?>
			<?php require_once( wpda_form_PLUGIN_DIR .'/wpdevart-layout/sidebar.php');?>
                <main class="pull-left">
                    <div id="update-status" class="modal fade">
                      <div class="modal-dialog">
                      	<button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">×</span></button>
                        <div class="modal-content">
                            <h2><i class="fa fa-check"></i>Options Saved </h2>
                        </div><!-- /.modal-content -->
                      </div><!-- /.modal-dialog -->
                    </div><!-- /update-status -->
                    <div id="reset-status" class="modal fade">
                      <div class="modal-dialog">
                      	<button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">×</span></button>
                        <div class="modal-content">
                            <h2><i class="fa fa-check"></i>Settings have been reset </h2>
                        </div><!-- /.modal-content -->
                      </div><!-- /.modal-dialog -->
                    </div><!-- /reset-status -->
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
                            <h1>Add New Form</h1>
                            <p class="successMessage"><i class="icon-check"></i>Form has been added successfully.</p>
                                <div id="addNewForm" class="generalForm">
                                	<div class="row">
                                        <div class="col-sm-4">
                                            <div class="form-group">
                                                <label>Form name</label>
                                                <input type="text" class="form-control" name="form_name" placeholder="Form name"/>
                                            </div><!-- form-group-->
                                        </div>
                                        <div class="col-sm-4">
                                            <div class="form-group">
                                              
                                              <label>Shortcode</label>
                                              <input type="text" class="form-control"  placeholder="Shortcode will be displayed here" value="" onclick="this.select()" data-trigger="focus" data-toggle="tooltip"  data-placement="bottom" data-title="Copy this shortcode and paste it anywhere you want to display this form." disabled="disabled"/>
                                             
                                             </div><!-- form-group-->
                                        </div>
                                        <div class="col-sm-2" >
                                        <button class="btn btn-setting" type="button"  data-toggle="collapse" data-target="#settings1" aria-expanded="false" aria-controls="settings1">Settings <i class="fa fa-plus margin-left-5"></i></button>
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
													<input name="email_receiver" value="<?php echo esc_attr( get_option('admin_email') );?>" class="form-control"  placeholder="<?php echo esc_attr( get_option('admin_email') );?>" data-trigger="focus" data-toggle="tooltip" data-placement="bottom" data-title="On submitting this form ,its data will be sent to the email id provided in the recepient's email field."/>
												</div><!-- form-group-->
											</div>
											<div class="col-sm-6">
												<div class="form-group">
													<label>Subject</label>
													<input type="text" name="email_subject" value='Query from "form name" Form' class="form-control"  placeholder='Query from "form name" Form' data-trigger="focus" data-toggle="tooltip"  data-placement="bottom" data-title="Here you can provide the subject of the form."/>
												</div><!-- form-group-->
											</div>
                                            <div class="col-sm-12">
												<div class="form-group">
													<label>Append custom body message for email at bottom</label>
													<input type="text" name="email_body_bottom_msg" value='<?php echo esc_attr( 'This e-mail was sent from "form name" Form created on  "' . get_bloginfo( 'name' ) . '" (' . get_site_url() . ')' ); ?>' class="form-control"  placeholder="What message you want to append in email message body" data-trigger="focus" data-toggle="tooltip"  data-placement="bottom" data-title="What message you want to append in email message body"/>
												</div><!-- form-group-->
											</div>
											<div class="col-sm-6">
												<div class="form-group">
													<label>Success message</label>
													<input type="text" name="success_msg"  value="Form has been submitted successfully. We'll respond your request shortly. Thanks!" class="form-control"  placeholder="Form has been submitted successfully. We'll respond your request shortly. Thanks!" data-trigger="focus" data-toggle="tooltip" data-placement="bottom" data-title="This message will be shown at front end when form is being submitted successfully."/>
												</div><!-- form-group-->
												
												<div class="form-group">
                                                    <label>Form submissions should be received on</label>
                                                    <div class="wpdevart-select">
														<select name="get_submissions_on" class="form-control">
														  <option  value="1">Back-end & Email</option>
                                                          <option  value="2">Only Back-end </option>
                                                          <option  value="3">Only Email</option>
                                                    	</select>
                                                	</div>
                                                </div>
												<div class="form-group text-left"> 
                                                     <input type="checkbox" name="isRequiredEmailSubmitUrlRedirect" id="isRequiredEmailSubmitUrlRedirect" class="wpdevart_pro cboc-content" value="1">
                                                    <label for="isRequiredEmailSubmitUrlRedirect"><span></span> Redirect URL (PRO)  </label>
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
													<input type="text" name="failure_msg" value="There was a problem sending email. Please try again later. Thanks!" class="form-control"  placeholder="There was a problem sending email. Please try again later. Thanks!" data-trigger="focus" data-toggle="tooltip" data-placement="bottom" data-title="In case of failure this message will be shown at front end."/>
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
												
												<div class="after_submit_hide_form toggle show-hide-message radio-url " style='display:block;' >
                                                    <div class="form-group text-left">
                                                     <input type="checkbox" name="after_submit_hide_form" id="after_submit_hide_form" class="wpdevart_pro cboc-content" value="0">
                                                     <label for="after_submit_hide_form"><span></span> Hide form after form submission(PRO)</label>
                                                    </div>
                                            	</div>
											</div>
                                            
                                            <div class="col-md-12">
                                            	<div class="form-group">
                                                    <input type="checkbox" name="isRequiredAutoResponder" id="isRequiredAutoResponder" class="wpdevart_pro cboc-content" value="1">
                                                    <label for="isRequiredAutoResponder"><span></span> Enable auto responder?(PRO)</label>
                                                </div>
												<div class="autoResponderToggle" style="display:none;">
													<div class="form-group">
														<label>Auto responder email subject</label>
														<input type="text" name="autoResponderSubject" placeholder='<?php echo esc_attr( 'Auto responder email subject "' . get_bloginfo( 'name' ) . '"' ); ?>' class="form-control"   data-trigger="focus" data-toggle="tooltip"  data-placement="bottom"  />
														<label>Auto responder message body</label>
                                                        <textarea name="autoResponderMessage" rows="3" placeholder='<?php echo esc_attr( 'This is acknowledgement of your form submission on "' . get_bloginfo( 'name' ) . '" (' . get_site_url() . ')' ); ?>&#013;&#013;Thanks' class="form-control autoResponderMessage"></textarea>
                                                    </div><!-- form-group-->
												</div>                                            
                                            </div>                                                                                        
											<div class="clearfix"></div>
											 <!-- mail sending type-->
                                            <div class="col-sm-6">										
												<div class="form-group">
													<label>Select mail server type</label>
                                                    <div class="wpdevart-select">
														<select name="sending_mail_via" class="form-control sending_mail_via_class">
														  <option  value="phpmailer">PHPMailer</option>
                                                          <option  value="wp_mail">WordPress mail(wp_mail)</option>                                                   		 
                                                    	</select>
                                                	</div>
												</div>							
											</div>
											<div class="col-sm-12"></div>
											<div class="all_mail_config" style="">
												 <div class="col-sm-6 smtp_config">	
													<div class="form-group">
														<label>SMTP Host</label>
														<input type="text" name="smtp_host" placeholder='Type SMTP Host' class="form-control"/>
														<label>SMTP Port</label>
														<input type="text" name="smtp_port" placeholder='type SMTP Port' class="form-control"/>
														<label>Encryption</label>
													   	<select name="smtp_auth_method" class="form-control smtp_auth_method_class">
														  <option  value="none">None</option>
                                                          <option  value="ssl">SSL</option>
                                                          <option  value="tsl">TLS</option>                                                                                                           		 
                                                    	</select>
                                                    	<div class="smtp_auth_config" style="display: none">
															<label>SMTP Username</label>
															<input type="text" name="smtp_username" placeholder='SMTP Username' class="form-control"/>
															<label>SMTP Password</label>
															<input type="password" name="smtp_password" placeholder='SMTP Password' class="form-control" autocomplete="new-password"/>
														</div>
                                                    </div><!-- form-group-->
												</div>
												 <div class="col-sm-6">	
													<div class="form-group">
                                                   		<label>From Name</label>
														<input type="text" name="email_from_name" placeholder='Type From Name' class="form-control"/>
														<label>From Email</label>
														<input type="text" name="email_from_email" placeholder='Type From Email' class="form-control"/>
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
                                                    <input type="text" name="error_mgs_heading" value='Please fix the following error(s)' class="form-control"  placeholder='Please fix the following error(s)' data-trigger="focus" data-toggle="tooltip"  data-placement="bottom" data-title="Please fix the following error(s)"/>
                                                </div><!-- form-group-->
                                            </div>
                                            <div class="col-sm-6">
                                                <div class="form-group">
                                                    <label>Message for the Required Field</label>
                                                    <input type="text" name="field_required_msg" value='Field is required for label:' class="form-control"  placeholder='Field is required for label:' data-trigger="focus" data-toggle="tooltip"  data-placement="bottom" data-title="Field is required for label:"/>
                                                </div><!-- form-group-->
                                            </div>
                                            <div class="clearfix"></div>
                                             
                                             <div class="col-sm-6">
                                                <div class="form-group">
                                                    <label>ReCaptch mis-match error</label>
                                                    <input type="text" name="recaptcha_mismatch_error" value="reCaptcha value mis-matched" class="form-control"  placeholder="Upload" data-trigger="focus" data-toggle="tooltip" data-placement="bottom" data-title="What message to show if reCapcha value was mis-matched"/>
                                                </div><!-- form-group-->
                                            </div>
                                            <div class="col-sm-6">
                                                <div class="form-group">
                                                    <label>Upload button label<span class="wpdevart_pro_span"> (PRO)</span></label>
                                                    <input type="text" name="upload_btn_label" value="Upload" class="wpdevart_pro form-control"  placeholder="Upload" data-trigger="focus" data-toggle="tooltip" data-placement="bottom" data-title="What should be the label for upload file button"/>
                                                </div><!-- form-group-->
                                            </div>
                                            <div class="clearfix"></div>
                                            
                                             
                                            
                                            <div class="col-sm-6">
                                                <div class="form-group">
                                                    <label>Upload file size error message</label>
                                                    <input type="text" name="upload_file_size_error_msg" value='File size is greater than allowed upload limit' class="form-control"  placeholder='File size is greater than allowed upload limit' data-trigger="focus" data-toggle="tooltip"  data-placement="bottom" data-title="File size is greater than allowed upload limit"/>
                                                </div><!-- form-group-->
                                            </div>
                                            <div class="col-sm-6">
                                                <div class="form-group">
                                                    <label>Upload file extension error</label>
                                                    <input type="text" name="upload_file_extension_error_msg" value="File extension not allowed." class="form-control"  placeholder="File extension not allowed" data-trigger="focus" data-toggle="tooltip" data-placement="bottom" data-title="File extension not allowed"/>
                                                </div><!-- form-group-->
                                            </div>
                                           
                                            <div class="clearfix"></div>
                                            
                                            
                                            
                                            
                                              
                                            <div class="col-sm-12"> 
                                                <button class="btn btn-default pull-right margin-left-10" type="button"  data-toggle="collapse" data-target="#settings1" aria-expanded="false" aria-controls="settings1">Close</button>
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
                                        <ul class="sortable list-unstyled ui-sortable">
                                        <?php for($i=1;$i<=2;$i++){ $box_class= ($i%2==0) ? "bg-even":" bg-odd"; ?>
                                        <li id="li_<?php echo esc_attr( $i );?>" class="ui-state-default">
                                        <div class="addFormBox <?php echo esc_attr( $box_class );?>" id="addForm-<?php echo esc_attr( $i );?>">
                                            <div class="col-sm-1 order"><span><?php echo esc_html( $i );?></span><input type="hidden" name="position_<?php echo esc_attr( $i );?>"/></div>
                                            <div class="col-sm-3 col-md-3 padding-left-0 ">
                                                <div class="form-group">
                                                    <input type="text" class="form-control" name="label_<?php echo esc_attr( $i );?>" placeholder="Label"/>
                                                </div><!-- form-group-->
                                            </div>
                                            <div class="col-md-3 col-sm-3 padding-right-0 padding-left-0">
                                            	<input type="text" class="form-control"  name="placeholder_<?php echo esc_attr( $i );?>" data-attr = "Placeholder" placeholder="Placeholder"/>
                                            </div>
                                            <div class="col-md-3 col-sm-3 padding-0">
                                                <div class="form-group">
                                                	 <div class="wpdevart-select">
                                                    	<select name="fieldtype_<?php echo esc_attr( $i );?>" class="form-control bs-select" >
                                                          <!--<option>Select Input Type</option>-->
                                                          <option value="text">Text Field</option>
                                                          <option value="email">Email</option>
                                                          <option value="url">URL</option>
                                                          <option value="number">Number</option>
                                                          <option value="tel">Telephone Number</option>
                                                          <option value="date">Date/Calendar</option>
                                                          <option disabled value="file">Upload File(PRO)</option>
                                                          <option value="password">Password</option>
                                                          <option value="textarea">Text Area</option>
                                                          <option value="radio">Radio Buttons</option>
                                                          <option value="checkbox">Check Boxes</option>
                                                          <option value="options_list">Dropdown List</option>
                                                          <option value="heading">Heading</option>
                                                          <option value="separator">Separator/Divider</option>
                                                          <option value="recaptcha">reCaptcha</option>
                                                          <option disabled value="googlemap">Google Map(PRO)</option>
                                                           <option disabled value="googlerecaptcha">Google reCAPTCHA(PRO)</option>
                                                        </select>  
                                                  	</div>
                                                 </div><!-- form-group-->
                                            </div>  
                                            <div class="col-md-1 col-sm-1 padding-right-0">
                                                <div class="form-group">
                                                    <input type="checkbox"  name="isRequired_<?php echo esc_attr( $i );?>" id="addForm-check-<?php echo esc_attr( $i );?>" value="1"  class='is-required'/><label for="addForm-check-<?php echo esc_attr( $i );?>"><span></span> Yes</label>
                                                    <span class="pull-right btn-actions padding-left-0">
                                               			<button class="btn green removeFormRow"><i class="fa fa-trash"></i></button>
                                            		</span>                                              
                                            	</div><!-- form-group-->
                                            </div>
                                            <div class="draggable-handle"><i class="fa fa-arrows-v"></i></div>
                                            <div class="clearfix"></div>
                                            <div class="newFields"></div>
                                        </div><!-- addFormBox -->
                                        </li>
                                        <?php } ?>
                                        </ul>
                                    </div>
                                    <div class="row">
                                    	<div class="col-sm-4">
                                        	<div class="form-group">
                                            	<label >Type the Submit Button Text</label>
                                              	<input type="text" class="form-control"  name="submit_btn_label" placeholder="Submit"/>
                                            </div><!-- form-group-->
                                            <input type="submit" name="btn_save_wpdevart_form" class="btn btn-lg green " value="CREATE FORM"/>
                                        </div>
                                        <div class="col-sm-8">
                                       		 <button class="pull-right btn btn-default btn-sm addNewFormRow margin-bottom-10"><i class="fa fa-plus"></i> Add New Field</button>
                                             <div class="clearfix"></div>
                                        	<button class="btn btn-setting btn-setting-1 pull-right" type="button" data-toggle="collapse" data-target="#settings3" aria-expanded="false" aria-controls="settings3">Advanced Options <i class="fa fa-plus margin-left-5"></i></button>
                                            <div class="clearfix"></div>
                                            <div class="collapse" id="settings3">
                                                <div class="collapse-body">
                                                	  <div class="col-sm-12">
                                                    	<div class="form-group">
                                                            <label class="col-sm-8 padding-left-0">Display the Reset Button</label>
                                                            <div class="col-sm-4 padding-right-0 padding-left-0">
                                                                <input type="radio"  name="reset" class="radio_1 reset-btn" id="reset-btn-1" value="1"/><label for="reset-btn-1"><span></span> Yes</label>                             
                                                                <input type="radio"  name="reset" class="radio_2 reset-btn" id="reset-btn-2" value="0" checked/><label for="reset-btn-2"><span></span> No</label>           
                                                        	</div>        
                                                        </div><!-- form-group-->
                                                    </div>
                                                    
                                                    <div class="col-sm-12">
                                                        <div class="toggle styling-none reset-btn row">
                                                            <div class="col-sm-12">
                                                                <div class="form-group">
                                                                    <label>Type the text for the Reset Button</label>
                                                                    <input name="reset_btn_label" type="text" class="form-control"  value="Reset" placeholder="Reset" />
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
                                                                <input type="radio" class="radio_1 cancel-btn"  name="cancel" id="forms-radio-cancel-yes" value="1"/><label for="forms-radio-cancel-yes"><span></span> Yes</label>
                                                                <input type="radio"  class="radio_2 cancel-btn" name="cancel" id="forms-radio-cancel-no" value= "0" checked/><label for="forms-radio-cancel-no" ><span></span> No</label>
                                                        	</div>
                                                        </div><!-- form-group-->
                                                    </div>
                                                    <div class="clearfix"></div>
                                                    <div class="col-sm-12">
                                                        <div class="toggle styling-none cancel-btn row">
                                                            <div class="col-sm-12">
                                                                <div class="form-group">
                                                                    <label>Type the text for the Cancel Button</label>
                                                                    <input name="cancel_btn_label" type="text" class="form-control"  value="Cancel" placeholder="Cancle" />
                                                                </div><!-- form-group-->
                                                            </div>
                                                            <div class="col-sm-12">
                                                                <div class="form-group">
                                                                    <label>After cancellation, redirect URL to a specific location</label>
                                                                    <input type="text"  name="cancel_redirect_url" class="form-control"  value="#" placeholder="http://www.example.com"/>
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
                              </div>
                        </div><!-- / add-new -->
                    </div><!-- .tab-content -->
                </main><!-- / main .pull-left -->
            <div class="clearfix"></div>
            </div><!-- / .options-area -->
           <?php require_once( wpda_form_PLUGIN_DIR .'/wpdevart-layout/footer.php'); 
		  	 	wp_nonce_field( 'wpdevart_form_add_edit_new_nonce_value','wpdevart_form_add_edit_new_nonce_name' );
		   ?>
           
        </form><!-- #wpdevart-general-form -->
    </div><!-- / #wpdevart-forms -->
</div><!-- / wpdevart -->
