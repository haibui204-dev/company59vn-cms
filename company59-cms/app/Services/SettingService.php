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
            $user = auth()->user();
            $isSuperAdmin = $user && $user->role === 'superadmin';
            $dangerousKeys = ['config_google_analytics', 'config_map_iframe'];

            foreach ($settings as $key => $value) {
                if (in_array($key, ['_token', '_method'])) {
                    continue;
                }
                // Only superadmins may change raw tracking/embed code (stored-XSS sink).
                if (in_array($key, $dangerousKeys, true) && !$isSuperAdmin) {
                    throw \Illuminate\Validation\ValidationException::withMessages([
                        $key => 'Chỉ Superadmin mới được thay đổi mã theo dõi/nhúng.',
                    ]);
                }
                // Sanitize the Google Maps iframe on save.
                if ($key === 'config_map_iframe') {
                    $value = \App\Services\HtmlSanitizerService::sanitizeIframe((string) $value);
                }
                Setting::setKey($key, $value);
            }

            Log::info('System settings updated', ['keys_count' => count($settings)]);
        });
    }
}
