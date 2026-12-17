<?php

namespace Database\Seeders;

# use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;
use App\Models\User;

class RoleSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        Role::create(['name' => 'admin']);
        Role::create(['name' => 'moderator']);

        $user = User::where('email', 'john.doe@example.com')->first();

        if ($user) {
            $user->assignRole('admin');
        } else {
            $this->command->info('User not found.');
        }
    }
}
