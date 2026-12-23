<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Core\Module\ModuleRegistry;
use App\Core\Permission\Role;
use App\Core\Permission\SyncPermissions;
use Illuminate\Database\Seeder;

final class RoleSeeder extends Seeder
{
    public function run(SyncPermissions $sync, ModuleRegistry $registry): void
    {
        $sync();

        // The one system role: it holds every permission that exists and is
        // re-synced here on each deploy, so a new module's permissions reach it
        // without anyone ticking a box. Cannot be edited or deleted in the UI.
        $superAdmin = Role::query()->updateOrCreate(
            ['name' => 'super-admin', 'guard_name' => 'web'],
            [
                'description' => 'Full access to every module. Cannot be edited.',
                'is_system' => true,
            ],
        );
        $superAdmin->syncPermissions($registry->permissions());

        // Add further starter roles below, created only when missing so admins
        // can tune them afterwards without a re-seed undoing the change:
        //
        //   Role::query()->firstOrCreate(
        //       ['name' => 'viewer', 'guard_name' => 'web'],
        //       ['description' => 'Read-only access.', 'is_system' => false],
        //   )->syncPermissions(['dashboard.view', 'user.view']);
    }
}
