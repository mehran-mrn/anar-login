<?php
/**
 * MRN support inbox.
 *
 * @package MRNSupport
 */

defined( 'ABSPATH' ) || exit;
$base = plugin_dir_url( $file ) . 'assets/mrn-support/';
wp_enqueue_style( 'mrns-client-v2', $base . 'support.css', array(), '1.3.0' );
wp_enqueue_script( 'mrns-client-v2', $base . 'support.js', array(), '1.3.0', true );
?>
<section class="mrns" data-brand="<?php echo esc_attr( isset( $config['uid'] ) ? $config['product'] : 'site' ); ?>" dir="rtl" data-support="<?php echo esc_attr( wp_json_encode( $config ) ); ?>">
	<div class="ms-panel"></div>
	<div class="ms-status" role="status"></div>
	<dialog class="ms-dialog" aria-label="پشتیبانی">
		<div class="ms-content"></div>
		<div class="ms-status" role="alert"></div>
	</dialog>
</section>
