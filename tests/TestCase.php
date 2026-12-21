<?php
/**
 * Base test case that isolates every test from global stub state.
 *
 * @package WC_Donation_Platform\Tests
 */

abstract class WCDP_TestCase extends \PHPUnit\Framework\TestCase
{
	/**
	 * PHP raises these levels for bugs the plugin must never trigger. Converting
	 * them to exceptions makes every unit test fail on a PHP warning/notice or
	 * a WordPress deprecation instead of silently ignoring it.
	 */
	private const STRICT_ERROR_LEVELS = E_WARNING | E_NOTICE | E_USER_WARNING | E_USER_NOTICE | E_DEPRECATED | E_USER_DEPRECATED;

	private $previous_error_handler = null;

	protected function setUp(): void
	{
		parent::setUp();
		wcdp_test_reset();

		$this->previous_error_handler = set_error_handler(function ($errno, $errstr, $errfile, $errline) {
			if (!(error_reporting() & $errno)) {
				return false;
			}
			if ($errno & self::STRICT_ERROR_LEVELS) {
				throw new \ErrorException($errstr, 0, $errno, $errfile, $errline);
			}
			return false;
		});
	}

	protected function tearDown(): void
	{
		if (null !== $this->previous_error_handler) {
			restore_error_handler();
			$this->previous_error_handler = null;
		}

		$doing_it_wrong = $GLOBALS['wcdp_test_doing_it_wrong'] ?? array();
		$deprecations   = $GLOBALS['wcdp_test_deprecations'] ?? array();

		parent::tearDown();

		if (!empty($doing_it_wrong)) {
			$this->fail('Plugin triggered _doing_it_wrong(): ' . wp_json_encode($doing_it_wrong));
		}
		if (!empty($deprecations)) {
			$this->fail('Plugin used a deprecated WordPress API: ' . wp_json_encode($deprecations));
		}
	}

	/**
	 * Invoke a private or protected method for testing.
	 *
	 * @param object|string $object_or_class Instance or class name.
	 * @param string        $method         Method name.
	 * @param array         $args           Arguments.
	 * @return mixed
	 */
	protected function invoke($object_or_class, string $method, array $args = array())
	{
		$reflection = new ReflectionMethod($object_or_class, $method);
		$reflection->setAccessible(true);
		return $reflection->invokeArgs(is_object($object_or_class) ? $object_or_class : null, $args);
	}

	/**
	 * Create an instance without running its constructor.
	 *
	 * @param string $class Class name.
	 * @return object
	 */
	protected function instance_without_constructor(string $class)
	{
		$reflection = new ReflectionClass($class);
		return $reflection->newInstanceWithoutConstructor();
	}

	/**
	 * Assign a private/protected property for testing.
	 *
	 * @param object $object   Instance.
	 * @param string $property Property name.
	 * @param mixed  $value    Value.
	 */
	protected function set_property($object, string $property, $value): void
	{
		$reflection = new ReflectionProperty($object, $property);
		$reflection->setAccessible(true);
		$reflection->setValue($object, $value);
	}
}
