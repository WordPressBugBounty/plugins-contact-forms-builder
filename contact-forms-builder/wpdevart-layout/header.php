<?php
if ( ! defined( 'ABSPATH' ) ) exit;

// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Only used to highlight the current tab.
$wpda_form_page   = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : '';
$wpda_form_chunks = array_pad( explode( '-', $wpda_form_page ), 2, '' );
?>
<div class="wpdevart_plugins_header div-for-clear">
	<div class="wpdevart_plugins_get_pro div-for-clear">
		<div class="wpdevart_plugins_get_pro_info">
			<h3>WpDevArt Contact Form Premium</h3>
			<p>Powerful and Customizable Contact Form</p>
		</div>
			<a target="_blank" href="https://wpdevart.com/wordpress-contact-form-plugin/" class="wpdevart_upgrade">Upgrade</a>
	</div>
	<a target="_blank" href="<?php echo esc_url( wpdevart_contactform_support_url ); ?>" class="wpdevart_support">Have any Questions? Get a quick support!</a>
</div>
<header class="header">
	<div class="main-bar">
		<div class="col-sm-5">
			<div class="logo"><a href="https://wpdevart.com/" target="_blank"><img src="<?php echo esc_url( wpda_form_PLUGIN_URI . 'assets/images/logo.png' ); ?>" alt="wpdevart Forms"></a></div>
		</div>
		<div class="col-sm-7">
			<div class="theme-info">

			</div><!-- .theme-info -->
		</div>
		<div class="clearfix"></div>
	</div>
	<?php
	// When a wpdevart theme is active, its menu items are shown here instead of in the sidebar.
	if ( wpda_form_is_wpdevart_theme() ) {
		$wpda_form_tab = $wpda_form_chunks[1];
		?>
	<div class="lower-bar">
		<ul class="options-links-tabs">
			<li <?php echo ( 'options' === $wpda_form_tab ) ? "class='active'" : ''; ?>><a href="<?php echo esc_url( admin_url( 'admin.php?page=wpdevart-options' ) ); ?>">THEME Options</a></li>
			<?php if ( class_exists( 'wpdevartForms' ) ) { ?>
			<li <?php echo ( 'forms' === $wpda_form_tab ) ? "class='active'" : ''; ?>><a href="<?php echo esc_url( admin_url( 'admin.php?page=wpdevart-forms-list' ) ); ?>">wpdevart Forms</a></li>
			<?php } if ( class_exists( 'wpdevartSliders' ) ) { ?>
			<li <?php echo ( 'sliders' === $wpda_form_tab ) ? "class='active'" : ''; ?>><a href="<?php echo esc_url( admin_url( 'admin.php?page=wpdevart-sliders-list' ) ); ?>">wpdevart Sliders</a></li>
			<?php } ?>
			<li <?php echo ( 'demo' === $wpda_form_tab ) ? "class='active'" : ''; ?>><a href="<?php echo esc_url( admin_url( 'admin.php?page=wpdevart-demo-importer' ) ); ?>">DEMO Importer</a></li>
			<li <?php echo ( 'system' === $wpda_form_tab ) ? "class='active'" : ''; ?>><a href="<?php echo esc_url( admin_url( 'admin.php?page=wpdevart-system-status' ) ); ?>">SYSTEM Status</a></li>
		</ul>
		<div class="clearfix"></div>
	</div>
	<?php } ?>
</header><!-- / .WpDevArt-header -->
