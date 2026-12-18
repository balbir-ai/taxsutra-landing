<?php

namespace Database\Seeders;

use App\Models\Setting;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        User::firstOrCreate(
            ['email' => 'admin@taxsutra.com'],
            [
                'name' => 'Taxsutra Admin',
                'password' => Hash::make('Taxsutra@2026'),
            ]
        );

        $defaults = [
            'datacx_enabled' => '1',
            'datacx_key' => '',
            'datacx_endpoint' => 'https://cdp.d8a.cx/v1/track',
            'datacx_event_name' => 'landing_page_form_submitted',
            'robots_disallow_admin' => '1',
        ];

        foreach ($defaults as $key => $value) {
            if (Setting::find($key) === null) {
                Setting::setValue($key, $value);
            }
        }
    }
}
