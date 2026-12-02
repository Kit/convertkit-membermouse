<?php

namespace Tests;

use lucatume\WPBrowser\TestCase\WPTestCase;

/**
 * Tests the WordPress Cron event that refreshes the OAuth access token.
 *
 * @since   1.5.1
 */
class CronRefreshTokenTest extends WPTestCase
{
	/**
	 * The testing implementation.
	 *
	 * @var \WpunitTester.
	 */
	protected $tester;

	/**
	 * Holds the OAuth client ID sent in the request to refresh the token.
	 *
	 * @since   1.5.1
	 *
	 * @var     bool|string
	 */
	private $requestClientID = false;

	/**
	 * Performs actions before each test.
	 *
	 * @since   1.5.1
	 */
	public function setUp(): void
	{
		parent::setUp();

		// Activate Plugin, to include the Plugin's constants in tests.
		activate_plugins('convertkit-membermouse/convertkit-membermouse.php');

		// Store credentials in the Plugin's settings.
		update_option(
			\ConvertKit_MM_Settings::SETTINGS_NAME,
			[
				'access_token'  => 'existingAccessToken',
				'refresh_token' => 'existingRefreshToken',
			]
		);
	}

	/**
	 * Performs actions after each test.
	 *
	 * @since   1.5.1
	 */
	public function tearDown(): void
	{
		delete_option(\ConvertKit_MM_Settings::SETTINGS_NAME);
		wp_clear_scheduled_hook('convertkit_mm_refresh_token');

		parent::tearDown();
	}

	/**
	 * Test that the refresh token cron event refreshes the access token using this Plugin's
	 * OAuth client ID, when the Kit Plugin isn't active.
	 *
	 * @since   1.5.1
	 */
	public function testRefreshTokenWhenKitPluginInactive()
	{
		// Confirm the Kit Plugin isn't loaded, as its constants would otherwise be defined.
		$this->assertFalse(defined('CONVERTKIT_OAUTH_CLIENT_ID'));

		// Mock the response to the request to refresh the token.
		add_filter('pre_http_request', array( $this, 'mockTokenResponse' ), 10, 3);

		// Run the cron event.
		do_action('convertkit_mm_refresh_token');

		// Confirm the token was refreshed using this Plugin's OAuth client ID.
		$this->assertEquals(CONVERTKIT_MM_OAUTH_CLIENT_ID, $this->requestClientID);

		// Confirm the new tokens were saved.
		$settings = new \ConvertKit_MM_Settings();
		$this->assertEquals('newAccessToken', $settings->get_access_token());
		$this->assertEquals('newRefreshToken', $settings->get_refresh_token());
	}

	/**
	 * Mocks an API response as if a refresh token was used to fetch new tokens,
	 * storing the OAuth client ID sent in the request.
	 *
	 * @since   1.5.1
	 *
	 * @param   mixed  $response       HTTP Response.
	 * @param   array  $parsed_args    Request arguments.
	 * @param   string $url            Request URL.
	 * @return  mixed
	 */
	public function mockTokenResponse( $response, $parsed_args, $url )
	{
		// Only mock requests made to the /token endpoint.
		if ( strpos( $url, 'https://api.kit.com/oauth/token' ) === false ) {
			return $response;
		}

		// Store the OAuth client ID sent in the request.
		$body                  = is_string( $parsed_args['body'] ) ? json_decode( $parsed_args['body'], true ) : $parsed_args['body'];
		$this->requestClientID = $body['client_id'];

		return array(
			'headers'       => array(),
			'body'          => wp_json_encode(
				array(
					'access_token'  => 'newAccessToken',
					'refresh_token' => 'newRefreshToken',
					'token_type'    => 'bearer',
					'created_at'    => 1735660800,
					'expires_in'    => 10000,
					'scope'         => 'public',
				)
			),
			'response'      => array(
				'code'    => 200,
				'message' => 'OK',
			),
			'cookies'       => array(),
			'http_response' => null,
		);
	}
}
