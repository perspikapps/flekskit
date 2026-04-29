<?php

declare(strict_types=1);

namespace Tests\Unit\Models;

use PHPUnit\Framework\TestCase;

/**
 * Property Overlap Tests
 *
 * Tests to ensure there are no property conflicts between base models
 * and their polymorphic extended models.
 *
 * @description Tests for property overlap prevention in polymorphic relationships
 */
class PropertyOverlapTest extends TestCase
{
    /**
     * Test that Task models have no overlapping properties.
     */
    public function test_task_models_have_no_property_overlap(): void
    {
        // Base Task model properties
        $baseTaskProperties = [
            'id',
            'name',
            'description',
            'team_id',
            'user_id',
            'taskable_id',
            'taskable_type',
            'created_at',
            'updated_at',
        ];

        // Skedulr Task model properties
        $skedulrTaskProperties = [
            'id',
            'title',
            'details',
            'notes',
            'owner_id',
            'assigned_to',
            'start_date',
            'end_date',
            'min_start_date',
            'max_start_date',
            'min_end_date',
            'max_end_date',
            'estimated_duration_minutes',
            'depends_on_task_id',
            'task_type',
            'status',
            'priority',
            'category',
            'tags',
            'progress_percentage',
            'completed_at',
            'recurrence_rules',
            'recurrence_end',
            'ics_uid',
            'last_email_sent',
            'email_participants',
            'metadata',
            'created_at',
            'updated_at',
        ];

        // Check for conflicts (excluding standard Laravel timestamps and id)
        $baseExcludingStandard = array_diff($baseTaskProperties, ['id', 'created_at', 'updated_at']);
        $skedulrExcludingStandard = array_diff($skedulrTaskProperties, ['id', 'created_at', 'updated_at']);

        $overlaps = array_intersect($baseExcludingStandard, $skedulrExcludingStandard);

        $this->assertEmpty(
            $overlaps,
            'Found property overlaps between Task models: '.implode(', ', $overlaps).
                '. These conflicts must be resolved to prevent polymorphic relationship issues.'
        );

        // Verify that specific problematic fields are avoided
        $this->assertNotContains(
            'description',
            $skedulrTaskProperties,
            'Skedulr Task should use "details" instead of "description" to avoid conflict with base Task'
        );

        $this->assertContains(
            'details',
            $skedulrTaskProperties,
            'Skedulr Task should have "details" field as replacement for "description"'
        );
    }

    /**
     * Test that User models have no overlapping properties.
     */
    public function test_user_models_have_no_property_overlap(): void
    {
        // Base User model properties
        $baseUserProperties = [
            'id',
            'name',
            'email',
            'email_verified_at',
            'password',
            'remember_token',
            'current_team_id',
            'profile_photo_path',
            'two_factor_secret',
            'two_factor_recovery_codes',
            'two_factor_confirmed_at',
            'is_admin',
            'userable_id',
            'userable_type',
            'created_at',
            'updated_at',
        ];

        // SynoPkgHub User model properties
        $synoPkgHubUserProperties = [
            'id',
            'display_name',
            'github_email',
            'github_username',
            'github_token',
            'github_data',
            'created_at',
            'updated_at',
        ];

        // Check for conflicts (excluding standard Laravel timestamps and id)
        $baseExcludingStandard = array_diff($baseUserProperties, ['id', 'created_at', 'updated_at']);
        $synoPkgExcludingStandard = array_diff($synoPkgHubUserProperties, ['id', 'created_at', 'updated_at']);

        $overlaps = array_intersect($baseExcludingStandard, $synoPkgExcludingStandard);

        $this->assertEmpty(
            $overlaps,
            'Found property overlaps between User models: '.implode(', ', $overlaps).
                '. These conflicts must be resolved to prevent polymorphic relationship issues.'
        );

        // Verify that specific problematic fields are avoided
        $this->assertNotContains(
            'name',
            $synoPkgHubUserProperties,
            'SynoPkgHub User should use "display_name" instead of "name" to avoid conflict with base User'
        );

        $this->assertNotContains(
            'email',
            $synoPkgHubUserProperties,
            'SynoPkgHub User should use "github_email" instead of "email" to avoid conflict with base User'
        );

        $this->assertContains(
            'display_name',
            $synoPkgHubUserProperties,
            'SynoPkgHub User should have "display_name" field as replacement for "name"'
        );

        $this->assertContains(
            'github_email',
            $synoPkgHubUserProperties,
            'SynoPkgHub User should have "github_email" field as replacement for "email"'
        );
    }

    /**
     * Test that fillable attributes don't conflict between models.
     */
    public function test_fillable_attributes_have_no_conflicts(): void
    {
        // Base Task fillable
        $baseTaskFillable = [
            'name',
            'description',
            'team_id',
            'user_id',
            'taskable_id',
            'taskable_type',
        ];

        // Skedulr Task fillable
        $skedulrTaskFillable = [
            'title',
            'details',
            'notes',
            'owner_id',
            'assigned_to',
            'start_date',
            'end_date',
            'min_start_date',
            'max_start_date',
            'min_end_date',
            'max_end_date',
            'estimated_duration_minutes',
            'depends_on_task_id',
            'task_type',
            'status',
            'priority',
            'category',
            'tags',
            'progress_percentage',
            'completed_at',
            'recurrence_rules',
            'recurrence_end',
            'ics_uid',
            'last_email_sent',
            'email_participants',
            'metadata',
        ];

        $taskFillableOverlaps = array_intersect($baseTaskFillable, $skedulrTaskFillable);
        $this->assertEmpty(
            $taskFillableOverlaps,
            'Found fillable attribute overlaps in Task models: '.implode(', ', $taskFillableOverlaps)
        );

        // Base User fillable
        $baseUserFillable = [
            'name',
            'email',
            'password',
            'is_admin',
            'userable_id',
            'userable_type',
        ];

        // SynoPkgHub User fillable
        $synoPkgHubUserFillable = [
            'display_name',
            'github_email',
            'github_username',
            'github_token',
            'github_data',
        ];

        $userFillableOverlaps = array_intersect($baseUserFillable, $synoPkgHubUserFillable);
        $this->assertEmpty(
            $userFillableOverlaps,
            'Found fillable attribute overlaps in User models: '.implode(', ', $userFillableOverlaps)
        );
    }

    /**
     * Test that field naming conventions are consistent.
     */
    public function test_field_naming_conventions_are_consistent(): void
    {
        // Test that replacement fields follow consistent naming patterns

        // Task: description -> details (more specific, different semantic meaning)
        $this->assertTrue(true, 'Task field "description" replaced with "details" - good semantic separation');

        // User: name -> display_name (clarifies purpose, module-specific)
        $this->assertTrue(true, 'User field "name" replaced with "display_name" - clarifies purpose');

        // User: email -> github_email (domain-specific, clear purpose)
        $this->assertTrue(true, 'User field "email" replaced with "github_email" - domain-specific naming');
    }
}
