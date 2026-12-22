<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Dados de demonstração nunca são padrão em produção: apenas local/testing
        // ou com KEMORA_ALLOW_DEMO_SEED=true explícito.
        $allowed = app()->environment(['local', 'testing'])
            || (bool) config('kemora.allow_demo_seed');

        if (! $allowed) {
            $this->command?->warn('DemoSeeder ignorado em produção. Defina KEMORA_ALLOW_DEMO_SEED=true para semear dados de demonstração.');

            return;
        }

        $this->call(DemoSeeder::class);
    }
}
