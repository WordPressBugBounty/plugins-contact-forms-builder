<?php 

/**
 * Create tables if not already exist on plugin activation
 * run all required hooks whenever needed
 *
 * @package WpDevArt Contact Forms
 * @since	1.0
 */
 if ( ! defined( 'ABSPATH' ) ) exit;

 
global $wpdb;

//	Contains database tables info required for creating database tables
require_once wpda_form_PLUGIN_DIR . '/wpdevart-inc/db-tables-config.php';

//	As plugin is activated, following function will check for plugins database tables
register_activation_hook( wpda_form_CUR_FILE, 'wpda_form_db_tables' );

//	Function that creates tables for the plugin's database, if the tables are not exist during the plugin activation
function wpda_form_db_tables()
{
	// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange -- Creates the plugin's own tables.
	// Folder for uploaded attachments, with an empty index.html.
	wpda_form_prepare_attachments_dir();

	global $wpdb; 
	global $wpda_form_table; 
	
	if($wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpda_form_table['wpdevart_forms'] ) ) !=  $wpda_form_table['wpdevart_forms']) {
		$sql = "CREATE TABLE IF NOT EXISTS ". $wpda_form_table['wpdevart_forms']." 
			  (
			  id int(9) NOT NULL AUTO_INCREMENT ,
			  name varchar(255) CHARACTER SET utf8 collate utf8_general_ci,
			  params mediumtext CHARACTER SET utf8 collate utf8_general_ci,
			  datetime varchar(255) NOT NULL,
			  PRIMARY KEY (id)
			  )
			  ENGINE=InnoDB DEFAULT CHARSET=utf8;";
		require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
		dbDelta($sql);
	  
	}  
	if($wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpda_form_table['fields'] ) ) != $wpda_form_table['fields']) {
		$sql = "CREATE TABLE IF NOT EXISTS ".$wpda_form_table['fields']."
			  (
			  id int(9) NOT NULL AUTO_INCREMENT,
			  label varchar(255)  CHARACTER SET utf8 collate utf8_general_ci,
			  fieldtype varchar(255) CHARACTER SET utf8 collate utf8_general_ci,
			  placeholder varchar(255) CHARACTER SET utf8 collate utf8_general_ci,
			  is_required int(1) NOT NULL,
			  fk_form_id int(9) DEFAULT NULL,
			  position int(9) NOT NULL,
			  PRIMARY KEY (id),
			  CONSTRAINT ".$wpda_form_table['fields']."_ibfk_1 FOREIGN KEY (fk_form_id) REFERENCES 
			  ".$wpda_form_table['wpdevart_forms']." (id) ON DELETE CASCADE ON UPDATE CASCADE
			  )
			   ENGINE=InnoDB  DEFAULT CHARSET=utf8;";
	    require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
	    dbDelta($sql);
	}
	
	if($wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpda_form_table['subfields'] ) ) != $wpda_form_table['subfields']) {
		$sql = "CREATE TABLE IF NOT EXISTS ".$wpda_form_table['subfields']." 
			 (
			  id int(9) NOT NULL AUTO_INCREMENT,
			  fk_form_id int(9) NOT NULL ,
			  fk_field_id int(9) NOT NULL,
			  label varchar(255) CHARACTER SET utf8 collate utf8_general_ci,
			  selected_value varchar(255) NOT NULL,
			   PRIMARY KEY (id),
			   KEY fk_form_id (fk_form_id),
			   KEY fk_field_id (fk_field_id),
			   CONSTRAINT ".$wpda_form_table['subfields']."_ibfk_1 FOREIGN KEY (fk_form_id) REFERENCES ".$wpda_form_table['wpdevart_forms']." (id) ON DELETE CASCADE ON UPDATE CASCADE,
			   CONSTRAINT ".$wpda_form_table['subfields']."_ibfk_2 FOREIGN KEY (fk_field_id) REFERENCES ".$wpda_form_table['fields']." (id) ON DELETE CASCADE ON UPDATE CASCADE
			  ) ENGINE=InnoDB  DEFAULT CHARSET=utf8;";
		require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
	    dbDelta($sql);
	}
	
	if($wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpda_form_table['submit_time'] ) ) != $wpda_form_table['submit_time']) {
		$sql = "CREATE TABLE IF NOT EXISTS ".$wpda_form_table['submit_time']." 
			 (
			  id int(9) NOT NULL AUTO_INCREMENT,
			  fk_form_id int(9) NOT NULL ,
			  submit_time decimal(16,4) NOT NULL,
			  PRIMARY KEY (id),
			  CONSTRAINT ".$wpda_form_table['submit_time']."_ibfk_1 FOREIGN KEY (fk_form_id) REFERENCES ".$wpda_form_table['wpdevart_forms']." (id) ON DELETE CASCADE ON UPDATE CASCADE
			 ) ENGINE=InnoDB  DEFAULT CHARSET=utf8;";
	  require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
	  dbDelta($sql);
	}
	
	if($wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpda_form_table['submissions'] ) ) != $wpda_form_table['submissions']) {
		$sql = "CREATE TABLE IF NOT EXISTS ".$wpda_form_table['submissions']."
			  (
			  id int(9) NOT NULL AUTO_INCREMENT,
			  fk_submit_time_id int(9) NOT NULL,
			  fk_field_id int(9) NOT NULL,
			  field_value longtext CHARACTER SET utf8 collate utf8_general_ci,
			  PRIMARY KEY (id),
			  CONSTRAINT ".$wpda_form_table['submissions']."_ibfk_1 FOREIGN KEY (fk_submit_time_id) REFERENCES ".$wpda_form_table['submit_time']." (id) ON DELETE CASCADE ON UPDATE CASCADE,
			  CONSTRAINT ".$wpda_form_table['submissions']."_ibfk_2 FOREIGN KEY (fk_field_id) REFERENCES ".$wpda_form_table['fields']." (id) ON DELETE CASCADE ON UPDATE CASCADE 
			  )
			  ENGINE=InnoDB  DEFAULT CHARSET=utf8;";
	  require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
	  dbDelta($sql);
	}
	// phpcs:enable
}// wpda_form_db_tables()

/**
 * Creates the attachments folder and an empty index.html in it.
 *
 * @return void
 */
function wpda_form_prepare_attachments_dir() {
	$location = wpda_form_attachments_location();
	if ( ! wp_mkdir_p( $location['path'] ) ) {
		return;
	}
	$index = $location['path'] . '/index.html';
	if ( file_exists( $index ) ) {
		return;
	}
	global $wp_filesystem;
	if ( empty( $wp_filesystem ) ) {
		require_once ABSPATH . 'wp-admin/includes/file.php';
		WP_Filesystem();
	}
	if ( $wp_filesystem ) {
		$wp_filesystem->put_contents( $index, '', FS_CHMOD_FILE );
	}
}