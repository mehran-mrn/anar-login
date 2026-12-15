<?php
/**
 * Provider credential storage and migration tests.
 *
 * @package AnarLogin
 */

use Anar\Login\Auth\GoogleClient;
use Anar\Login\Infrastructure\Secrets;
use PHPUnit\Framework\TestCase;

require_once dirname( __DIR__, 2 ) . '/src/Infrastructure/Settings.php';

require_once dirname( __DIR__, 2 ) . '/src/Auth/GoogleClient.php';

final class SecretsTest extends TestCase {
	public function test_pkce_matches_only_the_original_state() {
		$first = GoogleClient::verifier( 'test-state' );
		$this->assertMatchesRegularExpression( '/^[a-zA-Z0-9_-]{64}$/D', $first );
		$this->assertSame( $first, GoogleClient::verifier( 'test-state' ) );
		$this->assertNotSame( $first, GoogleClient::verifier( 'other-state' ) );
	}

	public function test_migration_and_repeated_saves() {
		$legacy = array(
			'google_secret' => 'google-test-secret',
			'social_accounts' => array( 'example' => array( 'secret' => 'oauth-test-secret', 'client_id' => 'public-id' ) ),
			'provider_example' => array( 'api_key' => 'test-api-key', 'password' => 'test-password', 'token' => 'test-token', 'from' => '1234' ),
			'firebase' => array( 'api_key' => 'public-client-key' ),
		);
		$this->assertSame( $legacy, Secrets::read( $legacy ) );
		$stored = Secrets::protect( $legacy, $legacy );
		foreach ( array( 'google-test-secret', 'oauth-test-secret', 'test-api-key', 'test-password', 'test-token' ) as $value ) {
			$this->assertStringNotContainsString( $value, wp_json_encode( $stored ) );
		}
		$this->assertSame( '1234', $stored['provider_example']['from'] );
		$this->assertSame( $legacy['firebase'], $stored['firebase'] );
		$this->assertSame( $legacy, Secrets::read( $stored ) );
		$this->assertSame( $stored, Secrets::protect( $stored, $stored ) );
		$this->assertSame( $stored, Secrets::protect( $legacy, $stored ) );
		$legacy['provider_example']['password'] = 'updated';
		$next = Secrets::protect( $legacy, $stored );
		$this->assertSame( $legacy, Secrets::read( $next ) );
		$this->assertSame( $stored, Secrets::protect( $stored, $next ) );
		$this->assertSame( $stored['google_secret'], $next['google_secret'] );
	}

	public function test_authenticated_envelopes_are_bound_to_the_field() {
		$sealed = Secrets::seal( 'example', 'google_secret' );
		$this->assertNotSame( $sealed, Secrets::seal( 'example', 'google_secret' ) );
		$this->assertFalse( Secrets::open( $sealed, 'provider_example/token' ) );
		$this->assertFalse( Secrets::open( 'legacy', 'cache' ) );
		$damaged = array( 'google_secret' => substr( $sealed, 0, -6 ) );
		$this->assertSame( '', Secrets::read( $damaged )['google_secret'] );
		$this->assertSame( $damaged, Secrets::protect( Secrets::read( $damaged ), $damaged ) );
	}
}
