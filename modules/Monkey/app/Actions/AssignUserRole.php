<?php

namespace Modules\Monkey\Actions;

use Modules\Monkey\Models\UserRole;
use Modules\Monkey\Enums\UserRole as UserRoleEnum;

/**
 * Action for assigning user roles
 *
 * @package Modules\Monkey\Actions
 * @description Assign or update user role
 */
class AssignUserRole
{
    /**
     * Execute the action to assign a role to a user
     *
     * @param array $parameters Action parameters
     * @return UserRole
     * @throws \Exception If assignment fails
     */
    public function handle(array $parameters = []): UserRole
    {
        $userId = $parameters['user_id'];
        $role = $parameters['role'];

        // Validate role
        if (!$role instanceof UserRoleEnum) {
            $role = UserRoleEnum::from($role);
        }

        // Create or update role
        $userRole = UserRole::updateOrCreate(
            ['user_id' => $userId],
            ['role' => $role]
        );

        return $userRole;
    }
}
