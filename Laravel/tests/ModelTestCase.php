<?php

namespace Tests;

use Illuminate\Database\Eloquent\Model;

/**
 * Base test case for model tests
 * Provides common functionality for testing Eloquent models
 */
abstract class ModelTestCase extends UnitTestCase
{
    /**
     * The model class being tested
     */
    protected string $modelClass;

    /**
     * Set up the test environment
     */
    protected function setUp(): void
    {
        parent::setUp();

        $this->assertModelClassExists();
    }

    /**
     * Assert that the model class exists
     */
    protected function assertModelClassExists(): void
    {
        $this->assertTrue(
            class_exists($this->modelClass),
            "Model class '{$this->modelClass}' does not exist"
        );
    }

    /**
     * Assert that the model has a specific fillable attribute
     */
    protected function assertHasFillable(string $attribute): void
    {
        $model = new $this->modelClass;
        $this->assertContains(
            $attribute,
            $model->getFillable(),
            "Attribute '{$attribute}' is not fillable on model '{$this->modelClass}'"
        );
    }

    /**
     * Assert that the model has a specific cast
     */
    protected function assertHasCast(string $attribute, string $type): void
    {
        $model = new $this->modelClass;
        $casts = $model->getCasts();

        $this->assertArrayHasKey(
            $attribute,
            $casts,
            "Attribute '{$attribute}' does not have a cast on model '{$this->modelClass}'"
        );

        $this->assertEquals(
            $type,
            $casts[$attribute],
            "Attribute '{$attribute}' does not have the expected cast type '{$type}'"
        );
    }

    /**
     * Assert that the model uses a specific trait
     */
    protected function assertUsesTrait(string $trait): void
    {
        $model = new $this->modelClass;
        $this->assertContains(
            $trait,
            class_uses_recursive($model),
            "Model '{$this->modelClass}' does not use trait '{$trait}'"
        );
    }

    /**
     * Create a model instance with given attributes
     */
    protected function createModel(array $attributes = []): Model
    {
        return $this->modelClass::factory()->create($attributes);
    }

    /**
     * Make a model instance with given attributes (not saved to database)
     */
    protected function makeModel(array $attributes = []): Model
    {
        return $this->modelClass::factory()->make($attributes);
    }
}
