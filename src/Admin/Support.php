<?php
/**
 * Public support destination for Anar users.
 *
 * @package AnarLogin
 */

namespace Anar\Login\Admin;

defined( 'ABSPATH' ) || exit;

final class Support {

	const URL = 'https://mrnwp.ir/anar/#respond';

	public function register() {
		add_action( 'admin_menu', array( $this, 'menu' ), 30 );
	}

	public function menu() {
		add_submenu_page( 'anar-login', __( 'Anar support', 'anar-toolkit' ), __( 'Support and suggestions', 'anar-toolkit' ), 'manage_options', 'anar-toolkit-support', array( self::class, 'render' ) );
	}

	public static function notice() {
		printf( '<a class="anar-admin__support" href="%s"><span class="dashicons dashicons-format-chat" aria-hidden="true"></span>%s</a>', esc_url( admin_url( 'admin.php?page=anar-toolkit-support' ) ), esc_html__( 'Support and suggestions', 'anar-toolkit' ) );
	}

	public static function render() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		Workspace::start( __( 'Anar support', 'anar-toolkit' ) );
		do_action( 'mrns_render_anar' );
		Workspace::end();
	}
}
