<?php
/**
 * Shared support interface.
 *
 * @package MRNSupport
 */

defined( 'ABSPATH' ) || exit;
$base = plugin_dir_url( dirname( __DIR__ ) ) . 'assets/mrn-support/';
wp_enqueue_style( 'mrns-client-v1', $base . 'support.css', array(), '1.0.0' );
wp_enqueue_script( 'mrns-client-v1', $base . 'support.js', array(), '1.0.0', true );
?>
<section class="mrns" dir="rtl" data-support="<?php echo esc_attr( wp_json_encode( $config ) ); ?>">
	<header><span>MRNWP　 /　 <?php echo esc_html( isset( $config['uid'] ) ? $config['products'][ $config['product'] ] : 'مرکز پشتیبانی' ); ?></span>
		<?php
		if ( ! empty( $config['guide'] ) ) :
			?>
			<a href="<?php echo esc_url( $config['guide'] ); ?>" target="_blank" rel="noopener noreferrer">آموزش و پرسش‌های عمومی ↗</a><?php endif; ?>
	</header>
	<div class="ms-card">
		<h2>پشتیبانی خصوصی</h2>
		<div class="ms-panel"></div>
		<div class="ms-status" role="status"></div>
	</div>
	<details class="ms-card ms-news" open>
		<summary>اطلاعیه‌های مهم</summary>
		<div class="ms-feed"></div>
		<small>برای دریافت اطلاعیه، مرورگر شما به mrnwp.ir متصل می‌شود. نام، ایمیل و نشانی سایت ارسال نمی‌شود.</small>
		<button type="button" class="ms-soft ms-refresh">بررسی اطلاعیه‌ها</button>
		<label><input type="checkbox" class="ms-auto"> هنگام باز کردن این صفحه در این مرورگر، خودکار بررسی شود</label>
	</details>
</section>
