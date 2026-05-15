<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Jetstream\Http\Livewire\TeamMemberManager;
use Laravel\Jetstream\Jetstream;
use Livewire\Livewire;
use Tests\TestCase;

class UpdateTeamMemberRoleTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Register Jetstream roles needed for the UpdateTeamMemberRole validator
        Jetstream::role('admin', 'Administrator', ['create', 'read', 'update', 'delete'])
            ->description('Administrator');
        Jetstream::role('editor', 'Editor', ['read', 'update'])
            ->description('Editor');
    }

    private function createSuperAdminUser(): User
    {
        $superAdminRole = Role::firstOrCreate(
            ['name' => config('filament-shield.super_admin.name', 'super-admin'), 'guard_name' => 'web'],
            ['description' => 'Super Admin'],
        );
        $user = User::factory()->withPersonalTeam()->create();
        setPermissionsTeamId($user->currentTeam->id);
        $user->assignRole($superAdminRole);

        return $user;
    }

    public function test_team_member_roles_can_be_updated(): void
    {
        $this->actingAs($user = $this->createSuperAdminUser());

        $user->currentTeam->users()->attach(
            $otherUser = User::factory()->create(), ['role' => 'admin']
        );

        Livewire::test(TeamMemberManager::class, ['team' => $user->currentTeam])
            ->set('managingRoleFor', $otherUser)
            ->set('currentRole', 'editor')
            ->call('updateRole');

        $this->assertDatabaseHas('team_user', [
            'team_id' => $user->currentTeam->id,
            'user_id' => $otherUser->id,
            'role' => 'editor',
        ]);
    }

    public function test_only_team_owner_can_update_team_member_roles(): void
    {
        $user = User::factory()->withPersonalTeam()->create();

        $user->currentTeam->users()->attach(
            $otherUser = User::factory()->create(), ['role' => 'admin']
        );

        $this->actingAs($otherUser);

        Livewire::test(TeamMemberManager::class, ['team' => $user->currentTeam])
            ->set('managingRoleFor', $otherUser)
            ->set('currentRole', 'editor')
            ->call('updateRole')
            ->assertStatus(403);

        $this->assertDatabaseHas('team_user', [
            'team_id' => $user->currentTeam->id,
            'user_id' => $otherUser->id,
            'role' => 'admin',
        ]);
    }
}
