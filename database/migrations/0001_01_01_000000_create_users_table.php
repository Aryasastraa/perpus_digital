<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * Accounts that can sign in.
 *
 * `deleted_marker` backs the (email, deleted_marker) unique index: see
 * `App\Core\Database\KeepsDeletedMarker` for why `unique(email, deleted_at)`
 * alone does not stop two live rows sharing an address.
 */

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('users', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('email');
            $table->string('password');
            $table->timestamp('email_verified_at')->nullable();

            // Set when an admin creates the account, and again whenever an
            // admin resets a password: the person must choose their own.
            $table->boolean('should_change_password')->default(false);

            // Written by the Auth module on every successful sign-in.
            // null = has never signed in.
            $table->timestamp('last_login_at')->nullable();

            $table->rememberToken();
            $table->timestamps();
            $table->softDeletes();

            // 0 while the row is live, the primary key once it is soft-deleted.
            // Unique on (email, deleted_marker): live rows collide, deleted rows
            // step aside and release the address.
            $table->unsignedBigInteger('deleted_marker')->default(0);

            $table->unique(['email', 'deleted_marker']);
        });

        // Added separately because the foreign key points back at the table
        // being created. Audit trail, never ownership: deleting the admin who
        // created an account must never delete the account itself.
        Schema::table('users', function (Blueprint $table): void {
            $table->foreignId('created_by')->nullable()->after('last_login_at')
                ->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->after('created_by')
                ->constrained('users')->nullOnDelete();
        });

        Schema::create('password_reset_tokens', function (Blueprint $table): void {
            $table->string('email')->primary();
            $table->string('token');
            $table->timestamp('created_at')->nullable();
        });

        Schema::create('sessions', function (Blueprint $table): void {
            $table->string('id')->primary();
            $table->foreignId('user_id')->nullable()->index();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->longText('payload');
            $table->integer('last_activity')->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('users');
        Schema::dropIfExists('password_reset_tokens');
        Schema::dropIfExists('sessions');
    }
};
