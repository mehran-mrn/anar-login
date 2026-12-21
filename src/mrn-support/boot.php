<?php
/**
 * Register a private support workspace inside its product.
 *
 * @package MRNSupport
 */

defined( 'ABSPATH' ) || exit;

return static function ( $file, $menu, $product, $label, $guide ) {
	( require __DIR__ . '/local.php' )( $product );
	$slug = 'anar' === $product ? 'anar-toolkit-support' : $menu . '-support';
	add_action(
		'admin_enqueue_scripts',
		static function () use ( $file, $slug ) {
			if ( ( $GLOBALS['plugin_page'] ?? '' ) === $slug ) {
				wp_enqueue_style( 'mrns-client-v2', plugin_dir_url( $file ) . 'assets/mrn-support/support.css', array(), '1.3.0' );
			}
		}
	);
	add_action(
		'mrns_render_' . $product,
		static function () use ( $file, $product, $label, $guide ) {
			if ( ! current_user_can( 'manage_options' ) ) {
				return;
			}
			$user   = wp_get_current_user();
			$config = array(
				'url'      => add_query_arg(
					array(
						'action'      => 'mrns_local_' . $product,
						'_ajax_nonce' => wp_create_nonce( 'mrns_local_' . $product ),
					),
					admin_url( 'admin-ajax.php' )
				),
				'local'    => true,
				'product'  => $product,
				'products' => array( $product => $label ),
				'guide'    => $guide,
				'site'     => home_url( '/' ),
				'name'     => $user->display_name,
				'email'    => $user->user_email,
				'uid'      => $user->ID,
			);
			require __DIR__ . '/view.php';
		}
	);
};
