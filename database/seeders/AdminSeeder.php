<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

class AdminSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        if (!User::where('phone', env('ADMIN_PHONE'))->exists()) {
            User::create([
                'first_name' => env('ADMIN_FIRST_NAME'),
                'last_name' => env('ADMIN_LAST_NAME'),
                'phone' => env('ADMIN_PHONE'),
                'birthdate' => env('ADMIN_BIRTHDATE'),
                'avatar' => env('ADMIN_AVATAR'),
                'id_image' => env('ADMIN_ID_IMAGE'),
                'password' => Hash::make(env('ADMIN_PASSWORD')),  // هاش الباسورد
                'role' => 'admin',
                'approved' => true,
                'status' => 'approved',
            ]);
        }
    }
}