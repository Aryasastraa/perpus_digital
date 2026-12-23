<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Adds the metadata the module system needs on top of spatie's tables.
 *
 * Kept separate from the published permission migration so that file can be
 * re-published from the package without merge conflicts.
 */
return new class extends Migration
{
    public function up(): void
    {
        $tables = config('permission.table_names');

        Schema::table($tables['permissions'], static function (Blueprint $table): void {
            // Owning module key. Nullable so a permission that predates its
            // module, or one written by hand, does not break the table.
            $table->string('module')->nullable()->after('name');
            $table->string('label')->nullable()->after('module');

            $table->index('module');
        });

        Schema::table($tables['roles'], static function (Blueprint $table): void {
            $table->string('description')->nullable()->after('name');

            // System roles are seeded from code and must not be deleted or
            // renamed through the role management UI.
            $table->boolean('is_system')->default(false)->after('description');
        });
    }

    public function down(): void
    {
        $tables = config('permission.table_names');

        Schema::table($tables['permissions'], static function (Blueprint $table): void {
            $table->dropIndex(['module']);
            $table->dropColumn(['module', 'label']);
        });

        Schema::table($tables['roles'], static function (Blueprint $table): void {
            $table->dropColumn(['description', 'is_system']);
        });
    }
};
