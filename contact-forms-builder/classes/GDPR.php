<?php
/**
 * Personal data exporter and eraser (Tools > Export / Erase Personal Data)
 * and the suggested privacy policy text.
 *
 * @package WpDevArt Contact Forms
 */

if ( ! defined( 'ABSPATH' ) ) exit;

class wpdevart_contact_form_gdpr {

	private $privace_police = 'Contact Form WpDevArt has the opportunity for submitting form. When users submit subscribe form, they can also provide personal information, such as name, email and so on. All this data will be saved in WordPress database, so you need to receive user agreement when they submit subscribe form. Also, you need to get the user agreement when you delete or export their data upon their request. In accordance with GDPR, you need to be sure that all information is protected and the other services that you are using also observe data protection. In this case, you have liability, so check other services privacy policy as well and tell them to follow to the GDPR.';
	private $privace_police_title = 'Contact Form WpDevArt';

	public function __construct() {
		$this->call_hooks();
	}

	/*############  Call hooks function ################*/

	private function call_hooks() {
		add_filter( 'wp_privacy_personal_data_exporters', array( $this, 'registr_exporter' ), 10 );
		add_action( 'admin_init', array( $this, 'privacy_policy_content' ), 10 );
		add_filter( 'wp_privacy_personal_data_erasers', array( $this, 'eraser_date' ), 10 );
	}

	/*############  Function for registering exporter ################*/

	public function registr_exporter( $exporters ) {
		$exporters['wpdevart-contact-form'] = array(
			'exporter_friendly_name' => $this->privace_police_title,
			'callback'               => array( $this, 'exporter_by_email' ),
		);
		return $exporters;
	}

	/**
	 * IDs of the submissions (submit_time table) that contain the e-mail address.
	 *
	 * @param string $email_address E-mail address.
	 * @return int[]
	 */
	private function get_submission_ids( $email_address ) {
		global $wpdb;
		global $wpda_form_table;
		if ( ! is_email( $email_address ) ) {
			return array();
		}
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom table.
		$ids = $wpdb->get_col( $wpdb->prepare( "SELECT DISTINCT fk_submit_time_id FROM {$wpdb->wpda_form_submissions} WHERE field_value LIKE %s", $wpdb->esc_like( $email_address ) ) );
		return array_values( array_filter( array_map( 'absint', (array) $ids ) ) );
	}

	/*############  Function for getting data from the database ################*/

	private function get_date_from_databese( $email_address = '' ) {
		global $wpdb;
		global $wpda_form_table;
		$ids = $this->get_submission_ids( $email_address );
		if ( empty( $ids ) ) {
			return array();
		}
		$placeholders = implode( ',', array_fill( 0, count( $ids ), '%d' ) );
		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom tables; the placeholders are built above.
		return $wpdb->get_results( $wpdb->prepare( "SELECT s.fk_submit_time_id, s.field_value, f.label FROM {$wpdb->wpda_form_submissions} s INNER JOIN {$wpdb->wpda_form_fields} f ON s.fk_field_id = f.id WHERE s.fk_submit_time_id IN ($placeholders) ORDER BY s.fk_submit_time_id", $ids ) );
	}

	/*############  Function for the eraser ################*/

	public function eraser_date( $erasers ) {
		$erasers['wpdevart-contact-form'] = array(
			'eraser_friendly_name' => $this->privace_police_title,
			'callback'             => array( $this, 'eraser_date_email' ),
		);
		return $erasers;
	}

	/*############  Function for the privacy policy content ################*/

	public function privacy_policy_content() {
		if ( ! function_exists( 'wp_add_privacy_policy_content' ) ) {
			return;
		}
		wp_add_privacy_policy_content( $this->privace_police_title, wp_kses_post( wpautop( $this->privace_police ) ) );
	}

	public function eraser_date_email( $email_address, $page = 1 ) {
		global $wpdb;
		global $wpda_form_table;

		$ids = $this->get_submission_ids( $email_address );
		if ( empty( $ids ) ) {
			return array(
				'items_removed'  => false,
				'items_retained' => false,
				'messages'       => array(),
				'done'           => true,
			);
		}

		// Delete the uploaded files, then the submissions (their values are removed by the foreign keys).
		wpda_form_delete_submission_attachments( $ids );
		$placeholders = implode( ',', array_fill( 0, count( $ids ), '%d' ) );
		// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom tables; the placeholders are built above.
		$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->wpda_form_submissions} WHERE fk_submit_time_id IN ($placeholders)", $ids ) );
		$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->wpda_form_submit_time} WHERE id IN ($placeholders)", $ids ) );
		// phpcs:enable

		return array(
			'items_removed'  => true,
			'items_retained' => false,
			'messages'       => array(),
			'done'           => true,
		);
	}

	public function exporter_by_email( $email_address, $page = 1 ) {
		$data_to_export = array();
		$export_items   = array();
		$submited_count = 0;
		foreach ( $this->get_date_from_databese( $email_address ) as $field ) {
			if ( 0 === $submited_count ) {
				$submited_count = (int) $field->fk_submit_time_id;
			}
			if ( (int) $field->fk_submit_time_id !== $submited_count ) {
				$submited_count   = (int) $field->fk_submit_time_id;
				$data_to_export[] = array(
					'name'  => '--------------------',
					'value' => '--------------------',
				);
			}
			$data_to_export[] = array(
				'name'  => wpda_form_plain_label( $field->label ),
				'value' => wp_unslash( (string) $field->field_value ),
			);
		}
		if ( ! empty( $data_to_export ) ) {
			$export_items[] = array(
				'group_id'    => 'wpdevart_contact_form',
				'group_label' => 'Contact Form WpDevArt',
				'item_id'     => 'wpdevart-contact-form-' . md5( $email_address ),
				'data'        => $data_to_export,
			);
		}
		return array(
			'data' => $export_items,
			'done' => true,
		);
	}
}
$wpdevart_contact_form_gdpr = new wpdevart_contact_form_gdpr();
