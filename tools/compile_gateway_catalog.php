<?php
/** Build-time metadata extraction; provider constructors and networks never run. */
define( 'ABSPATH', dirname( __DIR__ ) . '/' );
define( 'ANAR_LOGIN_PATH', ABSPATH );
require ABSPATH . 'src/Autoloader.php';
\Anar\Login\Autoloader::register();
function __( $value ) {
	return $value; }
function esc_html__( $value ) {
	return $value; }
function esc_attr__( $value ) {
	return $value; }

$root = ABSPATH . 'src/Vendor/Wsms/';
$manifest = json_decode( file_get_contents( $root . 'manifest.json' ), true );
$catalog = array();
$base = new \Anar\Login\Vendor\Wsms\Gateway();
foreach ( $manifest['gateways'] as $slug => $entry ) {
	$source = file_get_contents( $root . 'Gateways/' . $entry['file'] );
	require_once $root . 'Gateways/' . $entry['file'];
	$class = 'Anar\\Login\\Vendor\\Wsms\\Gateway\\' . $entry['class'];
	$reflection = new ReflectionClass( $class );
	$object = $reflection->newInstanceWithoutConstructor();
	// Evaluate only the literal field array. Reject any other PHP operation.
	$tokens = token_get_all( $source );
	foreach ( $tokens as $i => $token ) {
		if ( ! is_array( $token ) || $token[0] !== T_VARIABLE || $token[1] !== '$this' ) {
			continue;
		}
		$tail = array_slice( $tokens, $i + 1 );
		$flat = '';
		foreach ( $tail as $part ) {
			$flat .= is_array( $part ) ? $part[1] : $part;
			if ( $part === ';' ) {
				break;
			}
		}
		if ( ! preg_match( '/^->gatewayFields\s*=\s*(.+);$/s', $flat, $match ) ) {
			continue;
		}
		$safe = true;
		foreach ( token_get_all( '<?php ' . $match[1] ) as $part ) {
			if ( is_array( $part ) && ! in_array( $part[0], array( T_OPEN_TAG, T_WHITESPACE, T_CONSTANT_ENCAPSED_STRING, T_ARRAY, T_DOUBLE_ARROW, T_LNUMBER, T_DNUMBER, T_COMMENT, T_DOC_COMMENT, T_STRING ), true ) ) {
				$safe = false;
			}
			if ( is_array( $part ) && $part[0] === T_STRING && ! in_array( $part[1], array( '__', 'esc_html__', 'esc_attr__', 'array', 'true', 'false', 'null' ), true ) ) {
				$safe = false;
			}
		}
		if ( $safe ) {
			$object->gatewayFields = eval( 'return ' . $match[1] . ';' );
		}
	}
	$fields = $object->gatewayFields;
	$usesKey = $object->has_key || preg_match( '/\$this->has_key\s*=\s*true/', $source );
	if ( ! $usesKey && $fields === $base->gatewayFields ) {
		unset( $fields['has_key'] );
	}
	$entry['fields'] = array();
	foreach ( $fields as $key => $field ) {
		$key = $key === 'has_key' ? 'api_key' : $key;
		$type = ( $field['type'] ?? '' ) === 'select' ? 'select' : 'text';
		$entry['fields'][ $key ] = array( 'label' => $field['name'] ?? $key, 'type' => $type, 'options' => $field['options'] ?? array(), 'placeholder' => $field['place_holder'] ?? '', 'help' => strip_tags( $field['desc'] ?? '' ) );
	}
	$entry['required'] = array();
	foreach ( $entry['fields'] as $key => $field ) {
		if ( ! preg_match( '/optional|اختیاری/ui', $field['label'] . ' ' . $field['help'] ) ) {
			$entry['required'][] = $key;
		}
	}
	$entry['phone_format'] = preg_match( '/validateNumber\s*=\s*[\x22\x27][^\x22\x27]*09/i', $source ) ? 'iran' : ( 'websmscy' === $slug ? 'cyprus' : 'e164' );
	$entry['region'] = 'iran' === $entry['phone_format'] ? 'iran' : 'international';
	$entry['soap'] = strpos( $source, 'SoapClient' ) !== false || strpos( $source, 'nusoap' ) !== false;
	$entry['legacy_http'] = (bool) preg_match( '#[\x22\x27]http://#', $source );
	$entry['template'] = strpos( $source, 'messageVariables' ) !== false && ( strpos( $source, 'getTemplateIdAndMessageBody' ) !== false || strpos( $source, 'setTemplateIdAndMessageBody' ) !== false );
	$catalog[ $slug ] = $entry;
}
if ( ! is_dir( $root . 'Definitions' ) ) {
	mkdir( $root . 'Definitions' );
}
foreach ( $catalog as $key => $entry ) {
	file_put_contents( $root . 'Definitions/' . $key . '.php', "<?php\nreturn " . var_export( $entry, true ) . ";\n" );
}
file_put_contents( $root . 'Index.php', "<?php\nreturn " . var_export( array_fill_keys( array_keys( $catalog ), true ), true ) . ";\n" );
file_put_contents( $root . 'Catalog.php', "<?php\n/** Compiled metadata; no transport code is loaded by this file. */\nreturn " . var_export( $catalog, true ) . ";\n" );
echo count( $catalog ) . " metadata records compiled without constructing gateways.\n";
