<?php
namespace Tests\Support\Helper;

/**
 * Helper methods and actions related to third party Plugins,
 * which are then available using $I->{yourFunctionName}.
 *
 * @since   1.2.0
 */
class ThirdPartyPlugin extends \Codeception\Module
{
	/**
	 * Helper method to activate a third party Plugin, checking
	 * it activated and no errors were output.
	 *
	 * @since   1.2.0
	 *
	 * @param   EndToEndTester $I             Tester.
	 * @param   string         $name  Plugin Slug.
	 */
	public function activateThirdPartyPlugin($I, $name)
	{
		// Login as the Administrator, if we're not already logged in.
		if ( ! $this->amLoggedInAsAdmin($I) ) {
			$this->doLoginAsAdmin($I);
		}

		// Go to the Plugins screen in the WordPress Administration interface.
		$I->amOnPluginsPage();

		// Wait for the Plugins page to load.
		$I->waitForElementVisible('body.plugins-php');

		// Activate the Plugin.
		$I->activatePlugin($name);

		// Wait for the Plugins page to load with the Plugin activated, to confirm it activated.
		$I->waitForElementVisible('table.plugins tr[data-slug=' . $name . '].active');

		// Check that no PHP warnings or notices were output.
		$I->checkNoWarningsAndNoticesOnScreen($I);
	}

	/**
	 * Helper method to activate a third party Plugin, checking
	 * it activated and no errors were output.
	 *
	 * @since   1.2.0
	 *
	 * @param   EndToEndTester $I             Tester.
	 * @param   string         $name   Plugin Slug.
	 */
	public function deactivateThirdPartyPlugin($I, $name)
	{
		// Login as the Administrator, if we're not already logged in.
		if ( ! $this->amLoggedInAsAdmin($I) ) {
			$this->doLoginAsAdmin($I);
		}

		// Go to the Plugins screen in the WordPress Administration interface.
		$I->amOnPluginsPage();

		// Wait for the Plugins page to load.
		$I->waitForElementVisible('body.plugins-php');

		// Deactivate the Plugin.
		$I->deactivatePlugin($name);
	}

	/**
	 * Helper method to delete a third party Plugin, checking
	 * it deleted and no errors were output.
	 *
	 * @since   1.4.1
	 *
	 * @param   EndToEndTester $I      EndToEnd Tester.
	 * @param   string         $name   Plugin Slug.
	 */
	public function deleteThirdPartyPlugin($I, $name)
	{
		// Login as the Administrator, if we're not already logged in.
		if ( ! $this->amLoggedInAsAdmin($I) ) {
			$this->doLoginAsAdmin($I);
		}

		// Go to the Plugins screen in the WordPress Administration interface.
		$I->amOnPluginsPage();

		// Wait for the Plugins page to load.
		$I->waitForElementVisible('body.plugins-php');

		// Delete the Plugin.
		$I->waitForElementVisible('a#delete-' . $name);
		$I->click('a#delete-' . $name);

		// Click the confirmation dialog.
		$I->acceptPopup();

		// Wait for the Plugin to be marked as deleted.
		$I->waitForElementNotVisible('table.plugins tr.deleted[data-slug=' . $name . ']');
	}

	/**
	 * Helper method to check if the Administrator is logged in.
	 *
	 * @since   1.3.6
	 *
	 * @param   EndToEndTester $I      EndToEnd Tester.
	 *
	 * @return  bool
	 */
	public function amLoggedInAsAdmin($I)
	{
		$cookies = $I->grabCookiesWithPattern('/^wordpress_logged_in_[a-z0-9]{32}$/');
		return ! is_null( $cookies );
	}

	/**
	 * Helper method to reliably login as the Administrator.
	 *
	 * @since   1.3.6
	 *
	 * @param   EndToEndTester $I      EndToEnd Tester.
	 */
	public function doLoginAsAdmin($I)
	{
		// Add admin_email_lifespan option to prevent Administration email verification screen from
		// displaying on login, which causes tests to fail.
		// This is included in the dump.sql file, but seems to be deleted after a test.
		$I->haveOptionInDatabase('admin_email_lifespan', '1805512805');

		// Load login screen.
		$I->amOnPage('wp-login.php');

		// Wait for the login form to load.
		$I->waitForElementVisible('#user_login');
		$I->waitForElementVisible('#user_pass');
		$I->waitForElementVisible('#wp-submit');

		// WordPress focuses and selects the username field 200ms after the login screen loads.
		// Wait for that, otherwise the password is typed over the selected username.
		$I->wait(1);

		// Fill in the login form, retrying if focus was stolen while typing.
		for ($attempt = 0; $attempt < 3; $attempt++) {
			$I->fillField('#user_login', $_ENV['WORDPRESS_ADMIN_USER']);
			$I->fillField('#user_pass', $_ENV['WORDPRESS_ADMIN_PASSWORD']);

			if ($I->grabValueFrom('#user_login') === $_ENV['WORDPRESS_ADMIN_USER']
				&& $I->grabValueFrom('#user_pass') === $_ENV['WORDPRESS_ADMIN_PASSWORD']) {
				break;
			}
		}

		// Confirm the login form is completed.
		$I->seeInField('#user_login', $_ENV['WORDPRESS_ADMIN_USER']);
		$I->seeInField('#user_pass', $_ENV['WORDPRESS_ADMIN_PASSWORD']);

		// Submit.
		$I->click('#wp-submit');

		// Wait for the Dashboard page to load, to confirm login succeeded.
		$I->waitForElementVisible('body.wp-admin');
	}
}
