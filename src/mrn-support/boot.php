<?php
/**
 * Register a private support workspace inside its product.
 *
 * @package MRNSupport
 */

defined( 'ABSPATH' ) || exit;

return static function ( $file, $menu, $product, $label, $guide ) {
	$slug = 'anar' === $product ? 'anar-toolkit-support' : $menu . '-support';
	add_action(
		'admin_enqueue_scripts',
		static function () use ( $file, $slug ) {
			if ( ( $GLOBALS['plugin_page'] ?? '' ) === $slug ) {
				wp_enqueue_style( 'mrns-client-v2', plugin_dir_url( $file ) . 'assets/mrn-support/support.css', array(), '1.2.0' );
			}
		}
	);
	add_action(
		'mrns_render_' . $product,
		static function () use ( $file, $product, $label, $guide ) {
			if ( ! current_user_can( 'manage_options' ) ) {
				return;
			}
			$user    = wp_get_current_user();
			$version = get_file_data( $file, array( 'version' => 'Version' ) )['version'];
			$config  = array(
				'url'      => 'https://mrnwp.ir/wp-json/mrns/v1/support',
				'product'  => $product,
				'products' => array( $product => $label ),
				'guide'    => $guide,
				'site'     => home_url( '/' ),
				'name'     => $user->display_name,
				'email'    => $user->user_email,
				'info'     => 'Plugin ' . $version . ' • WordPress ' . get_bloginfo( 'version' ) . ' • PHP ' . PHP_VERSION,
				'uid'      => $user->ID,
			);
			require __DIR__ . '/view.php';
		}
	);
};
