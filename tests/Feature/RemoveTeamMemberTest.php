<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Jetstream\Http\Livewire\TeamMemberManager;
use Livewire\Livewire;
use Tests\TestCase;

class RemoveTeamMemberTest extends TestCase
{
    use RefreshDatabase;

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

    public function test_team_members_can_be_removed_from_teams(): void
    {
        $this->actingAs($user = $this->createSuperAdminUser());

        $user->currentTeam->users()->attach(
            $otherUser = User::factory()->create(), ['role' => 'admin']
        );

        Livewire::test(TeamMemberManager::class, ['team' => $user->currentTeam])
            ->set('teamMemberIdBeingRemoved', $otherUser->id)
            ->call('removeTeamMember');

        $this->assertCount(0, $user->currentTeam->fresh()->users);
    }

    public function test_only_team_owner_can_remove_team_members(): void
    {
        $user = User::factory()->withPersonalTeam()->create();

        $user->currentTeam->users()->attach(
            $otherUser = User::factory()->create(), ['role' => 'admin']
        );

        $this->actingAs($otherUser);

        Livewire::test(TeamMemberManager::class, ['team' => $user->currentTeam])
            ->set('teamMemberIdBeingRemoved', $user->id)
            ->call('removeTeamMember')
            ->assertStatus(403);
    }
}
