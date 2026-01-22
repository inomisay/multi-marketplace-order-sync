<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class IntegrationSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Read seed owner from environment to avoid hardcoding personal info
        // (Set SEED_OWNER_EMAIL/NAME/PASSWORD in .env when you want custom values)
        $seedEmail = env('SEED_OWNER_EMAIL', 'test@example.com');
        $seedName = env('SEED_OWNER_NAME', 'Test User');
        $seedPassword = env('SEED_OWNER_PASSWORD');

        $user = \App\Models\User::firstOrCreate(
            ['email' => $seedEmail],
            ['name' => $seedName, 'password' => bcrypt($seedPassword ?: 'password')]
        );
        // Read multi-store Trendyol credentials from .env
        // Expected keys per store: TRENDYOL_SUPPLIER_ID_X, TRENDYOL_API_KEY_X, TRENDYOL_API_SECRET_X
        $stores = [
            [
                'name' => 'Yasamin Valishariatpanahi - Mağaza 1',
                'supplier' => env('TRENDYOL_SUPPLIER_ID_1'),
                'key' => env('TRENDYOL_API_KEY_1'),
                'secret' => env('TRENDYOL_API_SECRET_1'),
            ],
            [
                'name' => 'Yasamin Valishariatpanahi - Mağaza 2',
                'supplier' => env('TRENDYOL_SUPPLIER_ID_2'),
                'key' => env('TRENDYOL_API_KEY_2'),
                'secret' => env('TRENDYOL_API_SECRET_2'),
            ],
            [
                'name' => 'Yasamin Valishariatpanahi - Mağaza 3',
                'supplier' => env('TRENDYOL_SUPPLIER_ID_3'),
                'key' => env('TRENDYOL_API_KEY_3'),
                'secret' => env('TRENDYOL_API_SECRET_3'),
            ],
        ];

        // Only create an integration when all required credentials are present
        foreach ($stores as $store) {
            if ($store['supplier'] && $store['key'] && $store['secret']) {
                \App\Models\Integration::create([
                    'user_id' => $user->id,
                    'name' => $store['name'],
                    'platform' => 'trendyol',
                    'credentials' => [
                        'sellerId' => (int) $store['supplier'],
                        'apiKey' => $store['key'],
                        'apiSecret' => $store['secret'],
                    ],
                    'status' => 'active',
                ]);
            }
        }
    }
}
