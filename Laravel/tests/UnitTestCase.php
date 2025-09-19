<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

/**
 * Base test case for unit tests
 * Provides common functionality for unit testing following SOLID principles
 */
abstract class UnitTestCase extends BaseTestCase
{
    use CreatesApplication;

    /**
     * Set up the test environment
     */
    protected function setUp(): void
    {
        parent::setUp();

        // Ensure we're using in-memory database for unit tests
        config(['database.default' => 'sqlite']);
        config(['database.connections.sqlite.database' => ':memory:']);

        $this->artisan('migrate');
    }

    /**
     * Clean up after each test
     */
    protected function tearDown(): void
    {
        // Clean up any test data
        parent::tearDown();
    }

    /**
     * Assert that an object has a specific method
     *
     * @param object $object
     * @param string $method
     * @return void
     */
    protected function assertHasMethod($object, string $method): void
    {
        $this->assertTrue(
            method_exists($object, $method),
            "Method '{$method}' does not exist on " . get_class($object)
        );
    }

    /**
     * Assert that a class implements an interface
     *
     * @param string $class
     * @param string $interface
     * @return void
     */
    protected function assertImplementsInterface(string $class, string $interface): void
    {
        $this->assertTrue(
            in_array($interface, class_implements($class)),
            "Class '{$class}' does not implement interface '{$interface}'"
        );
    }

    /**
     * Assert that a class extends another class
     *
     * @param string $class
     * @param string $parentClass
     * @return void
     */
    protected function assertExtendsClass(string $class, string $parentClass): void
    {
        $this->assertTrue(
            is_subclass_of($class, $parentClass),
            "Class '{$class}' does not extend '{$parentClass}'"
        );
    }
}
