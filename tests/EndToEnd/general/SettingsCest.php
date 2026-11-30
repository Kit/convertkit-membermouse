<?php

namespace Tests\EndToEnd;

use Tests\Support\EndToEndTester;

/**
 * Tests the Plugin settings screen.
 *
 * @since   1.2.0
 */
class SettingsCest
{
	/**
	 * Run common actions before running the test functions in this class.
	 *
	 * @since   1.2.0
	 *
	 * @param   EndToEndTester $I  Tester.
	 */
	public function _before(EndToEndTester $I)
	{
		// Activate Plugins.
		$I->activateConvertKitPlugin($I);
		$I->activateThirdPartyPlugin($I, 'membermouse-platform');
	}

	/**
	 * Test that no PHP errors or notices are displayed on the Plugin's Setting screen
	 * and a Connect button is displayed when no credentials exist.
	 *
	 * @since   1.3.0
	 *
	 * @param   EndToEndTester $I  Tester.
	 */
	public function testNoCredentials(EndToEndTester $I)
	{
		// Go to the Plugin's Settings Screen.
		$I->amOnAdminPage('options-general.php?page=convertkit-mm');

		// Confirm no option is displayed to save settings, as the Plugin isn't authenticated.
		$I->dontSeeElementInDOM('input#submit');

		// Confirm the Connect button displays.
		$I->see('Connect');
		$I->dontSee('Disconnect');

		// Check that a link to the OAuth auth screen exists.
		$I->seeInSource('<a href="https://app.kit.com/oauth/authorize?client_id=' . $_ENV['CONVERTKIT_OAUTH_CLIENT_ID'] . '&amp;response_type=code&amp;redirect_uri=' . urlencode( $_ENV['KIT_OAUTH_REDIRECT_URI'] ) );

		// Check the state parameter returns to the settings screen, with a nonce.
		$state = $I->apiDecodeStateFromOAuthURL($I->grabAttributeFrom('a[href*="oauth/authorize"]', 'href'));
		$I->assertEquals($_ENV['CONVERTKIT_OAUTH_CLIENT_ID'], $state['client_id']);
		$I->assertStringStartsWith($_ENV['WORDPRESS_URL'] . '/wp-admin/options-general.php?', $state['return_to']);
		$I->assertStringContainsString('page=convertkit-mm', $state['return_to']);
		$I->assertStringContainsString('nonce=', $state['return_to']);

		// Click the connect button.
		$I->click('Connect');

		// Confirm the ConvertKit hosted OAuth login screen is displayed.
		$I->waitForElementVisible('body.sessions');
		$I->seeInSource('oauth/authorize?client_id=' . $_ENV['CONVERTKIT_OAUTH_CLIENT_ID']);
	}


	/**
	 * Test that no PHP errors or notices are displayed on the Plugin's Setting screen,
	 * and a warning is displayed that the supplied credentials are invalid, when
	 * e.g. the access token has been revoked.
	 *
	 * @since   1.3.0
	 *
	 * @param   EndToEndTester $I  Tester.
	 */
	public function testInvalidCredentials(EndToEndTester $I)
	{
		// Setup Plugin.
		$I->setupConvertKitPlugin(
			$I,
			[
				'access_token'  => 'fakeAccessToken',
				'refresh_token' => 'fakeRefreshToken',
			]
		);

		// Go to the Plugin's Settings Screen.
		$I->amOnAdminPage('options-general.php?page=convertkit-mm');

		// Confirm the Connect button displays.
		$I->see('Connect');
		$I->dontSee('Disconnect');
		$I->dontSeeElementInDOM('input#submit');

		// Check that a notice is displayed that the API credentials are invalid.
		$I->seeErrorNotice($I, 'Kit for MemberMouse: Authorization failed. Please connect your Kit account.');
	}

