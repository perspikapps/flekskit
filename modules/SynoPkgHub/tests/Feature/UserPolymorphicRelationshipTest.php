<?php

namespace Modules\SynoPkgHub\Tests\Feature;

use App\Models\User as BaseUser;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\SynoPkgHub\Models\User;
use Tests\TestCase;

/**
 * SynoPkgHub User polymorphic relationship tests.
 *
 * Covers the link between the core base user and its SynoPkgHub extension.
 * Split out of the former cross-module PolymorphicRelationshipsIntegrationTest.
 *
 * @description Integration tests for the base user <-> SynoPkgHub user polymorphic relationship
 */
class UserPolymorphicRelationshipTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_complete_user_polymorphic_relationship_flow(): void
    {
        $synoPkgUser = User::factory()->create([
            'display_name' => 'John Doe',
            'github_email' => 'john@synopkg.com',
        ]);

        $baseUser = BaseUser::factory()->create([
            'name' => $synoPkgUser->display_name,
            'email' => $synoPkgUser->github_email,
            'userable_id' => $synoPkgUser->id,
            'userable_type' => User::class,
        ]);

        $this->assertInstanceOf(User::class, $baseUser->userable);
        $this->assertEquals($synoPkgUser->id, $baseUser->userable->id);

        $this->assertInstanceOf(BaseUser::class, $synoPkgUser->baseUser);
        $this->assertEquals($baseUser->id, $synoPkgUser->baseUser->id);

        $this->assertEquals($baseUser->name, $baseUser->userable->display_name);
        $this->assertEquals($baseUser->email, $baseUser->userable->github_email);
    }

    public function test_multiple_extended_users_stay_independent(): void
    {
        $synoPkgUser1 = User::factory()->create(['display_name' => 'User 1']);
        $synoPkgUser2 = User::factory()->create(['display_name' => 'User 2']);

        $baseUser1 = BaseUser::factory()->create([
            'userable_id' => $synoPkgUser1->id,
            'userable_type' => User::class,
        ]);
        $baseUser2 = BaseUser::factory()->create([
            'userable_id' => $synoPkgUser2->id,
            'userable_type' => User::class,
        ]);

        $this->assertEquals($synoPkgUser1->id, $baseUser1->userable->id);
        $this->assertEquals($synoPkgUser2->id, $baseUser2->userable->id);
        $this->assertNotEquals($synoPkgUser1->id, $baseUser2->userable->id);
    }

    public function test_deleting_the_extension_leaves_the_base_user_with_a_null_relation(): void
    {
        $synoPkgUser = User::factory()->create();
        $baseUser = BaseUser::factory()->create([
            'userable_id' => $synoPkgUser->id,
            'userable_type' => User::class,
        ]);

        $synoPkgUserId = $synoPkgUser->id;
        $synoPkgUser->delete();

        $this->assertDatabaseMissing('synopkg_users', ['id' => $synoPkgUserId]);
        $this->assertDatabaseHas('users', ['id' => $baseUser->id]);
        $this->assertNull($baseUser->fresh()->userable);
    }

    public function test_querying_base_users_by_polymorphic_type(): void
    {
        $synoPkgUser = User::factory()->create();
        $baseUserWithSynoPkg = BaseUser::factory()->create([
            'userable_id' => $synoPkgUser->id,
            'userable_type' => User::class,
        ]);

        $orphanedUser = BaseUser::factory()->create([
            'userable_id' => null,
            'userable_type' => null,
        ]);

        // The seeder also creates plain users, so compare only the typed ones.
        $this->assertEquals(
            [$baseUserWithSynoPkg->id],
            BaseUser::where('userable_type', User::class)->pluck('id')->all()
        );

        $orphanedUserIds = BaseUser::whereNull('userable_type')->pluck('id');
        $this->assertTrue($orphanedUserIds->contains($orphanedUser->id));
        $this->assertFalse($orphanedUserIds->contains($baseUserWithSynoPkg->id));
    }

    public function test_a_dangling_polymorphic_id_resolves_to_null(): void
    {
        $synoPkgUser = User::factory()->create();
        $baseUser = BaseUser::factory()->create([
            'userable_id' => $synoPkgUser->id,
            'userable_type' => User::class,
        ]);

        $this->assertInstanceOf(User::class, $baseUser->userable);

        $baseUser->update(['userable_id' => $synoPkgUser->id + 1000]);
        $this->assertNull($baseUser->fresh()->userable);
    }
}
