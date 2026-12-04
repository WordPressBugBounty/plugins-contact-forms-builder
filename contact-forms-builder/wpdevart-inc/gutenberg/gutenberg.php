<?php
/**
 * "WpDevArt Contact Form" block for the block editor.
 *
 * @package WpDevArt Contact Forms
 */

if ( ! defined( 'ABSPATH' ) ) exit;

class wpda_form_gutenberg {

	public function __construct() {
		$this->hooks_for_gutenberg();
	}

	/*###################### Hooks for Gutenberg ##################*/

	private function hooks_for_gutenberg() {
		add_action( 'init', array( $this, 'guthenberg_init' ) );
		add_action( 'enqueue_block_editor_assets', array( $this, 'editor_data' ) );
	}

	/*###################### Gutenberg function ##################*/

	public function guthenberg_init() {
		if ( ! function_exists( 'register_block_type' ) ) {
			// Gutenberg is not active.
			return;
		}
		register_block_type(
			'wpdevart-form/form',
			array(
				'style'         => 'wpda_form_gutenberg_css',
				'editor_script' => 'wpda_form_gutenberg_js',
			)
		);
	}

	/**
	 * Gives the block the list of forms (only in the editor).
	 *
	 * @return void
	 */
	public function editor_data() {
		wp_add_inline_script(
			'wpda_form_gutenberg_js',
			'var wpda_form_gutenberg = ' . wp_json_encode(
				array(
					'forms'      => (object) $this->get_forms(),
					'other_data' => $this->other_dates(),
				)
			) . ';',
			'before'
		);
	}

	/*###################### Get forms function ##################*/

	private function get_forms() {
		global $wpdb;
		global $wpda_form_table;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom table, no user input.
		$wpdevart_forms = $wpdb->get_results( "SELECT id, name FROM {$wpdb->wpda_form_forms}" );
		$array          = array();
		foreach ( (array) $wpdevart_forms as $form ) {
			$array[ (int) $form->id ] = wpda_form_plain_label( $form->name );
		}
		return $array;
	}

	/*###################### Function for the other data ##################*/

	private function other_dates() {
		return array( 'icon_src' => wpda_form_PLUGIN_URI . 'assets/images/tinmce_content.png' );
	}
}
