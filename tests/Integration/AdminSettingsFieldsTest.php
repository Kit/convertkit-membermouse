<?php

namespace Tests;

use lucatume\WPBrowser\TestCase\WPTestCase;

/**
 * Tests that settings fields escape Kit resource data, such as tag and custom field names.
 *
 * @since   1.5.1
 */
class AdminSettingsFieldsTest extends WPTestCase
{
	/**
	 * The testing implementation.
	 *
	 * @var \WpunitTester.
	 */
	protected $tester;

	/**
	 * Holds the Admin class.
	 *
	 * @since   1.5.1
	 *
	 * @var     \ConvertKit_MM_Admin
	 */
	private $admin;

	/**
	 * Holds a value containing HTML, as a Kit tag or custom field name might.
	 *
	 * @since   1.5.1
	 *
	 * @var     string
	 */
	private $xss = '<script>window.ckxss=1</script>';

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

		// Initialize the class we want to test.
		$this->admin = new \ConvertKit_MM_Admin();
	}

	/**
	 * Performs actions after each test.
	 *
	 * @since   1.5.1
	 */
	public function tearDown(): void
	{
		unset($this->admin);

		parent::tearDown();
	}

	/**
	 * Test that tag IDs and names are escaped in the tag mapping fields, including
	 * the remove tag options.
	 *
	 * @since   1.5.1
	 */
	public function testMappingFieldsEscapeTags()
	{
		ob_start();
		$this->admin->mapping_fields_callback(
			[
				'name'         => 'convertkit-mapping-1',
				'value'        => '',
				'name_cancel'  => 'convertkit-mapping-1-cancel',
				'value_cancel' => '',
				'options'      => [
					[
						'id'   => '"><script>window.ckxss=1</script>',
						'name' => $this->xss,
					],
				],
			]
		);
		$html = ob_get_clean();

		$this->assertStringNotContainsString('<script>window.ckxss', $html);
		$this->assertStringContainsString(esc_html($this->xss), $html);
	}

	/**
	 * Test that custom field keys and labels are escaped in the custom field setting.
	 *
	 * @since   1.5.1
	 */
	public function testCustomFieldEscapesCustomFields()
	{
		ob_start();
		$this->admin->custom_field_callback(
			[
				'name'    => 'custom_field_last_name',
				'value'   => '',
				'options' => [
					123 => [
						'key'   => '"><script>window.ckxss=1</script>',
						'label' => $this->xss,
					],
				],
			]
		);
		$html = ob_get_clean();

		$this->assertStringNotContainsString('<script>window.ckxss', $html);
		$this->assertStringContainsString(esc_html($this->xss), $html);
	}

	/**
	 * Test that the checkbox field escapes its label.
	 *
	 * @since   1.5.1
	 */
	public function testCheckboxFieldEscapesLabel()
	{
		ob_start();
		$this->admin->checkbox_field_callback(
			[
				'name'        => 'debug',
				'value'       => '1',
				'checked'     => false,
				'label'       => $this->xss,
				'description' => '',
			]
		);
		$html = ob_get_clean();

		$this->assertStringNotContainsString('<script>window.ckxss', $html);
		$this->assertStringContainsString(esc_html($this->xss), $html);
	}
}
