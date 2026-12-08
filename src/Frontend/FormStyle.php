<?php
/**
 * Lightweight, scoped form styling.
 *
 * @package AnarLogin
 */

namespace Anar\Login\Frontend;

use Anar\Login\Infrastructure\Settings;

defined( 'ABSPATH' ) || exit;

final class FormStyle {
	/** Accept flat CSS rules only; no imports, resources or selectors outside the form. */
	public static function sanitize( $css ) {
		$css = substr( (string) $css, 0, 10000 );
		$css = preg_replace( '#/\*.*?\*/#s', '', $css );
		if ( preg_match( '/[<>@\\\\]|url\s*\(|expression\s*\(|behavior\s*:|-moz-binding/i', $css ) ) {
			return '';
		}
		$rules = '';
		preg_match_all( '/([^{}]+)\{([^{}]*)\}/', $css, $matches, PREG_SET_ORDER );
		foreach ( $matches as $rule ) {
			$selectors = array_map( 'trim', explode( ',', trim( $rule[1] ) ) );
			$valid = true;
			foreach ( $selectors as $selector ) {
				if ( ! preg_match( '/^&(?:[\s.:#\[>][a-zA-Z0-9\s_.:#\[\]="\x27()\->+*^-]*)?$/D', $selector ) ) {
					$valid = false;
				}
			}
			if ( $valid ) {
				$rules .= implode( ', ', $selectors ) . ' {' . trim( $rule[2] ) . '}\n';
			}
		}
		return trim( str_replace( '\n', "\n", $rules ) );
	}

	public static function variables( Settings $settings ) {
		$css = '--anar-accent:' . ( sanitize_hex_color( $settings->get( 'brand_color' ) ) ?: '#d81b3f' ) . ';';
		foreach ( array( 'form_background' => 'surface', 'form_text_color' => 'ink', 'form_border_color' => 'line' ) as $key => $variable ) {
			$css .= '--anar-' . $variable . ':' . sanitize_hex_color( $settings->get( $key ) ) . ';';
		}
		foreach ( array( 'form_radius' => 'radius', 'form_border_width' => 'border-width', 'form_input_radius' => 'input-radius' ) as $key => $variable ) {
			$css .= '--anar-' . $variable . ':' . max( 0, min( 48, (int) $settings->get( $key ) ) ) . 'px;';
		}
		return $css;
	}

	/** Included with form HTML so lazy popups receive the same saved CSS. */
	public static function custom( Settings $settings ) {
		$css = self::sanitize( $settings->get( 'form_custom_css', '' ) );
		return $css ? '<style>' . str_replace( '&', '.anar-modal .anar-auth', $css ) . '</style>' : '';
	}
}
