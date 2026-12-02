<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Keys introduced for SEO / meta / branding management.
     * Values here are only defaults — everything is editable from Settings.
     */
    private function defaults(): array
    {
        $appName = config('app.name', 'Kos Sync');

        return [
            'site_short_name' => \Illuminate\Support\Str::limit($appName, 12, ''),
            'site_tagline' => 'Sewa Kamar Kos Online',
            'site_description' => (string) config('app.description'),
            'site_keywords' => (string) config('seo.keywords'),
            'site_author' => $appName,
            'site_favicon' => '',
            'site_og_image' => '',
            'site_theme_color' => '#0f766e',
            'seo_robots' => 'index, follow',
            'seo_twitter_handle' => '',
            'seo_google_verification' => '',
            // Self-service registration is off by default on an admin panel.
            'allow_registration' => '0',
            'footer_owner' => $appName,
            'footer_github' => '',
            'footer_linkedin' => '',
        ];
    }

    public function up(): void
    {
        $now = now();

        foreach ($this->defaults() as $key => $value) {
            // Never clobber a value the operator has already set.
            if (DB::table('settings')->where('key', $key)->exists()) {
                continue;
            }

            DB::table('settings')->insert([
                'key' => $key,
                'value' => $value,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }

    public function down(): void
    {
        DB::table('settings')->whereIn('key', array_keys($this->defaults()))->delete();
    }
};
