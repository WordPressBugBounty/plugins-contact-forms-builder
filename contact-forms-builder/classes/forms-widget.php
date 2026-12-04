<?php
/**
 * WpDevArt Contact Forms Widget
 * Adding WpDevArt Forms dropdown list to the widgets
 * @package WpDevArt Contact Forms
 * @since 1.0
 */

if ( ! defined( 'ABSPATH' ) ) exit;

class wpdevartFormsWidget extends WP_Widget {

	/*############  Construct function ################*/

	public function __construct() {
		$widget_options = array(
			'classname'   => 'wpdevart_forms',
			'name'        => 'wpdevart Forms',
			'description' => 'Display any form created by wpdevart Forms',
		);
		parent::__construct( 'wpdevart-forms', 'wpdevart Forms Widget', $widget_options );
	}

	// Widget output on the front end.
	public function widget( $args, $instance ) {
		$title   = isset( $instance['title'] ) ? (string) $instance['title'] : '';
		$form_id = isset( $instance['forms_list'] ) ? absint( $instance['forms_list'] ) : 0;

		echo $args['before_widget']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Markup provided by the theme.
		echo '<h2 class="widget-title">' . esc_html( $title ) . '</h2>';
		if ( $form_id ) {
			echo do_shortcode( '[wpdevart_forms id=' . $form_id . ']' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- The shortcode output is escaped.
		}
		echo $args['after_widget']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Markup provided by the theme.
	}

	// Saves the widget settings.
	public function update( $new_instance, $old_instance ) {
		return array(
			'title'      => isset( $new_instance['title'] ) ? sanitize_text_field( $new_instance['title'] ) : '',
			'forms_list' => isset( $new_instance['forms_list'] ) ? absint( $new_instance['forms_list'] ) : 0,
		);
	}

	/*############  Widget settings form ################*/
	public function form( $instance ) {
		$defaults = array(
			'title'      => '',
			'forms_list' => '',
		);
		$instance = wp_parse_args( (array) $instance, $defaults );
		?>
	<div id="wpdevart-forms-widget" class="wpdevart-widget">
		<p>
			<label for="<?php echo esc_attr( $this->get_field_id( 'title' ) ); ?>">Form Title  </label>
			<input style="width: 100%" name="<?php echo esc_attr( $this->get_field_name( 'title' ) ); ?>" id="<?php echo esc_attr( $this->get_field_id( 'title' ) ); ?>"  type="text" value="<?php echo esc_attr( $instance['title'] ); ?>" class="title" placeholder="optional form title" />
		</p>
		<?php
		global $wpdb;
		global $wpda_form_table;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom table, no user input.
		$wpdevart_forms = $wpdb->get_results( "SELECT id, name FROM {$wpdb->wpda_form_forms}" );

		if ( count( $wpdevart_forms ) > 0 ) {
			?>
			<label for="<?php echo esc_attr( $this->get_field_id( 'forms_list' ) ); ?>">Select Form  </label>
			<div class="wpdevart-select">
				<select style="height:34px;padding-left:8px;font-size: 14px;width:100%;" name="<?php echo esc_attr( $this->get_field_name( 'forms_list' ) ); ?>" id="<?php echo esc_attr( $this->get_field_id( 'forms_list' ) ); ?>">
				<?php foreach ( $wpdevart_forms as $form ) { ?>
					<option value="<?php echo esc_attr( $form->id ); ?>" <?php selected( (int) $instance['forms_list'], (int) $form->id ); ?>><?php echo esc_html( wpda_form_plain_label( $form->name ) ); ?></option>
				<?php } ?>
				</select>
			</div>
			<br>
			<?php
		} else {
			echo '<label>No any form created yet. Please create a form from wpdevart Forms, then a list of forms will be displayed here.</label>';
		}
		?>
	</div><!-- / .wpdevart-widget -->
		<?php
	}
}

/*############  Form Widget Functions  ################*/

function wpda_form_widget_init() {
	register_widget( 'wpdevartFormsWidget' );
}
add_action( 'widgets_init', 'wpda_form_widget_init' );
