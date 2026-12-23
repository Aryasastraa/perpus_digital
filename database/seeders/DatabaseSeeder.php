<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call(RoleSeeder::class);

        $this->superAdmin()->assignRole('super-admin');
    }

    /**
     * The account that administers this installation.
     *
     * ⚠️ The password is set only when the account is created. Re-seeding must
     * not reset a password an administrator has since changed. With no
     * `SEED_ADMIN_PASSWORD` a random one is generated and printed once — there
     * is no default password to forget to change.
     */
    private function superAdmin(): User
    {
        $email = (string) config('seed.admin.email');

        $user = User::query()->firstOrNew(['email' => $email]);

        if ($user->exists) {
            return $user;
        }

        $password = (string) config('seed.admin.password') ?: Str::password(16);

        $user->forceFill([
            'name' => (string) config('seed.admin.name'),
            'email_verified_at' => now(),
            'should_change_password' => false,
        ]);

        // ⚠️ Assigned through the model, not force-filled: `password` is cast
        // to `hashed`, and bypassing that would store the plain text.
        $user->password = $password;
        $user->save();

        $this->command->info("Created {$email} with password: {$password}");

        return $user;
    }
}
