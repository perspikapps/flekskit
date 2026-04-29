<?php

declare(strict_types=1);

namespace Tests\Failing\Modules\SynoPkgHub\Models;

use App\Models\User as BaseUser;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Collection;
use Modules\SynoPkgHub\Models\User as SynoPkgHubUser;
use Tests\TestCase;

/**
 * SynoPkgHubUser Model Tests
 *
 * Tests for the SynoPkgHubUser model including polymorphic relationships,
 * factory creation, and module-specific functionality.
 *
 * @description Tests for SynoPkgHubUser model polymorphic relationships and functionality
 *
 * @group failing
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
        $synoPkgUser = SynoPkgHubUser::factory()->create();

        $this->assertInstanceOf(SynoPkgHubUser::class, $synoPkgUser);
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
        $synoPkgUser = new SynoPkgHubUser();
        $this->assertEquals('synopkg_users', $synoPkgUser->getTable());
    }

    /**
     * Test SynoPkgHubUser has fillable attributes.
     */
    public function test_synopkg_user_has_correct_fillable_attributes(): void
    {
        $synoPkgUser = new SynoPkgHubUser();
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
        $synoPkgUser = SynoPkgHubUser::factory()->create();

        $this->assertTrue(method_exists($synoPkgUser, 'baseUser'));

        // Initially no relationship
        $this->assertNull($synoPkgUser->baseUser);
    }

    /**
     * Test SynoPkgHubUser can be linked to base user.
     */
    public function test_synopkg_user_can_be_linked_to_base_user(): void
    {
        $synoPkgUser = SynoPkgHubUser::factory()->create();

        // Create base user with polymorphic relationship
        $baseUser = BaseUser::factory()->create([
            'name' => $synoPkgUser->name,
            'email' => $synoPkgUser->email,
            'userable_id' => $synoPkgUser->id,
            'userable_type' => SynoPkgHubUser::class,
        ]);

        // Refresh the relationship
        $synoPkgUser->refresh();

        $this->assertInstanceOf(BaseUser::class, $synoPkgUser->baseUser);
        $this->assertEquals($baseUser->id, $synoPkgUser->baseUser->id);
        $this->assertEquals($synoPkgUser->id, $baseUser->userable_id);
        $this->assertEquals(SynoPkgHubUser::class, $baseUser->userable_type);
    }

    /**
     * Test SynoPkgHubUser email is unique within the module table.
     */
    public function test_synopkg_user_email_is_unique(): void
    {
        $email = 'test@synopkg.com';
        SynoPkgHubUser::factory()->create(['email' => $email]);

        $this->expectException(QueryException::class);
        SynoPkgHubUser::factory()->create(['email' => $email]);
    }

    /**
     * Test SynoPkgHubUser factory states work correctly.
     */
    public function test_synopkg_user_factory_states(): void
    {
        $developer = SynoPkgHubUser::factory()->developer()->create();
        $this->assertStringContainsString('Developer', $developer->name);

        $maintainer = SynoPkgHubUser::factory()->maintainer()->create();
        $this->assertStringContainsString('Maintainer', $maintainer->name);
    }

    /**
     * Test SynoPkgHubUser has GitHub installs method.
     */
    public function test_synopkg_user_has_github_installs_method(): void
    {
        $synoPkgUser = SynoPkgHubUser::factory()->create();

        $this->assertTrue(method_exists($synoPkgUser, 'getGithubInstalls'));

        // Method should return a collection (even if empty)
        $installs = $synoPkgUser->getGithubInstalls();
        $this->assertInstanceOf(Collection::class, $installs);
    }

    /**
     * Test SynoPkgHubUser can be updated.
     */
    public function test_synopkg_user_can_be_updated(): void
    {
        $synoPkgUser = SynoPkgHubUser::factory()->create(['name' => 'Original Name']);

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
        $synoPkgUser = SynoPkgHubUser::factory()->create();
        $userId = $synoPkgUser->id;

        $synoPkgUser->delete();

        $this->assertDatabaseMissing('synopkg_users', ['id' => $userId]);
    }

    /**
     * Test creating multiple SynoPkgHubUsers with different attributes.
     */
    public function test_multiple_synopkg_users_can_be_created(): void
    {
        $users = SynoPkgHubUser::factory()->count(3)->create();

        $this->assertCount(3, $users);

        foreach ($users as $user) {
            $this->assertInstanceOf(SynoPkgHubUser::class, $user);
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
        $synoPkgUser = SynoPkgHubUser::factory()->create([
            'name' => 'John Doe',
            'email' => 'john@synopkg.com',
        ]);

        // Create corresponding base user
        $baseUser = BaseUser::factory()->create([
            'name' => $synoPkgUser->name,
            'email' => $synoPkgUser->email,
            'userable_id' => $synoPkgUser->id,
            'userable_type' => SynoPkgHubUser::class,
        ]);

        // Test bidirectional relationship
        $this->assertEquals($baseUser->id, $synoPkgUser->baseUser->id);
        $this->assertEquals($synoPkgUser->id, $baseUser->userable->id);

        // Test that the relationships are consistent
        $this->assertEquals($synoPkgUser->name, $baseUser->userable->name);
        $this->assertEquals($synoPkgUser->email, $baseUser->userable->email);
    }
}
