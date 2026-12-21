<?php
/**
 * This is Plugin Core Class
 * Contains definitions about plugin pages i.e. add new form, edit form, show forms and settings
 *
 * @package WpDevArt Forms
 * @since	1.0
 */
if ( ! defined( 'ABSPATH' ) ) exit;

class wpdevartForms {

	// Plugin admin page slugs.
	private $slug;

	// Titles of the pages that are not in the menu, by page hook.
	private $hidden_page_titles = array();

	public function __construct() {
		$base_slug = 'wpdevart-forms';

		$this->slug['add_new']        = $base_slug . '-add-new';
		$this->slug['edit']           = $base_slug . '-edit';
		$this->slug['list']           = $base_slug . '-list';
		$this->slug['styling']        = $base_slug . '-styling';
		$this->slug['settings']       = $base_slug . '-settings';
		$this->slug['submissions']    = $base_slug . '-submissions';
		$this->slug['extra_settings'] = $base_slug . '-extra-settings';

		add_action( 'admin_enqueue_scripts', array( $this, 'wpda_form_enqueue_admin_styles' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'wpda_form_enqueue_admin_scripts' ) );

		// Classic editor button.
		add_filter( 'mce_external_plugins', array( $this, 'mce_external_plugins' ) );
		add_filter( 'mce_buttons', array( $this, 'mce_buttons' ) );
		add_action( 'wp_ajax_wpdevart_forms_mce_ajax', array( $this, 'wpdevart_forms_mce_ajax' ) );

		// Store the plugin version (only written when it changes).
		if ( get_option( 'wpdevart_forms_plugin_version' ) !== wpda_form_PLUGIN_VERSION ) {
			update_option( 'wpdevart_forms_plugin_version', wpda_form_PLUGIN_VERSION );
		}

		// Admin menu. The wpdevart themes add these pages to their own menu.
		add_action( 'admin_menu', array( $this, 'wpda_form_maybe_add_menu' ) );

		$this->wpda_form_add_gutenberg();
	}

	/**
	 * Adds the admin menu unless a wpdevart theme does it.
	 *
	 * @return void
	 */
	public function wpda_form_maybe_add_menu() {
		if ( ! wpda_form_is_wpdevart_theme() ) {
			$this->wpda_form_add_menu();
		}
	}

	// Admin post/page tinymce buttons function
	public function mce_external_plugins( $plugin_array ) {
		$plugin_array['wpdevart_forms'] = wpda_form_PLUGIN_URI . 'assets/js/mce-button.js';
		return $plugin_array;
	}

	/*############  MCE buttons function ################*/

	public function mce_buttons( $buttons ) {
		array_push( $buttons, 'wpdevart_forms' );
		return $buttons;
	}

	/*############  MCE Ajax function ################*/

