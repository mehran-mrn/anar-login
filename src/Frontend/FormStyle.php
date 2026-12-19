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

	const RANGES = array(
		'form_size' => array( 12, 24 ),
		'form_weight' => array( 100, 900 ),
		'form_width' => array( 300, 760 ),
		'form_padding' => array( 0, 48 ),
	);

	public static function design( $input ) {
		$out = array();
		foreach ( self::RANGES as $key => $range ) {
			if ( isset( $input[ $key ] ) ) {
				$out[ $key ] = is_numeric( $input[ $key ] ) ? max( $range[0], min( $range[1], (int) $input[ $key ] ) ) : '';
			}
		}
		foreach ( array( 'form_title', 'form_intro', 'form_send', 'form_verify', 'form_family', 'form_font' ) as $key ) {
			if ( isset( $input[ $key ] ) && is_string( $input[ $key ] ) ) {
				preg_match( 'form_intro' === $key ? '/^.{0,240}/us' : '/^.{0,70}/us', sanitize_text_field( $input[ $key ] ), $match );
				$out[ $key ] = $match[0] ?? '';
			}
		}
		if ( isset( $out['form_font'] ) && ! in_array( $out['form_font'], array( 'default', 'theme', 'custom' ), true ) ) {
			$out['form_font'] = 'default';
		}
		if ( isset( $out['form_family'] ) && ! preg_match( '/^[\p{L}\p{N} _-]+$/uD', $out['form_family'] ) ) {
			$out['form_family'] = '';
		}
		return $out;
	}

	public static function variables( Settings $settings ) {
		$css = '--anar-accent:' . ( sanitize_hex_color( $settings->get( 'brand_color' ) ) ?: '#d81b3f' ) . ';';
		foreach ( array( 'form_background' => 'surface', 'form_text_color' => 'ink', 'form_border_color' => 'line' ) as $key => $variable ) {
			$css .= '--anar-' . $variable . ':' . sanitize_hex_color( $settings->get( $key ) ) . ';';
		}
		foreach ( array( 'form_radius' => 'radius', 'form_border_width' => 'border-width', 'form_input_radius' => 'input-radius' ) as $key => $variable ) {
			$css .= '--anar-' . $variable . ':' . max( 0, min( 48, (int) $settings->get( $key ) ) ) . 'px;';
		}
		$design = self::design( $settings->all() );
		if ( 'theme' === $design['form_font'] ) {
			$css .= 'font-family:inherit;';
		} elseif ( 'custom' === $design['form_font'] && $design['form_family'] ) {
			$css .= '--anar-font:"' . $design['form_family'] . '",sans-serif;';
		}
		if ( $design['form_width'] ) {
			$css .= 'width:min(100%,' . $design['form_width'] . 'px);';
		}
		return $css;
	}

	/** Included with form HTML so lazy popups receive the same saved CSS. */
	public static function custom( Settings $settings ) {
		$css = self::sanitize( $settings->get( 'form_custom_css', '' ) );
		$d = self::design( $settings->all() );
		$rules = $d['form_width'] ? '.anar-modal{width:min(calc(100% - 24px),' . $d['form_width'] . 'px)}' : '';
		if ( 'theme' === $d['form_font'] ) {
			$rules .= '.anar-modal,.anar-auth.anar-login-card *{font-family:inherit}';
		}
		if ( '' !== $d['form_padding'] ) {
			$rules .= '.anar-auth .anar-auth__body{padding:' . $d['form_padding'] . 'px}';
		}
		$type = $d['form_size'] ? 'font-size:' . $d['form_size'] . 'px;' : '';
		$type .= $d['form_weight'] ? 'font-weight:' . $d['form_weight'] . ';' : '';
		if ( 'theme' === $d['form_font'] ) {
			$type .= 'font-family:inherit;';
		}
		if ( $type ) {
			$rules .= '.anar-auth .anar-auth__intro p,.anar-auth .anar-form label,.anar-auth .anar-form input,.anar-auth .anar-btn{' . $type . '}';
		}
		return ( $rules ? '<style>' . $rules . '</style>' : '' ) . ( $css ? '<style>' . str_replace( '&', '.anar-modal .anar-auth', $css ) . '</style>' : '' );
	}
}