	/**
	 * Test that no PHP errors or notices are displayed on the Plugin's Setting screen,
	 * when valid credentials exist.
	 *
	 * @since   1.3.0
	 *
	 * @param   EndToEndTester $I  Tester.
	 */
	public function testValidCredentials(EndToEndTester $I)
	{
		// Setup Plugin.
		$I->setupConvertKitPlugin($I);

		// Go to the Plugin's Settings Screen.
		$I->amOnAdminPage('options-general.php?page=convertkit-mm');

		// Confirm the Disconnect and Save Settings buttons display.
		$I->see('Disconnect');
		$I->seeElementInDOM('input#submit');

		// Save Settings to confirm credentials are not lost.
		$I->click('Save Settings');

		// Check that no PHP warnings or notices were output.
		$I->checkNoWarningsAndNoticesOnScreen($I);

		// Confirm the Disconnect and Save Settings buttons display.
		$I->see('Disconnect');
		$I->seeElementInDOM('input#submit');

		// Navigate to the WordPress Admin.
		$I->amOnAdminPage('index.php');

		// Check that no notice is displayed that the API credentials are invalid.
		$I->dontSeeErrorNotice($I, 'Kit for MemberMouse: Authorization failed. Please connect your Kit account.');
	}

	/**
	 * Test that the credentials and resources are deleted on disconnect.
	 *
	 * @since   1.4.1
	 *
	 * @param   EndToEndTester $I  Tester.
	 */
	public function testCredentialsAndResourcesAreDeletedOnDisconnect(EndToEndTester $I)
	{
		// Setup Plugin.
		$I->setupConvertKitPlugin($I);

		// Go to the Plugin's Settings Screen.
		$I->amOnAdminPage('options-general.php?page=convertkit-mm');

		// Fake the API Key, Access and Refresh Tokens; if we revoke the tokens used for tests, future tests will fail.
		$I->setupConvertKitPlugin(
			$I,
			[
				'access_token'  => 'fakeAccessToken',
				'refresh_token' => 'fakeRefreshToken',
				'token_expires' => time() + 3600,
				'api-key'       => 'fakeAPIKey',
			]
		);

		// Disconnect the Plugin connection to Kit.
		$I->click('Disconnect');

		// Check credentials are removed from the settings.
		$settings = $I->grabOptionFromDatabase('convertkit-mm-options');
		$I->assertEmpty($settings['access_token']);
		$I->assertEmpty($settings['refresh_token']);
		$I->assertEmpty($settings['token_expires']);
		$I->assertEmpty($settings['api-key']);

		// Check cached resources are removed from the database on disconnection.
		$I->dontSeeOptionInDatabase('convertkit-mm-custom-fields');
		$I->dontSeeOptionInDatabase('convertkit-mm-custom-fields_last_queried');
		$I->dontSeeOptionInDatabase('convertkit-mm-tags');
		$I->dontSeeOptionInDatabase('convertkit-mm-tags_last_queried');

		// Confirm the Connect button displays.
		$I->see('Connect');
		$I->dontSee('Disconnect');
		$I->dontSeeElementInDOM('input#submit');
	}

	/**
	 * Test that saving settings on the settings screen with no changes
	 * works with no errors.
	 *
	 * @since   1.2.0
	 *
	 * @param   EndToEndTester $I  Tester.
	 */
	public function testSaveSettingsWithNoChanges(EndToEndTester $I)
	{
		// Setup Plugin.
		$I->setupConvertKitPlugin($I);

		// Go to the Plugin's Settings Screen.
		$I->amOnAdminPage('options-general.php?page=convertkit-mm');

		// Click save settings.
		$I->click('Save Settings');

		// Check that no PHP warnings or notices were output.
		$I->checkNoWarningsAndNoticesOnScreen($I);
	}

	/**
	 * Test that custom field changes on the settings screen
	 * works with no errors.
	 *
	 * @since   1.2.8
	 *
	 * @param   EndToEndTester $I  Tester.
	 */
	public function testSaveCustomFieldsAssignment(EndToEndTester $I)
	{
		// Setup Plugin.
		$I->setupConvertKitPlugin($I);

		// Go to the Plugin's Settings Screen.
		$I->amOnAdminPage('options-general.php?page=convertkit-mm');

		// Assign custom fields.
		$I->selectOption('convertkit-mm-options[custom_field_last_name]', 'Last Name');

		// Click save settings.
		$I->click('Save Settings');

		// Check that no PHP warnings or notices were output.
		$I->checkNoWarningsAndNoticesOnScreen($I);

		// Confirm settings saved.
		$I->see('Settings saved.');
		$I->seeOptionIsSelected('convertkit-mm-options[custom_field_last_name]', 'Last Name');

		// Change tag back to 'None'.
		$I->selectOption('convertkit-mm-options[custom_field_last_name]', '(None)');

		// Click save settings.
		$I->click('Save Settings');

		// Check that no PHP warnings or notices were output.
		$I->checkNoWarningsAndNoticesOnScreen($I);

		// Confirm settings saved.
		$I->see('Settings saved.');
		$I->seeOptionIsSelected('convertkit-mm-options[custom_field_last_name]', '(None)');
	}