	public function wpdevart_forms_mce_ajax() {
		if ( ! current_user_can( 'edit_posts' ) ) {
			wp_die( '-1', 403 );
		}
		global $wpdb;
		global $wpda_form_table;

		wp_register_script( 'wpda-form-tinymce-popup', includes_url( 'js/tinymce/tiny_mce_popup.js' ), array(), get_bloginfo( 'version' ), false );
		wp_register_script( 'wpda-form-tinymce-mctabs', includes_url( 'js/tinymce/utils/mctabs.js' ), array( 'wpda-form-tinymce-popup' ), get_bloginfo( 'version' ), false );
		wp_register_script( 'wpda-form-tinymce-form-utils', includes_url( 'js/tinymce/utils/form_utils.js' ), array( 'wpda-form-tinymce-popup' ), get_bloginfo( 'version' ), false );
		wp_register_script( 'wpda-form-mce-popup', wpda_form_PLUGIN_URI . 'assets/js/mce-popup.js', array( 'jquery', 'wpda-form-tinymce-popup' ), wpda_form_PLUGIN_VERSION, false );

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom table, no user input.
		$wpdevart_forms = $wpdb->get_results( "SELECT id, name FROM {$wpdb->wpda_form_forms}" );
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Only selects an option.
		$selected_id = isset( $_GET['id'] ) ? absint( $_GET['id'] ) : 0;
		?>
		<html xmlns="http://www.w3.org/1999/xhtml">
		<head>
			<title>Wpdevart Form</title>
			<base target="_self">
			<?php wp_print_scripts( array( 'wpda-form-tinymce-popup', 'wpda-form-tinymce-mctabs', 'wpda-form-tinymce-form-utils', 'wpda-form-mce-popup' ) ); ?>
		</head>
		<body id="link" class="forceColors">
			<table width="100%" class="paramlist admintable" cellspacing="1" style="margin-bottom: 120px;">
				<tbody>
					<tr>
						<td style="width: 100px;" class="paramlist_key">
							<span class="editlinktip">
								<label style="font-size:14px" id="paramsstandcatid-lbl" for="wpdevart_forms_id" class="hasTip">Select Form: </label>
							</span>
						</td>
						<td class="paramlist_value">
							<?php if ( count( $wpdevart_forms ) > 0 ) { ?>
								<select id="wpdevart_forms_id" style="width: 200px; font-size: 14px;">
									<?php foreach ( $wpdevart_forms as $form ) { ?>
										<option value="<?php echo esc_attr( $form->id ); ?>" <?php selected( $selected_id, (int) $form->id ); ?>><?php echo esc_html( wpda_form_plain_label( $form->name ) ); ?></option>
									<?php } ?>
								</select>
							<?php } else { ?>
								<label>There is not any form created yet. Please create a form from WpDevArt Forms, then a list of forms will be displayed here.</label>
							<?php } ?>
						</td>
					</tr>
				</tbody>
			</table>
			<div class="mceActionPanel">
				<div style="float: left">
					<input type="button" id="cancel" name="cancel" value="Cancel" onclick="tinyMCEPopup.close();"/>
				</div>
				<div style="float: right">
					<input type="submit" id="insert" name="insert" value="Insert" onclick="insert_poll();"/>
					<input type="hidden" name="iden" value="1"/>
				</div>
			</div>
		</body>
		</html>
		<?php
		die();
	}

	// Function that adds menus to left-hand sidebar
	public function wpda_form_add_menu() {
		global $submenu;
		add_menu_page( 'wpdevart Forms', 'Wpdevart Forms', 'manage_options', $this->slug['list'], array( $this, 'wpda_form_list_forms' ), wpda_form_PLUGIN_URI . 'assets/images/admin-icon.png', 66 );
		// Pages that are not shown in the menu.
		$hidden_pages = array(
			'add_new'        => array( 'Add New Form', 'Add New', 'wpda_form_add_new_form' ),
			'edit'           => array( 'wpdevart Forms - Edit', 'Edit', 'wpda_form_edit_form' ),
			'styling'        => array( 'wpdevart Forms - Styling', 'Styling', 'wpda_form_form_styling' ),
			'submissions'    => array( 'wpdevart Forms - Submissions', 'Submissions', 'wpda_form_form_submissions' ),
			'settings'       => array( 'wpdevart Forms Settings', 'Settings', 'wpda_form_forms_settings' ),
			'extra_settings' => array( 'wpdevart Forms Extra settings', 'Extra Settings', 'wpda_form_forms_extra_settings' ),
		);
		foreach ( $hidden_pages as $key => $page ) {
			$hook = add_submenu_page( '', $page[0], $page[1], 'manage_options', $this->slug[ $key ], array( $this, $page[2] ) );
			if ( ! $hook ) {
				continue;
			}
			$this->hidden_page_titles[ $hook ] = $page[0];
			// Hidden pages have no menu entry WordPress can take the title from.
			add_action( 'load-' . $hook, array( $this, 'wpda_form_set_hidden_page_title' ) );
			if ( 'add_new' === $key ) {
				// Save a new form before the page is printed, so we can redirect to its edit page.
				add_action( 'load-' . $hook, array( $this, 'wpda_form_save_new_form' ) );
			}
		}
		add_submenu_page( $this->slug['list'], 'Featured Plugins', 'Featured Plugins', 'manage_options', 'featured_plugins', array( $this, 'featured_plugins' ) );
		add_submenu_page( $this->slug['list'], 'Uninstall', 'Uninstall', 'manage_options', 'wpda_form_uninstall', array( $this, 'uninstall_controller' ) );
		if ( isset( $submenu[ $this->slug['list'] ] ) ) {
			add_submenu_page( $this->slug['list'], 'Support or Any Ideas?', "<span style='color:#00ff66' >Support or Any Ideas?</span>", 'manage_options', 'wpdevar_contact_form_any_ideas', array( $this, 'any_ideas' ), 156 );
		}
		if ( isset( $submenu[ $this->slug['list'] ][3] ) ) {
			// phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- Points the "Support" menu item to the support forum.
			$submenu[ $this->slug['list'] ][3][2] = wpdevart_contactform_support_url;
		}
	}

