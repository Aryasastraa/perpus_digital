<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * spatie/laravel-activitylog's table, including `batch_uuid`: the package
 * writes it on every insert, so leaving it out makes every logged write throw.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('activity_log', function (Blueprint $table) {
            $table->id();
            $table->string('log_name')->nullable()->index();
            $table->text('description');
            $table->nullableMorphs('subject', 'subject');
            $table->string('event')->nullable();
            $table->nullableMorphs('causer', 'causer');
            $table->json('attribute_changes')->nullable();
            $table->json('properties')->nullable();
            $table->uuid('batch_uuid')->nullable();
            $table->timestamps();
        });
    }

    /**
     * ⚠️ The package publishes this migration **without** a `down()`. Laravel
     * treats a missing `down()` as a no-op and still reports the rollback as
     * done, so `migrate:rollback` would leave `activity_log` standing and the
     * next `migrate` would die with "table already exists".
     */
    public function down(): void
    {
        Schema::dropIfExists('activity_log');
    }
};
