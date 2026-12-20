<?php
/**
 * Shared support interface.
 *
 * @package MRNSupport
 */

defined( 'ABSPATH' ) || exit;
return static function ( $file, $menu, $product, $label, $guide ) {
	add_action(
		'admin_menu',
		static function () use ( $file, $menu, $product, $label, $guide ) {
			$title = is_rtl() ? 'آموزش و پشتیبانی' : 'Help & support';
			$hook = add_submenu_page(
				$menu,
				$title,
				$title,
				'manage_options',
				$menu . '-support',
				static function () use ( $file, $product, $label, $guide ) {
					$user = wp_get_current_user();
					$version = get_file_data( $file, array( 'version' => 'Version' ) )['version'];
					$config = array(
						'url' => 'https://mrnwp.ir/wp-json/mrns/v1/support',
						'product' => $product,
						'products' => array( $product => $label ),
						'guide'  => $guide,
						'site' => home_url( '/' ),
						'name' => $user->display_name,
						'email'  => $user->user_email,
						'info' => 'Plugin ' . $version . ' • WordPress ' . get_bloginfo( 'version' ) . ' • PHP ' . PHP_VERSION,
						'uid' => $user->ID,
					);
					echo '<div class="wrap">';
					require __DIR__ . '/view.php';
					echo '</div>';
				}
			);
			if ( $hook ) {
				add_action(
					'admin_print_styles-' . $hook,
					static function () {
						wp_enqueue_style( 'mrns-client-v1', plugin_dir_url( dirname( __DIR__ ) ) . 'assets/mrn-support/support.css', array(), '1.0.0' );
					}
				);
			}
		},
		99
	);
};
