<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;

class UserSeeder extends Seeder
{
    /**
     * Crée les utilisateurs de démonstration avec leurs rôles.
     */
    public function run(): void
    {
        $password = config('seeders.demo_user_password');
        if (! is_string($password) || $password === '') {
            throw new \RuntimeException('Set DEMO_USER_PASSWORD before running the user seeder.');
        }

        $users = [
            [
                'name' => 'Super Administrateur',
                'email' => 'admin@crm-immobilier.test',
                'password' => Hash::make($password),
                'phone' => '0600000001',
                'gender' => 'Homme',
                'status' => true,
                'role' => 'Super Administrateur',
            ],
            [
                'name' => 'Karim Bennani',
                'email' => 'karim@crm-immobilier.test',
                'password' => Hash::make($password),
                'phone' => '0600000002',
                'gender' => 'Homme',
                'status' => true,
                'role' => 'Administrateur',
            ],
            [
                'name' => 'Laila Fassi',
                'email' => 'laila@crm-immobilier.test',
                'password' => Hash::make($password),
                'phone' => '0600000003',
                'gender' => 'Femme',
                'status' => true,
                'role' => 'Commercial',
            ],
            [
                'name' => 'Younes Tahiri',
                'email' => 'younes@crm-immobilier.test',
                'password' => Hash::make($password),
                'phone' => '0600000004',
                'gender' => 'Homme',
                'status' => true,
                'role' => 'Commercial',
            ],
            [
                'name' => 'Sanaa Idrissi',
                'email' => 'sanaa@crm-immobilier.test',
                'password' => Hash::make($password),
                'phone' => '0600000005',
                'gender' => 'Femme',
                'status' => true,
                'role' => 'Comptable',
            ],
        ];

        foreach ($users as $data) {
            $role = $data['role'];
            unset($data['role']);

            $user = User::updateOrCreate(
                ['email' => $data['email']],
                $data
            );

            if ($role && Role::where('name', $role)->exists()) {
                $user->syncRoles([$role]);
            }
        }
    }
}
