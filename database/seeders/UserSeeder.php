<?php

namespace Database\Seeders;

use App\Models\User;
use App\Enums\UserTypeEnum;
use Illuminate\Support\Str;
use App\Enums\UserStatusEnum;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;

class UserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $user = [
            [
                'firstName'   => 'Driver',
                'lastName'    => 'Test',
                'phoneNumber' => '+923087146241',
                'email'       => 'driver@gmail.com',
                'uuid'        => (string) Str::uuid(),
                'status'      => UserStatusEnum::ACTIVE,
                'password'    => Hash::make('TechSwivel#001'),
                'role'        => UserTypeEnum::DRIVER,
            ],
            [
                'firstName'   => 'Rider',
                'lastName'    => 'Test',
                'phoneNumber' => '+923087146242',
                'email'       => 'rider@gmail.com',
                'uuid'        => (string) Str::uuid(),
                'status'      => UserStatusEnum::ACTIVE,
                'password'    => Hash::make('TechSwivel#001'),
                'role'        => UserTypeEnum::RIDER,
            ],
        ];

        foreach ($user as $key => $value) {
            User::create($value);
        }
    }
}
