<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/** Explicit demo credential reset; deliberately excluded from normal seeding. */
class DemoAccountSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function (): void {
            $staffUser = null;

            foreach ([
                ['admin@demo.local', 'Admin123!', 'admin', 'System Administrator'],
                ['staff@demo.com', 'Staff123!', 'staff', 'Demo Staff'],
                ['agent@demo.com', 'Agent123!', 'agent', 'Demo Agent'],
            ] as [$email, $password, $role, $name]) {
                $user = User::firstOrNew(['email' => $email]);

                if (! $user->exists) {
                    $user->name = $name;
                    $user->must_change_password = false;
                }

                $user->password = Hash::make($password);
                $user->role = $role;
                $user->status = 'active';
                $user->remember_token = null;
                $user->save();

                if ($role === 'staff') {
                    $staffUser = $user;
                }
            }

            if ($staffUser && DB::getSchemaBuilder()->hasTable('staff_registration_codes')) {
                DB::table('staff_registration_codes')->updateOrInsert(
                    ['code' => 'STAFF-DEMO001'],
                    [
                        'label' => 'Demo Staff',
                        'status' => 'used',
                        'used_by' => $staffUser->id,
                        'used_at' => now(),
                        'updated_at' => now(),
                        'created_at' => now(),
                    ]
                );
            }
        });
    }
}
