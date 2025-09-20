<?php

namespace Tests\Feature\Modules\SynoPkgHub\Models;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\SynoPkgHub\Models\User;
use Tests\TestCase;

/**
 * SynoPkgHubUser Model Tests
 *
 * Tests for the SynoPkgHubUser model including polymorphic relationships,
 * factory creation, and module-specific functionality.
 *
 * @description Tests for SynoPkgHubUser model polymorphic relationships and functionality
 */
class UserTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    /**
     * Test SynoPkgHubUser can be created using factory.
     */
    public function test_synopkg_user_can_be_created_using_factory(): void
    {
        $synoPkgUser = User::factory()->create();

        $this->assertInstanceOf(User::class, $synoPkgUser);
        $this->assertDatabaseHas('synopkg_users', [
            'id' => $synoPkgUser->id,
            'name' => $synoPkgUser->name,
            'email' => $synoPkgUser->email,
        ]);
    }

    /**
     * Test SynoPkgHubUser has correct table name.
     */
    public function test_synopkg_user_has_correct_table_name(): void
    {
        $synoPkgUser = new User;
        $this->assertEquals('synopkg_users', $synoPkgUser->getTable());
    }

    /**
     * Test SynoPkgHubUser has fillable attributes.
     */
    public function test_synopkg_user_has_correct_fillable_attributes(): void
    {
        $synoPkgUser = new User;
        $expectedFillable = [
            'name',
            'email',
            // Add other SynoPkg-specific fields as needed
        ];

        $this->assertEquals($expectedFillable, $synoPkgUser->getFillable());
    }

    /**
     * Test SynoPkgHubUser has polymorphic relationship to base user.
     */
    public function test_synopkg_user_has_base_user_relationship(): void
    {
        $synoPkgUser = User::factory()->create();

        $this->assertTrue(method_exists($synoPkgUser, 'baseUser'));

        // Initially no relationship
        $this->assertNull($synoPkgUser->baseUser);
    }

    /**
     * Test SynoPkgHubUser can be linked to base user.
     */
    public function test_synopkg_user_can_be_linked_to_base_user(): void
    {
        $synoPkgUser = User::factory()->create();

        // Create base user with polymorphic relationship
        $baseUser = User::factory()->create([
            'name' => $synoPkgUser->name,
            'email' => $synoPkgUser->email,
            'userable_id' => $synoPkgUser->id,
            'userable_type' => User::class,
        ]);

        // Refresh the relationship
        $synoPkgUser->refresh();

        $this->assertInstanceOf(User::class, $synoPkgUser->baseUser);
        $this->assertEquals($baseUser->id, $synoPkgUser->baseUser->id);
        $this->assertEquals($synoPkgUser->id, $baseUser->userable_id);
        $this->assertEquals(User::class, $baseUser->userable_type);
    }

    /**
     * Test SynoPkgHubUser email is unique within the module table.
     */
    public function test_synopkg_user_email_is_unique(): void
    {
        $email = 'test@synopkg.com';
        User::factory()->create(['email' => $email]);

        $this->expectException(\Illuminate\Database\QueryException::class);
        User::factory()->create(['email' => $email]);
    }

    /**
     * Test SynoPkgHubUser factory states work correctly.
     */
    public function test_synopkg_user_factory_states(): void
    {
        $developer = User::factory()->developer()->create();
        $this->assertStringContainsString('Developer', $developer->name);

        $maintainer = User::factory()->maintainer()->create();
        $this->assertStringContainsString('Maintainer', $maintainer->name);
    }

    /**
     * Test SynoPkgHubUser has GitHub installs method.
     */
    public function test_synopkg_user_has_github_installs_method(): void
    {
        $synoPkgUser = User::factory()->create();

        $this->assertTrue(method_exists($synoPkgUser, 'getGithubInstalls'));

        // Method should return a collection (even if empty)
        $installs = $synoPkgUser->getGithubInstalls();
        $this->assertInstanceOf(\Illuminate\Support\Collection::class, $installs);
    }

    /**
     * Test SynoPkgHubUser can be updated.
     */
    public function test_synopkg_user_can_be_updated(): void
    {
        $synoPkgUser = User::factory()->create(['name' => 'Original Name']);

        $synoPkgUser->update(['name' => 'Updated Name']);

        $this->assertEquals('Updated Name', $synoPkgUser->fresh()->name);
        $this->assertDatabaseHas('synopkg_users', [
            'id' => $synoPkgUser->id,
            'name' => 'Updated Name',
        ]);
    }

    /**
     * Test SynoPkgHubUser can be deleted.
     */
    public function test_synopkg_user_can_be_deleted(): void
    {
        $synoPkgUser = User::factory()->create();
        $userId = $synoPkgUser->id;

        $synoPkgUser->delete();

        $this->assertDatabaseMissing('synopkg_users', ['id' => $userId]);
    }

    /**
     * Test creating multiple SynoPkgHubUsers with different attributes.
     */
    public function test_multiple_synopkg_users_can_be_created(): void
    {
        $users = User::factory()->count(3)->create();

        $this->assertCount(3, $users);

        foreach ($users as $user) {
            $this->assertInstanceOf(User::class, $user);
            $this->assertDatabaseHas('synopkg_users', [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
            ]);
        }
    }

    /**
     * Test SynoPkgHubUser relationship integrity with base user.
     */
    public function test_synopkg_user_relationship_integrity_with_base_user(): void
    {
        // Create SynoPkgHub user first
        $synoPkgUser = User::factory()->create([
            'name' => 'John Doe',
            'email' => 'john@synopkg.com',
        ]);

        // Create corresponding base user
        $baseUser = User::factory()->create([
            'name' => $synoPkgUser->name,
            'email' => $synoPkgUser->email,
            'userable_id' => $synoPkgUser->id,
            'userable_type' => User::class,
        ]);

        // Test bidirectional relationship
        $this->assertEquals($baseUser->id, $synoPkgUser->baseUser->id);
        $this->assertEquals($synoPkgUser->id, $baseUser->userable->id);

        // Test that the relationships are consistent
        $this->assertEquals($synoPkgUser->name, $baseUser->userable->name);
        $this->assertEquals($synoPkgUser->email, $baseUser->userable->email);
    }
}
