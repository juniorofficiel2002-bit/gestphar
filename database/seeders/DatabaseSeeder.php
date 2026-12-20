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
        // 1. S'assurer que votre compte admin est bien admin
        $admin = User::where('email', 'gestphar@gmail.com')->first(); //
        
        if ($admin) {
            $admin->update(['is_admin' => true]);
        } else {
            User::create([
                'name' => 'gestphar',
                'email' => 'gestphar@gmail.com', // 
                'password' => Hash::make('Gestphar2026@'), // 
                'is_admin' => true,
                'locale' => 'fr',
                'theme' => 'light',
                'notifications_updates' => true,
            ]);
        }

        // 2. Créer les paramètres par défaut du site
        $settings = [
            ['key' => 'site_name', 'value' => 'GESTPHAR'],
            ['key' => 'default_price', 'value' => '500000'],
            ['key' => 'default_currency', 'value' => 'CDF'],
            ['key' => 'support_email', 'value' => 'support@gestphar.com'],
            ['key' => 'maintenance_mode', 'value' => 'false'],
        ];

        foreach ($settings as $setting) {
            Setting::updateOrCreate(['key' => $setting['key']], ['value' => $setting['value']]);
        }
    }
}