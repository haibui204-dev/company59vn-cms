<?php

namespace App\Services;

use App\Models\Setting;
use App\Support\AdminPermissions;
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
            $canChangeTracking = AdminPermissions::allows($user, 'tracking.update');
            $dangerousKeys = ['config_google_analytics', 'config_map_iframe'];
            $changedKeys = [];
            $trackingChanged = false;

            foreach ($settings as $key => $value) {
                if (in_array($key, ['_token', '_method'])) {
                    continue;
                }
                // Only roles with tracking.update may change raw tracking/embed
                // code (stored-XSS sink). Default: superadmin only (OD-10).
                if (in_array($key, $dangerousKeys, true) && !$canChangeTracking) {
                    throw \Illuminate\Validation\ValidationException::withMessages([
                        $key => 'Chỉ Superadmin mới được thay đổi mã theo dõi/nhúng.',
                    ]);
                }
                // Normalize tracking/embed settings to a controlled value so the
                // public views never render stored markup verbatim.
                if ($key === 'config_google_analytics') {
                    $value = \App\Services\HtmlSanitizerService::googleAnalyticsId((string) $value) ?? '';
                }
                if ($key === 'config_map_iframe') {
                    $value = \App\Services\HtmlSanitizerService::mapEmbedUrl((string) $value) ?? '';
                }
                Setting::setKey($key, $value);
                $changedKeys[] = $key;
                $trackingChanged = $trackingChanged || in_array($key, $dangerousKeys, true);
            }

            Log::info('System settings updated', ['keys_count' => count($settings)]);

            // B-11: settings/tracking changes are audit events. Key names only —
            // setting values can contain contact details or embed markup.
            AuditLogService::log('settings_updated', 'settings', null, [
                'keys'             => array_values(array_unique($changedKeys)),
                'key_count'        => count($changedKeys),
                'tracking_changed' => $trackingChanged,
            ]);
        });
    }
}
