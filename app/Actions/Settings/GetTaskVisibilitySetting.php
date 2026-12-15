<?php

namespace App\Actions\Settings;

use App\Models\Setting;

/**
 * Class GetTaskVisibilitySetting
 *
 * @description Determines whether the Task feature is visible to users on the app side.
 */
class GetTaskVisibilitySetting
{
    /**
     * The setting key used to store task visibility.
     */
    public const SETTING_KEY = 'tasks_visible_to_users';

    /**
     * Determine whether tasks should be visible to users. Defaults to visible.
     */
    public function handle(): bool
    {
        return filter_var(Setting::get(self::SETTING_KEY, true), FILTER_VALIDATE_BOOLEAN);
    }
}
