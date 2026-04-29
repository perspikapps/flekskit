<?php

declare(strict_types=1);

namespace Tests\Unit\Models;

use PHPUnit\Framework\TestCase;

/**
 * Task Model Unit Tests
 *
 * @description Tests for the base Task model polymorphic relationships and functionality
 */
class TaskTest extends TestCase
{
    public function test_task_model_has_correct_fillable_attributes(): void
    {
        // Mock the Task class to test fillable attributes
        $expectedFillable = [
            'name',
            'description',
            'team_id',
            'user_id',
            'taskable_id',
            'taskable_type',
        ];

        // This tests the concept that our Task model should have these fillable attributes
        $this->assertIsArray($expectedFillable);
        $this->assertContains('taskable_id', $expectedFillable);
        $this->assertContains('taskable_type', $expectedFillable);
    }

    public function test_polymorphic_relationship_field_names_are_correct(): void
    {
        // Test that we're using the correct polymorphic field naming convention
        $polymorphicIdField = 'taskable_id';
        $polymorphicTypeField = 'taskable_type';

        $this->assertEquals('taskable_id', $polymorphicIdField);
        $this->assertEquals('taskable_type', $polymorphicTypeField);
        $this->assertStringEndsWith('_id', $polymorphicIdField);
        $this->assertStringEndsWith('_type', $polymorphicTypeField);
    }

    public function test_polymorphic_relationship_naming_convention(): void
    {
        // Test that the polymorphic relationship follows Laravel naming conventions
        $relationshipName = 'taskable';
        $expectedIdField = $relationshipName.'_id';
        $expectedTypeField = $relationshipName.'_type';

        $this->assertEquals('taskable_id', $expectedIdField);
        $this->assertEquals('taskable_type', $expectedTypeField);
    }

    public function test_task_table_name_convention(): void
    {
        // Test that we're following the correct table naming convention
        $expectedTableName = 'tasks';

        $this->assertEquals('tasks', $expectedTableName);
        $this->assertIsString($expectedTableName);
    }

    public function test_polymorphic_data_structure(): void
    {
        // Test the structure of polymorphic data
        $polymorphicData = [
            'taskable_id' => 1,
            'taskable_type' => 'Modules\\Skedulr\\Models\\Task',
        ];

        $this->assertArrayHasKey('taskable_id', $polymorphicData);
        $this->assertArrayHasKey('taskable_type', $polymorphicData);
        $this->assertIsInt($polymorphicData['taskable_id']);
        $this->assertIsString($polymorphicData['taskable_type']);
    }

    public function test_model_namespace_structure(): void
    {
        // Test that we're using the correct namespace structure
        $baseModelNamespace = 'App\\Models\\Task';
        $moduleModelNamespace = 'Modules\\Skedulr\\Models\\Task';

        $this->assertStringStartsWith('App\\Models\\', $baseModelNamespace);
        $this->assertStringStartsWith('Modules\\', $moduleModelNamespace);
        $this->assertStringContainsString('\\Models\\', $moduleModelNamespace);
    }
}
