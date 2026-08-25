<?php

namespace App\Actions\Settings;

use App\Models\Setting;

/**
 * Class UpdateTaskVisibilitySetting
 *
 * @description Updates whether the Task feature is visible to users on the app side.
 */
class UpdateTaskVisibilitySetting
{
    /**
     * Persist the task visibility setting.
     */
    public function handle(bool $visible): void
    {
        Setting::set(GetTaskVisibilitySetting::SETTING_KEY, $visible ? '1' : '0');
    }
}
