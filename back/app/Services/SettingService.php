<?php

namespace App\Services;

use App\Models\Setting;

final class SettingService
{
    public function getSettings(): Setting
    {
        return Setting::query()->with('media')->firstOrFail();
    }
}