	/**
	 * Test that level to tag mapping changes on the settings screen
	 * works with no errors.
	 *
	 * @since   1.2.0
	 *
	 * @param   EndToEndTester $I  Tester.
	 */
	public function testSaveLevelTagAssignment(EndToEndTester $I)
	{
		// Setup Plugin.
		$I->setupConvertKitPlugin($I);

		// Go to the Plugin's Settings Screen.
		$I->amOnAdminPage('options-general.php?page=convertkit-mm');

		// Assign tags.
		$I->selectOption('convertkit-mm-options[convertkit-mapping-1]', $_ENV['CONVERTKIT_API_TAG_NAME']);
		$I->selectOption('convertkit-mm-options[convertkit-mapping-1-cancel]', $_ENV['CONVERTKIT_API_TAG_CANCEL_NAME']);

		// Click save settings.
		$I->click('Save Settings');

		// Check that no PHP warnings or notices were output.
		$I->checkNoWarningsAndNoticesOnScreen($I);

		// Confirm settings saved.
		$I->see('Settings saved.');
		$I->seeOptionIsSelected('convertkit-mm-options[convertkit-mapping-1]', $_ENV['CONVERTKIT_API_TAG_NAME']);
		$I->seeOptionIsSelected('convertkit-mm-options[convertkit-mapping-1-cancel]', $_ENV['CONVERTKIT_API_TAG_CANCEL_NAME']);

		// Change tag back to 'None'.
		$I->selectOption('convertkit-mm-options[convertkit-mapping-1]', '(None)');
		$I->selectOption('convertkit-mm-options[convertkit-mapping-1-cancel]', '(None)');

		// Click save settings.
		$I->click('Save Settings');

		// Check that no PHP warnings or notices were output.
		$I->checkNoWarningsAndNoticesOnScreen($I);

		// Confirm settings saved.
		$I->see('Settings saved.');
		$I->seeOptionIsSelected('convertkit-mm-options[convertkit-mapping-1]', '(None)');
		$I->seeOptionIsSelected('convertkit-mm-options[convertkit-mapping-1-cancel]', '(None)');
	}

	/**
	 * Test that product to tag mapping changes on the settings screen
	 * works with no errors.
	 *
	 * @since   1.2.0
	 *
	 * @param   EndToEndTester $I  Tester.
	 */
	public function testSaveProductTagAssignment(EndToEndTester $I)
	{
		// Create a product.
		$productID = $I->memberMouseCreateProduct(
			$I,
			name: 'Product',
			key: $_ENV['MEMBERMOUSE_PRODUCT_REFERENCE_KEY']
		);

		// Setup Plugin.
		$I->setupConvertKitPlugin($I);

		// Go to the Plugin's Settings Screen.
		$I->amOnAdminPage('options-general.php?page=convertkit-mm');

		// Assign tags.
		$I->selectOption('convertkit-mm-options[convertkit-mapping-product-' . $productID . ']', $_ENV['CONVERTKIT_API_TAG_NAME']);

		// Click save settings.
		$I->click('Save Settings');

		// Check that no PHP warnings or notices were output.
		$I->checkNoWarningsAndNoticesOnScreen($I);

		// Confirm settings saved.
		$I->see('Settings saved.');
		$I->seeOptionIsSelected('convertkit-mm-options[convertkit-mapping-product-' . $productID . ']', $_ENV['CONVERTKIT_API_TAG_NAME']);

		// Change tag back to 'None'.
		$I->selectOption('convertkit-mm-options[convertkit-mapping-product-' . $productID . ']', '(None)');

		// Click save settings.
		$I->click('Save Settings');

		// Check that no PHP warnings or notices were output.
		$I->checkNoWarningsAndNoticesOnScreen($I);

		// Confirm settings saved.
		$I->see('Settings saved.');
		$I->seeOptionIsSelected('convertkit-mm-options[convertkit-mapping-product-' . $productID . ']', '(None)');
	}

