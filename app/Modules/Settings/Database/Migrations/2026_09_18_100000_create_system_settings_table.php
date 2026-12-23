<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The single values a config file used to hold: one row per setting.
 *
 * ⚠️ **A key/value table, not a column per setting.** The catalogues earned
 * tables of their own because each row is a thing with fields; these are single
 * numbers and words that share nothing but the fact that somebody may want to
 * change them. A column each would mean a migration every time one is added,
 * which is the deploy this table exists to avoid.
 *
 * ⚠️ **`value` is text and the reader casts it.** A typed column per kind would
 * be four nullable columns with three empty on every row, and the caller knows
 * what it asked for — `SystemSettings::integer()` is where the cast lives, so a
 * malformed row falls back to the default rather than reaching the app as a
 * string where a number was expected.
 *
 * ⚠️ **Nothing is seeded.** An absent row means "use the code's default", which
 * is what makes this table safe to add: every caller already passes a fallback,
 * and a fresh install behaves exactly as it did before this migration ran.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('system_settings', function (Blueprint $table): void {
            $table->id();

            // ⚠️ Unique: two rows for one key is a setting with two answers,
            // and which one wins would depend on insertion order.
            $table->string('key', 191)->unique();

            $table->text('value')->nullable();

            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('system_settings');
    }
};
