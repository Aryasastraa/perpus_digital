<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * What the system did, as opposed to what staff did to the business.
 *
 * ⚠️ **Not `activity_log`, and not a replacement for it.** That table answers
 * "who changed this record, and when" — a business fact staff read.
 * This one answers "what did the system do, and what broke" — an operational
 * fact an administrator reads. Folded together, the feed staff open would
 * fill with stack traces, and the errors an administrator is hunting would be
 * buried under ordinary edits.
 *
 * ⚠️ **No foreign key on `user_id`.** A log row outlives the account that
 * caused it: the whole point of keeping it is to still have it after the user
 * is deleted, and a cascade would erase exactly the rows an investigation
 * wants. The id is kept as a plain integer and the name is denormalised beside
 * it, so a deleted user still reads as a name rather than a number.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('system_logs', function (Blueprint $table): void {
            $table->id();

            $table->string('level', 16);
            $table->string('event', 32);
            $table->string('message');

            /*
             * ⚠️ Nullable, and deliberately not a foreign key — see the class
             * comment. `user_name` is a copy taken at write time, which is what
             * keeps the row readable once the account is gone.
             */
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('user_name')->nullable();

            /*
             * Where it happened. `method` and `path` are null for anything
             * raised outside a request — a console command, a queued job.
             */
            $table->string('method', 8)->nullable();
            $table->string('path')->nullable();
            $table->unsignedSmallInteger('status')->nullable();
            $table->string('ip', 45)->nullable();

            /*
             * ⚠️ The module this belongs to, derived from the path. Stored
             * rather than computed on read, so the filter is an indexed
             * equality test instead of a LIKE over every row.
             */
            $table->string('module', 64)->nullable();

            /*
             * Anything else worth keeping: the model and id that changed, the
             * exception class and file, the fields that differed.
             */
            $table->json('context')->nullable();

            $table->timestamp('created_at')->nullable();

            /*
             * ⚠️ Indexed for the two questions the screen actually asks — "what
             * broke recently" and "what happened in this module" — both of
             * which read newest-first, hence the descending date in each.
             */
            $table->index(['level', 'created_at']);
            $table->index(['module', 'created_at']);
            $table->index(['event', 'created_at']);
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('system_logs');
    }
};