	/**
	 * Sets the title of a page that is not in the admin menu.
	 *
	 * @return void
	 */
	public function wpda_form_set_hidden_page_title() {
		global $title;
		$hook = current_action();
		$hook = ( 0 === strpos( $hook, 'load-' ) ) ? substr( $hook, 5 ) : $hook;
		if ( isset( $this->hidden_page_titles[ $hook ] ) ) {
			// phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- Title of our own admin page.
			$title = $this->hidden_page_titles[ $hook ];
		}
	}

	/*############  Function for the any ideas page ################*/

	public function any_ideas() {
	}

	// Call back function add new (form page)
	public function wpda_form_add_new_form() {
		require_once wpda_form_PLUGIN_DIR . '/wpdevart-inc/add-new-form.php';
	}

	/**
	 * Creates a form posted from the "Add New" page and opens its edit page.
	 *
	 * @return void
	 */
	public function wpda_form_save_new_form() {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- The nonce is verified in wpda_form_handle_add_new_form().
		if ( ! isset( $_POST['btn_save_wpdevart_form'] ) ) {
			return;
		}
		require_once wpda_form_PLUGIN_DIR . '/wpdevart-inc/form-save.php';
		$form_id = wpda_form_handle_add_new_form();
		if ( $form_id ) {
			wp_safe_redirect( admin_url( 'admin.php?page=' . $this->slug['edit'] . '&form_id=' . $form_id ) );
			exit;
		}
	}

	// Gutenberg
	public function wpda_form_add_gutenberg() {
		$wpda_form_gutenberg = new wpda_form_gutenberg();
	}

	// Call back function edit form (page)
	public function wpda_form_edit_form() {
		require_once wpda_form_PLUGIN_DIR . '/wpdevart-inc/form-save.php';
		require_once wpda_form_PLUGIN_DIR . '/wpdevart-inc/edit-form.php';
	}

	// Call back function for En-listing forms (page)
	public function wpda_form_list_forms() {
		wpda_form_db_tables();
		require_once wpda_form_PLUGIN_DIR . '/wpdevart-inc/list-forms.php';
	}

	// Call back function for forms styling (page)
	public function wpda_form_form_styling() {
		require_once wpda_form_PLUGIN_DIR . '/wpdevart-inc/form-styling.php';
	}

	// Call back function for forms submissions(page), How many times a forms submitted and containing what data
	public function wpda_form_form_submissions() {
		require_once wpda_form_PLUGIN_DIR . '/wpdevart-inc/form-submissions.php';
	}

	// Call back function for forms setting (page), for later use
	public function wpda_form_forms_settings() {
	}

	// Call back function for forms extra settings (page),
	public function wpda_form_forms_extra_settings() {
		require_once wpda_form_PLUGIN_DIR . '/wpdevart-inc/extra-settings.php';
	}

