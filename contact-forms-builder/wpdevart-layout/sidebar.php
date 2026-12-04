<?php
if ( ! defined( 'ABSPATH' ) ) exit;

// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Only used to highlight the current tab.
$page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : '';
?>
<div class="options-area">
<aside class="sidebar pull-left">
	<div class="wpdevart-tabs">
		<ul class="nav nav-tabs">
			<li <?php echo ( $page === $this->slug['list'] ) ? "class='active'" : ''; ?>>
				<a href="<?php echo esc_url( admin_url( 'admin.php?page=' . $this->slug['list'] ) ); ?>">Forms</a>
			</li>

			<?php if ( $page === $this->slug['submissions'] ) { ?>
			<li class="active">
				<a href="<?php echo esc_url( admin_url( 'admin.php?page=' . $this->slug['submissions'] ) ); ?>">Submissions</a>
			</li>
			<?php } ?>

			<li <?php echo ( $page === $this->slug['add_new'] ) ? "class='active'" : ''; ?>>
				<a href="<?php echo esc_url( admin_url( 'admin.php?page=' . $this->slug['add_new'] ) ); ?>">Add New</a>
			</li>

			<?php if ( $page === $this->slug['edit'] ) { ?>
			<li class="active">
				<a href="<?php echo esc_url( admin_url( 'admin.php?page=' . $this->slug['edit'] ) ); ?>">Edit</a>
			</li>
			<?php } ?>

			<li <?php echo ( $page === $this->slug['styling'] ) ? "class='active'" : ''; ?>>
				<a href="<?php echo esc_url( admin_url( 'admin.php?page=' . $this->slug['styling'] ) ); ?>">Styling<span class="wpdevart_pro_span"> (PRO)</span></a>
			</li>

			<?php if ( $page === $this->slug['settings'] ) { ?>
			<li class="active">
				<a href="<?php echo esc_url( admin_url( 'admin.php?page=' . $this->slug['settings'] ) ); ?>">Settings</a>
			</li>
			<?php } ?>
		</ul>
	</div>
</aside><!-- / WpDevArt-sidebar -->
