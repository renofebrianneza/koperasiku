<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class AdminSeeder extends Seeder
{
    public function run(): void
    {
        $akun = [
            ['nova amelia','amelia.nova1605@gmail.com','admin'],
            ['Pengurus Demo',  'pengurus@koperasiku.test',  'pengurus'],
            ['User Demo',      'anggota@koperasiku.test',   'user'],
        ];

        foreach ($akun as [$nama, $email, $role]) {
            if (User::where('email', $email)->exists()) {
                continue;
            }

            $user = new User();
            $user->name = $nama;
            $user->email = $email;
            $user->password = 'password123';
            $user->role = $role;
            $user->is_active = true;
            $user->save();
        }
    }
}