	/**
	 * Slug of the current admin page of this plugin, or an empty string.
	 *
	 * @return string
	 */
	private function current_page() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Only used to decide which assets to load.
		$page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : '';
		return in_array( $page, $this->slug, true ) ? $page : '';
	}

	//	Enqueue backend form pages css
	public function wpda_form_enqueue_admin_styles() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Only used to decide which assets to load.
		$page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : '';
		if ( 'featured_plugins' === $page ) {
			wp_enqueue_style( 'wf-featured-plugins', wpda_form_PLUGIN_URI . 'assets/css/featured-plugins.css', array(), wpda_form_PLUGIN_VERSION );
			return;
		}
		if ( '' === $this->current_page() ) {
			return;
		}
		wp_enqueue_style( 'wp-color-picker' );
		wp_enqueue_style( 'wf-bootstrap', wpda_form_PLUGIN_URI . 'assets/css/bootstrap.min.css', array(), '3.3.2' );
		wp_enqueue_style( 'wf-font-awesome', wpda_form_PLUGIN_URI . 'assets/css/font-awesome.min.css', array(), '4.3.0' );
		wp_enqueue_style( 'wf-tabs', wpda_form_PLUGIN_URI . 'assets/css/tabs.min.css', array(), wpda_form_PLUGIN_VERSION );
		wp_enqueue_style( 'wf-sortable', wpda_form_PLUGIN_URI . 'assets/css/sortable.min.css', array(), wpda_form_PLUGIN_VERSION );
		wp_enqueue_style( 'wf-message-effects', wpda_form_PLUGIN_URI . 'assets/css/message-effects.min.css', array(), wpda_form_PLUGIN_VERSION );
		wp_enqueue_style( 'wf-wpdevart', wpda_form_PLUGIN_URI . 'assets/wpdevart.css', array(), wpda_form_PLUGIN_VERSION );
	}

	//	Enqueue backend form pages scripts
	public function wpda_form_enqueue_admin_scripts() {
		if ( '' === $this->current_page() ) {
			return;
		}
		wp_enqueue_script( 'wf-forms-custom', wpda_form_PLUGIN_URI . 'assets/js/wpdevart-forms-custom.min.js', array( 'jquery', 'wp-color-picker' ), wpda_form_PLUGIN_VERSION, true );
		wp_enqueue_script( 'jquery-ui-core' );
		wp_enqueue_script( 'jquery-ui-sortable' );
		wp_enqueue_script( 'jquery-form' );
		wp_enqueue_script( 'wf-bootstrap', wpda_form_PLUGIN_URI . 'assets/js/bootstrap.min.js', array( 'jquery' ), '3.4.1', true );
		wp_enqueue_script( 'wf-message-effects', wpda_form_PLUGIN_URI . 'assets/js/message-effects.js', array( 'jquery' ), wpda_form_PLUGIN_VERSION, true );
		wp_enqueue_script( 'wf-wpdevart', wpda_form_PLUGIN_URI . 'assets/wpdevart.js', array( 'jquery', 'jquery-ui-sortable', 'wf-bootstrap' ), wpda_form_PLUGIN_VERSION, true );
		wp_enqueue_script( 'wf-ajax_custom_script', wpda_form_PLUGIN_URI . 'ajax/wpdevart-ajax-calls.js', array( 'jquery', 'jquery-form' ), wpda_form_PLUGIN_VERSION, false );
	}

	/*############  Function for uninstalling the controller  ################*/

	public function uninstall_controller() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		if ( isset( $_POST['wpdevartForms_uninstall_bad'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['wpdevartForms_uninstall_bad'] ) ), 'wpdevartForms_uninstall' ) ) {
			$this->remove_databese_and_deactivete();
			return;
		}
		$this->display_uninstall_main();
	}

	/*############  Function for removing the database and deactivation  ################*/

	private function remove_databese_and_deactivete() {
		global $wpdb;
		global $wpda_form_table;

		// Remove the attachments of all forms.
		// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange -- Custom tables; the user asked to remove all plugin data.
		$values = $wpdb->get_col( "SELECT s.field_value FROM {$wpdb->wpda_form_submissions} s INNER JOIN {$wpdb->wpda_form_fields} f ON f.id = s.fk_field_id WHERE f.fieldtype = 'file'" );
		foreach ( (array) $values as $value ) {
			wpda_form_delete_attachment( $value );
		}

		delete_option( 'wpdevart_forms_style' );

		$wpdb->query( "DROP TABLE IF EXISTS {$wpdb->wpda_form_submissions}" );
		$wpdb->query( "DROP TABLE IF EXISTS {$wpdb->wpda_form_submit_time}" );
		$wpdb->query( "DROP TABLE IF EXISTS {$wpdb->wpda_form_subfields}" );
		$wpdb->query( "DROP TABLE IF EXISTS {$wpdb->wpda_form_fields}" );
		$wpdb->query( "DROP TABLE IF EXISTS {$wpdb->wpda_form_forms}" );
		// phpcs:enable

		delete_option( 'wpdevart_forms_plugin_version' );

		// Remove the attachments folder.
		$location = wpda_form_attachments_location();
		wpda_form_rrmdir( $location['path'] );
		?>
		<div id="message" class="updated fade">
			<p>The following Database Tables successfully deleted:</p>
			<p><?php echo esc_html( $wpdb->prefix ); ?>wpda_form_fields,</p>
			<p><?php echo esc_html( $wpdb->prefix ); ?>wpda_form_forms,</p>
			<p><?php echo esc_html( $wpdb->prefix ); ?>wpda_form_subfields,</p>
			<p><?php echo esc_html( $wpdb->prefix ); ?>wpda_form_submissions,</p>
			<p><?php echo esc_html( $wpdb->prefix ); ?>wpda_form_submit_time,</p>
		</div>
		<div class="wrap">
			<h2>Uninstall Form</h2>
			<p><strong><a href="<?php echo esc_url( wp_nonce_url( admin_url( 'plugins.php?action=deactivate&plugin=contact-forms-builder/wpdevart-form.php' ), 'deactivate-plugin_contact-forms-builder/wpdevart-form.php' ) ); ?>">Click Here</a> To Finish the Form Uninstallation</strong></p>
			<input id="task" name="task" type="hidden" value="" />
		</div>
		<?php
	}

	/*############  Function for the uninstall page  ################*/

	private function display_uninstall_main() {
		global $wpdb;
		?>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin.php?page=wpda_form_uninstall' ) ); ?>" style="width:99%;">
			<?php wp_nonce_field( 'wpdevartForms_uninstall', 'wpdevartForms_uninstall_bad' ); ?>
			<div class="wrap">
				<span class="uninstall_icon"></span>
				<h2>Uninstall WpDevArt Forms</h2>
				<p>
					Deactivating the WpDevArt Forms plugin does not remove any data that may have been created. To completely remove this plugin and all created forms data, you can uninstall it here.
				</p>
				<p style="color: #7052fb;font-weight: bold;">
					<strong>WARNING:</strong>
					Once uninstalled, this can't be undone. You should use a Database Backup plugin of WordPress to back up all the data first.
				</p>
				<p style="color: #7052fb;font-weight: bold;">
					<strong>The following Database Tables will be deleted:</strong>
				</p>
				<table class="widefat">
					<thead>
						<tr>
							<th>Database Tables</th>
						</tr>
					</thead>
					<tr>
						<td valign="top">
							<ol>
								<li><?php echo esc_html( $wpdb->prefix ); ?>wpda_form_fields</li>
								<li><?php echo esc_html( $wpdb->prefix ); ?>wpda_form_forms</li>
								<li><?php echo esc_html( $wpdb->prefix ); ?>wpda_form_subfields</li>
								<li><?php echo esc_html( $wpdb->prefix ); ?>wpda_form_submissions</li>
								<li><?php echo esc_html( $wpdb->prefix ); ?>wpda_form_submit_time</li>
							</ol>
						</td>
					</tr>
				</table>
				<p style="text-align: center;">
					Do you really want to delete all data?
				</p>
				<p style="text-align: center;">
					<input type="checkbox" id="check_yes" value="yes" />&nbsp;<label for="check_yes">Yes</label>
				</p>
				<p style="text-align: center;">
					<input type="submit" value="UNINSTALL" class="button-primary" onclick="if (document.getElementById('check_yes').checked) { return confirm('You are About to Uninstall Form.\nThis Action Is Not Reversible.'); } return false;" />
				</p>
			</div>
		</form>
		<?php
	}

	/*############  Function for the featured plugins page  ################*/

	public function featured_plugins() {
		$plugins_array = array(
			'deposits-payment-plans'      => array(
				'image_url'   => wpda_form_PLUGIN_URI . 'images/featured_plugins/deposits-payment-plans.png',
				'site_url'    => 'https://wpdevart.com/woocommerce-deposits-payment-plans-plugin/',
				'title'       => 'WooCommerce Deposits & Payment Plans',
				'description' => 'Offer deposits, installments, and flexible partial payments. It also takes care of schedules, payment links, and more.',
			),
			'estimated-delivery-date'        => array(
				'image_url'   => wpda_form_PLUGIN_URI . 'images/featured_plugins/estimated-delivery-date.png',
				'site_url'    => 'https://wpdevart.com/woocommerce-estimated-delivery-date-plugin/',
				'title'       => 'WooCommerce Estimated Delivery Date',
				'description' => 'This is a powerful tool for adding and managing estimated delivery dates for your products.',
			),
			'pre-order' => array(
				'image_url'   => wpda_form_PLUGIN_URI . 'images/featured_plugins/pre-order.png',
				'site_url'    => 'https://wpdevart.com/woocommerce-pre-order-plugin-with-deposits/',
				'title'       => 'WooCommerce Pre-order',
				'description' => 'This plugin allows you to turn any product into a pre-order item with a release date and countdown.',
			),
			'gallery_album'      => array(
				'image_url'   => wpda_form_PLUGIN_URI . 'images/featured_plugins/gallery-album-icon.png',
				'site_url'    => 'https://wpdevart.com/wordpress-gallery-plugin/',
				'title'       => 'WordPress Gallery plugin',
				'description' => 'The gallery plugin is a useful tool that will help you to create Galleries and Albums. Try our nice Gallery views and awesome animations',
			),
			'coming_soon'        => array(
				'image_url'   => wpda_form_PLUGIN_URI . 'images/featured_plugins/coming_soon.png',
				'site_url'    => 'https://wpdevart.com/wordpress-coming-soon-plugin/',
				'title'       => 'Coming soon and Maintenance mode',
				'description' => 'Coming soon and Maintenance mode plugin is an awesome tool to show your visitors that you are working on your website to make it better.',
			),
			'request-quote' => array(
				'image_url'   => wpda_form_PLUGIN_URI . 'images/featured_plugins/request-quote.png',
				'site_url'    => 'https://wpdevart.com/woocommerce-request-a-quote-plugin',
				'title'       => 'WooCommerce Request a Quote',
				'description' => 'This plugin is very useful if you need to collect quote requests, offer custom deals, and much more.',
			),
			'Booking Calendar'   => array(
				'image_url'   => wpda_form_PLUGIN_URI . 'images/featured_plugins/Booking_calendar_featured.png',
				'site_url'    => 'https://wpdevart.com/wordpress-booking-calendar-plugin/',
				'title'       => 'WordPress Booking Calendar',
				'description' => 'WordPress Booking Calendar plugin is an awesome tool to create a booking system for your website. Create booking calendars in a few minutes.',
			),
			'wishlist_quick_view'      => array(
				'image_url'   => wpda_form_PLUGIN_URI . 'images/featured_plugins/wishlist-quick-view.png',
				'site_url'    => 'https://wpdevart.com/woocommerce-wishlist-quick-view-plugin/',
				'title'       => 'WooCommerce Wishlist & Quick View',
				'description' => 'WooCommerce Wishlist and Quick View plugin is a must-have tool for any online store.',
			),
			'chart'              => array(
				'image_url'   => wpda_form_PLUGIN_URI . 'images/featured_plugins/chart-featured.png',
				'site_url'    => 'https://wpdevart.com/wordpress-organization-chart-plugin/',
				'title'       => 'WordPress Organization Chart',
				'description' => 'WordPress organization chart plugin is a great tool for adding organizational charts to your WordPress websites.',
			),
			'youtube'            => array(
				'image_url'   => wpda_form_PLUGIN_URI . 'images/featured_plugins/youtube.png',
				'site_url'    => 'https://wpdevart.com/wordpress-youtube-embed-plugin/',
				'title'       => 'WordPress YouTube Embed',
				'description' => 'YouTube Embed plugin is a convenient tool for adding videos to your website. Use YouTube Embed plugin for adding YouTube videos in posts/pages, widgets.',
			),
			'countdown'          => array(
				'image_url'   => wpda_form_PLUGIN_URI . 'images/featured_plugins/countdown.jpg',
				'site_url'    => 'https://wpdevart.com/wordpress-countdown-plugin/',
				'title'       => 'WordPress Countdown plugin',
				'description' => 'WordPress Countdown plugin is a nice tool for creating countdown timers for your website posts/pages and widgets.',
			),
			'lightbox'           => array(
				'image_url'   => wpda_form_PLUGIN_URI . 'images/featured_plugins/lightbox.png',
				'site_url'    => 'https://wpdevart.com/wordpress-lightbox-plugin/',
				'title'       => 'WordPress Lightbox plugin',
				'description' => 'WordPress Lightbox Popup is a highly customizable and responsive plugin for displaying images and videos in a popup.',
			),
			'facebook'           => array(
				'image_url'   => wpda_form_PLUGIN_URI . 'images/featured_plugins/facebook.png',
				'site_url'    => 'https://wpdevart.com/wordpress-facebook-like-box-plugin/',
				'title'       => 'Social Like Box',
				'description' => 'Facebook like box plugin will help you to display Facebook like box on your website, just add Facebook Like box widget to the sidebar or insert it into posts/pages and use it.',
			),
			'vertical_menu'      => array(
				'image_url'   => wpda_form_PLUGIN_URI . 'images/featured_plugins/vertical-menu.png',
				'site_url'    => 'https://wpdevart.com/wordpress-vertical-menu-plugin/',
				'title'       => 'WordPress Vertical Menu',
				'description' => 'WordPress Vertical Menu is a handy tool for adding nice vertical menus. You can add icons for your website vertical menus using our plugin.',
			),
			'duplicate-page'  => array(
				'image_url'   => wpda_form_PLUGIN_URI . 'images/featured_plugins/duplicate-page.png',
				'site_url'    => 'https://wpdevart.com/wordpress-duplicate-page-plugin-easily-clone-posts-and-pages/',
				'title'       => 'WordPress Duplicate plugin',
				'description' => 'Our WordPress duplicate plugin lets you clone any page, post, custom post type item, WooCommerce product, or navigation menu with one click.',
			),
		);
		?>
		<h1 class="wpda-featured-plugins-title">Featured Plugins</h1>
		<?php foreach ( $plugins_array as $plugin ) { ?>
		<div class="featured_plugin_main">
			<div class="featured_plugin_image"><a target="_blank" href="<?php echo esc_url( $plugin['site_url'] ); ?>"><img src="<?php echo esc_url( $plugin['image_url'] ); ?>" alt="<?php echo esc_attr( $plugin['title'] ); ?>"></a></div>
			<div class="featured_plugin_information">
				<div class="featured_plugin_title"><h4><a target="_blank" href="<?php echo esc_url( $plugin['site_url'] ); ?>"><?php echo esc_html( $plugin['title'] ); ?></a></h4></div>
				<p class="featured_plugin_description"><?php echo esc_html( $plugin['description'] ); ?></p>
				<a target="_blank" href="<?php echo esc_url( $plugin['site_url'] ); ?>" class="blue_button">Check The Plugin</a>
			</div>
			<div style="clear:both"></div>
		</div>
			<?php
		}
	}
}
