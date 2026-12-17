<?php

namespace Database\Seeders;

use App\Models\SiteSetting;
use App\Services\SiteSettingService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Crypt;

class SiteSettingSeeder extends Seeder
{
    public function run(): void
    {
        foreach (SiteSettingService::defaults() as $key => $meta) {
            if (SiteSetting::where('key', $key)->exists()) {
                continue;
            }

            $encoded = $meta['is_secret']
                ? Crypt::encryptString(json_encode($meta['value'], JSON_UNESCAPED_UNICODE))
                : json_encode($meta['value'], JSON_UNESCAPED_UNICODE);

            SiteSetting::create([
                'group' => $meta['group'],
                'key' => $key,
                'value' => $encoded,
                'is_secret' => $meta['is_secret'],
                'is_public' => $meta['is_public'],
            ]);
        }

        app(SiteSettingService::class)->clearCache();
    }
}
