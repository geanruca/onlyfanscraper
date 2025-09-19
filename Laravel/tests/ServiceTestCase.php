<?php

namespace Tests;

/**
 * Base test case for service tests
 * Provides common functionality for testing service classes
 */
abstract class ServiceTestCase extends UnitTestCase
{
    /**
     * The service class being tested
     */
    protected string $serviceClass;

    /**
     * Instance of the service being tested
     */
    protected object $service;

    /**
     * Set up the test environment
     */
    protected function setUp(): void
    {
        parent::setUp();

        $this->assertServiceClassExists();
        $this->service = $this->createServiceInstance();
    }

    /**
     * Assert that the service class exists
     */
    protected function assertServiceClassExists(): void
    {
        $this->assertTrue(
            class_exists($this->serviceClass),
            "Service class '{$this->serviceClass}' does not exist"
        );
    }

    /**
     * Create an instance of the service
     * Override this method if your service requires dependencies
     */
    protected function createServiceInstance(): object
    {
        return new $this->serviceClass;
    }

    /**
     * Assert that the service has a specific method
     */
    protected function assertServiceHasMethod(string $method): void
    {
        $this->assertHasMethod($this->service, $method);
    }

    /**
     * Assert that the service implements Single Responsibility Principle
     * by checking if it has too many public methods
     */
    protected function assertFollowsSingleResponsibility(int $maxMethods = 10): void
    {
        $reflection = new \ReflectionClass($this->service);
        $publicMethods = $reflection->getMethods(\ReflectionMethod::IS_PUBLIC);

        // Filter out magic methods and inherited methods
        $serviceMethods = array_filter($publicMethods, function ($method) {
            return !$method->isStatic()
                && !str_starts_with($method->getName(), '__')
                && $method->getDeclaringClass()->getName() === $this->serviceClass;
        });

        $this->assertLessThanOrEqual(
            $maxMethods,
            count($serviceMethods),
            "Service '{$this->serviceClass}' has too many public methods (" . count($serviceMethods) . "). Consider splitting into multiple services."
        );
    }
}
