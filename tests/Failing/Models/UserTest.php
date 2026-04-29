<?php

declare(strict_types=1);

namespace Tests\Failing\Models;

use App\Models\User;
use Filament\Models\Contracts\FilamentUser;
use Filament\Models\Contracts\HasTenants;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * User Model Tests
 *
 * Tests for the base User model including polymorphic relationships,
 * factory creation, and basic operations.
 *
 * @description Tests for User model polymorphic relationships and functionality
 *
 * @group failing
 *
 * @todo Fix database configuration and missing models/migrations
 */
class UserTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Test user can be created using factory.
     */
    public function test_user_can_be_created_using_factory(): void
    {
        $user = User::factory()->create();

        $this->assertInstanceOf(User::class, $user);
        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
        ]);
    }

    /**
     * Test user has fillable attributes.
     */
    public function test_user_has_correct_fillable_attributes(): void
    {
        $user = new User();
        $expected = [
            'name',
            'email',
            'password',
            'is_admin',
            'userable_id',
            'userable_type',
        ];

        $this->assertEquals($expected, $user->getFillable());
    }

    /**
     * Test user has hidden attributes.
     */
    public function test_user_has_correct_hidden_attributes(): void
    {
        $user = new User();
        $expected = [
            'password',
            'remember_token',
            'two_factor_recovery_codes',
            'two_factor_secret',
        ];

        $this->assertEquals($expected, $user->getHidden());
    }

    /**
     * Test user has userable polymorphic relationship.
     */
    public function test_user_has_userable_polymorphic_relationship(): void
    {
        $user = User::factory()->create();

        $this->assertNull($user->userable);
        $this->assertTrue(method_exists($user, 'userable'));
    }

    /**
     * Test user can be associated with polymorphic userable.
     * Skip module-specific test that causes Config facade issues.
     */
    public function test_user_can_be_associated_with_polymorphic_userable(): void
    {
        // Create base user with polymorphic relationship data
        $user = User::factory()->create([
            'userable_id' => 1,
            'userable_type' => 'TestUserable',
        ]);

        $this->assertEquals(1, $user->userable_id);
        $this->assertEquals('TestUserable', $user->userable_type);
    }

    /**
     * Test user can be created without polymorphic relationship.
     */
    public function test_user_can_be_created_without_polymorphic_relationship(): void
    {
        $user = User::factory()->create([
            'userable_id' => null,
            'userable_type' => null,
        ]);

        $this->assertNull($user->userable_id);
        $this->assertNull($user->userable_type);
        $this->assertNull($user->userable);
    }

    /**
     * Test user email is unique.
     */
    public function test_user_email_is_unique(): void
    {
        $email = 'test@example.com';
        User::factory()->create(['email' => $email]);

        $this->expectException(QueryException::class);
        User::factory()->create(['email' => $email]);
    }

    /**
     * Test user password is hashed.
     */
    public function test_user_password_is_hashed(): void
    {
        $password = 'plaintext-password';
        $user = User::factory()->create(['password' => bcrypt($password)]);

        $this->assertNotEquals($password, $user->password);
        $this->assertTrue(Hash::check($password, $user->password));
    }

    /**
     * Test user is_admin attribute.
     */
    public function test_user_is_admin_attribute(): void
    {
        $adminUser = User::factory()->create(['is_admin' => true]);
        $regularUser = User::factory()->create(['is_admin' => false]);

        $this->assertTrue($adminUser->is_admin);
        $this->assertFalse($regularUser->is_admin);
    }

    /**
     * Test user can be updated.
     */
    public function test_user_can_be_updated(): void
    {
        $user = User::factory()->create(['name' => 'Original Name']);

        $user->update(['name' => 'Updated Name']);

        $this->assertEquals('Updated Name', $user->fresh()->name);
        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'name' => 'Updated Name',
        ]);
    }

    /**
     * Test user can be deleted.
     */
    public function test_user_can_be_deleted(): void
    {
        $user = User::factory()->create();
        $userId = $user->id;

        $user->delete();

        $this->assertDatabaseMissing('users', ['id' => $userId]);
    }

    /**
     * Test user has profile photo url attribute.
     */
    public function test_user_has_profile_photo_url_attribute(): void
    {
        $user = User::factory()->create();

        $this->assertNotNull($user->profile_photo_url);
        $this->assertIsString($user->profile_photo_url);
    }

    /**
     * Test user implements required contracts.
     */
    public function test_user_implements_required_contracts(): void
    {
        $user = new User();

        $this->assertInstanceOf(FilamentUser::class, $user);
        $this->assertInstanceOf(HasTenants::class, $user);
        $this->assertInstanceOf(MustVerifyEmail::class, $user);
    }
}