	/**
	 * Test that bundle to tag mapping changes on the settings screen
	 * works with no errors.
	 *
	 * @since   1.2.0
	 *
	 * @param   EndToEndTester $I  Tester.
	 */
	public function testSaveBundleTagAssignment(EndToEndTester $I)
	{
		// Create a product.
		$productID = $I->memberMouseCreateProduct(
			$I,
			name: 'Product',
			key: $_ENV['MEMBERMOUSE_PRODUCT_REFERENCE_KEY']
		);

		// Create bundle.
		$bundleID = $I->memberMouseCreateBundle(
			$I,
			name: 'Bundle',
			productIDs: [ $productID ]
		);

		// Setup Plugin.
		$I->setupConvertKitPlugin($I);

		// Go to the Plugin's Settings Screen.
		$I->amOnAdminPage('options-general.php?page=convertkit-mm');

		// Assign tags.
		$I->selectOption('convertkit-mm-options[convertkit-mapping-bundle-' . $bundleID . ']', $_ENV['CONVERTKIT_API_TAG_NAME']);
		$I->selectOption('convertkit-mm-options[convertkit-mapping-bundle-' . $bundleID . '-cancel]', $_ENV['CONVERTKIT_API_TAG_CANCEL_NAME']);

		// Click save settings.
		$I->click('Save Settings');

		// Check that no PHP warnings or notices were output.
		$I->checkNoWarningsAndNoticesOnScreen($I);

		// Confirm settings saved.
		$I->see('Settings saved.');
		$I->seeOptionIsSelected('convertkit-mm-options[convertkit-mapping-bundle-' . $bundleID . ']', $_ENV['CONVERTKIT_API_TAG_NAME']);
		$I->seeOptionIsSelected('convertkit-mm-options[convertkit-mapping-bundle-' . $bundleID . '-cancel]', $_ENV['CONVERTKIT_API_TAG_CANCEL_NAME']);

		// Change tag back to 'None'.
		$I->selectOption('convertkit-mm-options[convertkit-mapping-bundle-' . $bundleID . ']', '(None)');
		$I->selectOption('convertkit-mm-options[convertkit-mapping-bundle-' . $bundleID . '-cancel]', '(None)');

		// Click save settings.
		$I->click('Save Settings');

		// Check that no PHP warnings or notices were output.
		$I->checkNoWarningsAndNoticesOnScreen($I);

		// Confirm settings saved.
		$I->see('Settings saved.');
		$I->seeOptionIsSelected('convertkit-mm-options[convertkit-mapping-bundle-' . $bundleID . ']', '(None)');
		$I->seeOptionIsSelected('convertkit-mm-options[convertkit-mapping-bundle-' . $bundleID . '-cancel]', '(None)');
	}

	/**
	 * Test that an authorization code is not exchanged for an access token when the request
	 * is unauthenticated, as admin-ajax.php runs `init` in the admin context for logged out requests.
	 *
	 * @since   1.4.8
	 *
	 * @param   EndToEndTester $I  Tester.
	 */
	public function testAuthorizationCodeNotExchangedWhenUnauthenticated(EndToEndTester $I)
	{
		// Setup Plugin.
		$I->setupConvertKitPlugin($I);

		// Logout.
		$I->memberMouseLogOut($I);

		// Attempt to exchange an authorization code without being logged in.
		$I->amOnPage('/wp-admin/admin-ajax.php?action=convertkit-mm&page=convertkit-mm&code=fakeAuthorizationCode');
		$I->amOnPage('/wp-admin/admin-ajax.php?action=convertkit-mm&page=convertkit-mm&code=fakeAuthorizationCode&nonce=invalid');

		// Confirm the authorization code was not exchanged.
		$I->apiCheckAuthorizationCodeNotExchanged($I);

		// Confirm the credentials were not changed.
		$settings = $I->grabOptionFromDatabase('convertkit-mm-options');
		$I->assertEquals($_ENV['CONVERTKIT_OAUTH_ACCESS_TOKEN'], $settings['access_token']);
		$I->assertEquals($_ENV['CONVERTKIT_OAUTH_REFRESH_TOKEN'], $settings['refresh_token']);
	}

