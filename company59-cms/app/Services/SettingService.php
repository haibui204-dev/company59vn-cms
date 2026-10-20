<?php

namespace App\Services;

use App\Models\Setting;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class SettingService
{
    /**
     * Update multiple settings with immediate cache invalidation.
     */
    public function updateSettings(array $settings): void
    {
        DB::transaction(function () use ($settings) {
            foreach ($settings as $key => $value) {
                if (in_array($key, ['_token', '_method'])) {
                    continue;
                }
                Setting::setKey($key, $value);
            }

            Log::info('System settings updated', ['keys_count' => count($settings)]);
        });
    }
}
