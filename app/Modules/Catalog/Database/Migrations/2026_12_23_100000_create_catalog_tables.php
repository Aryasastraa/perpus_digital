<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * The catalogue. A `book` is a title; a `book_item` is one physical copy of it,
 * which is what gets lent out. E-books are titles too: their files are attached
 * later, so a title may have no copy at all.
 *
 * Master lists are restricted on delete: a list entry still in use cannot be
 * removed from under the records that point at it.
 */
return new class extends Migration
{
    /** @var list<string> Lists that are nothing but a unique name. */
    private const MASTERS = [
        'authors',
        'publishers',
        'subjects',
        'collection_types',
        'locations',
        'material_types',
    ];

    public function up(): void
    {
        foreach (self::MASTERS as $master) {
            Schema::create($master, function (Blueprint $table): void {
                $table->id();
                $table->string('name', 150)->unique();
                $table->timestamps();
            });
        }

        Schema::create('books', function (Blueprint $table): void {
            $table->id();
            $table->string('title', 500)->index();
            $table->string('isbn', 32)->nullable()->index();
            $table->string('edition', 50)->nullable();
            $table->foreignId('publisher_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('material_type_id')->nullable()->constrained()->restrictOnDelete();
            $table->unsignedSmallInteger('publish_year')->nullable();
            $table->string('publish_place', 100)->nullable();
            $table->string('language', 5)->default('id');
            $table->string('classification', 40)->nullable();
            $table->string('call_number', 50)->nullable();
            $table->string('collation', 100)->nullable();
            $table->text('description')->nullable();

            // Whether the public catalogue lists this title.
            $table->boolean('is_public')->default(true);

            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('author_book', function (Blueprint $table): void {
            $table->foreignId('book_id')->constrained()->cascadeOnDelete();
            $table->foreignId('author_id')->constrained()->restrictOnDelete();

            // Order matters: the first author is the one a citation leads with.
            $table->unsignedSmallInteger('position')->default(0);
            $table->primary(['book_id', 'author_id']);
        });

        Schema::create('book_subject', function (Blueprint $table): void {
            $table->foreignId('book_id')->constrained()->cascadeOnDelete();
            $table->foreignId('subject_id')->constrained()->restrictOnDelete();
            $table->primary(['book_id', 'subject_id']);
        });

        Schema::create('book_items', function (Blueprint $table): void {
            $table->id();

            // Restrict: a title with copies on the shelf cannot be deleted.
            $table->foreignId('book_id')->constrained()->restrictOnDelete();

            // What the barcode on the copy says.
            $table->string('item_code', 50)->unique();

            $table->string('inventory_code', 100)->nullable();
            $table->foreignId('collection_type_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('location_id')->nullable()->constrained()->restrictOnDelete();
            $table->string('status', 20)->default('available');
            $table->date('acquired_at')->nullable();
            $table->unsignedBigInteger('price')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('book_items');
        Schema::dropIfExists('book_subject');
        Schema::dropIfExists('author_book');
        Schema::dropIfExists('books');

        foreach (self::MASTERS as $master) {
            Schema::dropIfExists($master);
        }
    }
};