	/**
	 * Test that an authorization code is not exchanged for an access token when an
	 * Administrator loads the settings screen without a valid nonce, such as from a
	 * malicious link.
	 *
	 * @since   1.4.8
	 *
	 * @param   EndToEndTester $I  Tester.
	 */
	public function testAuthorizationCodeNotExchangedWithoutNonce(EndToEndTester $I)
	{
		// Setup Plugin.
		$I->setupConvertKitPlugin($I);

		// Attempt to exchange an authorization code without a nonce.
		$I->amOnAdminPage('options-general.php?page=convertkit-mm&code=fakeAuthorizationCode');

		// Attempt to exchange an authorization code with an invalid nonce.
		$I->amOnAdminPage('options-general.php?page=convertkit-mm&code=fakeAuthorizationCode&nonce=invalid');

		// Confirm the authorization code was not exchanged.
		$I->apiCheckAuthorizationCodeNotExchanged($I);

		// Confirm the credentials were not changed.
		$settings = $I->grabOptionFromDatabase('convertkit-mm-options');
		$I->assertEquals($_ENV['CONVERTKIT_OAUTH_ACCESS_TOKEN'], $settings['access_token']);
		$I->assertEquals($_ENV['CONVERTKIT_OAUTH_REFRESH_TOKEN'], $settings['refresh_token']);
	}

	/**
	 * Test that no Kit API requests are made when the settings screen is requested by a logged out
	 * user through admin-ajax.php, or by a user who can't manage settings, and that they are made
	 * when an Administrator views the settings screen.
	 *
	 * @since   1.5.1
	 *
	 * @param   EndToEndTester $I  Tester.
	 */
	public function testSettingsScreenAPIRequestsOnlyMadeForAdministrators(EndToEndTester $I)
	{
		// Setup Plugin.
		$I->setupConvertKitPlugin($I);

		// Create a Subscriber.
		$subscriber = 'subscriber-' . date('YmdHis');
		$I->haveUserInDatabase($subscriber, 'subscriber');

		// Logout.
		$I->memberMouseLogOut($I);

		// Request the settings screen through admin-ajax.php when logged out.
		$I->haveOptionInDatabase('kit_api_log', []);
		$I->amOnPage('/wp-admin/admin-ajax.php?page=convertkit-mm');

		// Confirm no Kit API requests were made.
		$I->assertCount(0, $I->grabKitAPIRequests($I));

		// Request the settings screen as a Subscriber.
		$I->loginAs($subscriber, $subscriber);
		$I->haveOptionInDatabase('kit_api_log', []);
		$I->amOnPage('/wp-admin/index.php?page=convertkit-mm');
		$I->amOnPage('/wp-admin/admin-ajax.php?page=convertkit-mm');

		// Confirm no Kit API requests were made.
		$I->assertCount(0, $I->grabKitAPIRequests($I));

		// Logout.
		$I->memberMouseLogOut($I);

		// Load the settings screen as an Administrator.
		$I->loginAsAdmin();
		$I->haveOptionInDatabase('kit_api_log', []);
		$I->amOnAdminPage('options-general.php?page=convertkit-mm');

		// Confirm Kit API requests were made to fetch the account, tags and custom fields.
		$I->assertNotEmpty($I->grabKitAPIRequests($I, 'GET', 'account'));
		$I->assertNotEmpty($I->grabKitAPIRequests($I, 'GET', 'tags'));
		$I->assertNotEmpty($I->grabKitAPIRequests($I, 'GET', 'custom_fields'));
	}

	/**
	 * Deactivate and reset Plugin(s) after each test, if the test passes.
	 * We don't use _after, as this would provide a screenshot of the Plugin
	 * deactivation and not the true test error.
	 *
	 * @since   1.2.0
	 *
	 * @param   EndToEndTester $I  Tester.
	 */
	public function _passed(EndToEndTester $I)
	{
		$I->deactivateThirdPartyPlugin($I, 'membermouse-platform');
		$I->deactivateConvertKitPlugin($I);
		$I->resetConvertKitPlugin($I);
	}
}
