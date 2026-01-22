<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database with a demo user
     * and register Trendyol integrations via IntegrationSeeder.
     */
    public function run(): void
    {
        // Need bulk test users? Uncomment below to generate 10.
        // User::factory(10)->create();

        // Create a default demo user used by seeds and local testing
        // (IntegrationSeeder can also read SEED_OWNER_* env vars to override owner)
        User::factory()->create([
            'name' => 'Test User',
            'email' => 'test@example.com',
        ]);

        // Register Trendyol stores from .env (multi-store ready out of the box)
        $this->call([
            IntegrationSeeder::class,
        ]);
    }
}
