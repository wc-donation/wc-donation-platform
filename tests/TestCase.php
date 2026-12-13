<?php
/**
 * Base test case that isolates every test from global stub state.
 *
 * @package WC_Donation_Platform\Tests
 */

abstract class WCDP_TestCase extends \PHPUnit\Framework\TestCase
{
	protected function setUp(): void
	{
		parent::setUp();
		wcdp_test_reset();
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
