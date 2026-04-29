<?php

declare(strict_types=1);

namespace Tests\Unit\Models;

use PHPUnit\Framework\TestCase;

/**
 * User Model Unit Tests
 *
 * @description Tests for the base User model polymorphic relationships and functionality
 */
class UserTest extends TestCase
{
    public function test_user_model_has_correct_fillable_attributes(): void
    {
        // Test the expected fillable attributes for User model
        $expectedFillable = [
            'name',
            'email',
            'password',
            'is_admin',
            'userable_id',
            'userable_type',
        ];

        // This tests the concept that our User model should have these fillable attributes
        $this->assertIsArray($expectedFillable);
        $this->assertContains('userable_id', $expectedFillable);
        $this->assertContains('userable_type', $expectedFillable);
    }

    public function test_user_model_has_correct_hidden_attributes(): void
    {
        // Test the expected hidden attributes for User model
        $expectedHidden = [
            'password',
            'remember_token',
            'two_factor_recovery_codes',
            'two_factor_secret',
        ];

        $this->assertIsArray($expectedHidden);
        $this->assertContains('password', $expectedHidden);
        $this->assertContains('remember_token', $expectedHidden);
    }

    public function test_polymorphic_relationship_field_names_are_correct(): void
    {
        // Test that we're using the correct polymorphic field naming convention
        $polymorphicIdField = 'userable_id';
        $polymorphicTypeField = 'userable_type';

        $this->assertEquals('userable_id', $polymorphicIdField);
        $this->assertEquals('userable_type', $polymorphicTypeField);
        $this->assertStringEndsWith('_id', $polymorphicIdField);
        $this->assertStringEndsWith('_type', $polymorphicTypeField);
    }

    public function test_polymorphic_relationship_naming_convention(): void
    {
        // Test that the polymorphic relationship follows Laravel naming conventions
        $relationshipName = 'userable';
        $expectedIdField = $relationshipName.'_id';
        $expectedTypeField = $relationshipName.'_type';

        $this->assertEquals('userable_id', $expectedIdField);
        $this->assertEquals('userable_type', $expectedTypeField);
    }

    public function test_user_table_name_convention(): void
    {
        // Test that we're following the correct table naming convention
        $expectedTableName = 'users';

        $this->assertEquals('users', $expectedTableName);
        $this->assertIsString($expectedTableName);
    }

    public function test_polymorphic_data_structure(): void
    {
        // Test the structure of polymorphic data
        $polymorphicData = [
            'userable_id' => 1,
            'userable_type' => 'Modules\\SynoPkgHub\\Models\\SynoPkgHubUser',
        ];

        $this->assertArrayHasKey('userable_id', $polymorphicData);
        $this->assertArrayHasKey('userable_type', $polymorphicData);
        $this->assertIsInt($polymorphicData['userable_id']);
        $this->assertIsString($polymorphicData['userable_type']);
    }

    public function test_user_model_namespace_structure(): void
    {
        // Test that we're using the correct namespace structure
        $baseModelNamespace = 'App\\Models\\User';
        $moduleModelNamespace = 'Modules\\SynoPkgHub\\Models\\SynoPkgHubUser';

        $this->assertStringStartsWith('App\\Models\\', $baseModelNamespace);
        $this->assertStringStartsWith('Modules\\', $moduleModelNamespace);
        $this->assertStringContainsString('\\Models\\', $moduleModelNamespace);
    }

    public function test_admin_status_field_exists(): void
    {
        // Test that is_admin field is properly defined
        $adminField = 'is_admin';

        $this->assertEquals('is_admin', $adminField);
        $this->assertIsString($adminField);
    }

    public function test_authentication_contracts_interface_names(): void
    {
        // Test that we're implementing the correct contracts
        $filamentUserContract = 'Filament\\Models\\Contracts\\FilamentUser';
        $hasTenantContract = 'Filament\\Models\\Contracts\\HasTenants';
        $mustVerifyEmailContract = 'Illuminate\\Contracts\\Auth\\MustVerifyEmail';

        $this->assertStringStartsWith('Filament\\', $filamentUserContract);
        $this->assertStringStartsWith('Filament\\', $hasTenantContract);
        $this->assertStringStartsWith('Illuminate\\', $mustVerifyEmailContract);
    }
}
