<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class ResetAdminSeeder extends Seeder
{
    public function run(): void
    {
        $akun = [
            ['Novaamelia',   'amelia.nova1605@gmail.com'],
            ['yola sri fadhila', 'admin@koperasiku.test'],
        ];

        foreach ($akun as [$nama, $email]) {
            $user = User::firstOrNew(['email' => $email]);
            $user->name = $nama;
            $user->password = 'password123';
            $user->role = 'admin';
            $user->is_active = true;
            $user->save();
        }
    }
}