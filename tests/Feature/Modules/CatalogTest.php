<?php

declare(strict_types=1);

use App\Core\Permission\Role;
use App\Core\Permission\SyncPermissions;
use App\Models\User;
use App\Modules\Catalog\Models\Author;
use App\Modules\Catalog\Models\Book;
use App\Modules\Catalog\Models\Location;

beforeEach(function (): void {
    app(SyncPermissions::class)();
});

/**
 * @param  list<string>  $abilities
 */
function librarian(array $abilities = ['view', 'create', 'update', 'delete', 'master']): User
{
    $role = Role::query()->create(['name' => 'role-'.uniqid(), 'guard_name' => 'web']);
    $role->syncPermissions(array_map(fn (string $ability): string => "catalog.{$ability}", $abilities));

    return User::factory()->create()->assignRole($role);
}

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function bookPayload(array $overrides = []): array
{
    return [
        'title' => 'Pemrograman Web',
        'authors' => ['Budi Santoso', 'Ani Lestari'],
        'subjects' => ['Komputer'],
        'publisher' => 'Informatika',
        'language' => 'id',
        'publish_year' => '2024',
        'is_public' => true,
        ...$overrides,
    ];
}

it('keeps the catalogue away from someone without permission', function (): void {
    $this->actingAs(librarian([]))->get('/catalog')->assertForbidden();
});

it('lets a viewer read but not change the catalogue', function (): void {
    $viewer = librarian(['view']);
    $book = Book::query()->create(['title' => 'Buku']);

    $this->actingAs($viewer)->get('/catalog')->assertOk();
    $this->actingAs($viewer)->get("/catalog/{$book->id}")->assertOk();
    $this->actingAs($viewer)->post('/catalog', bookPayload())->assertForbidden();
    $this->actingAs($viewer)->delete("/catalog/{$book->id}")->assertForbidden();
    $this->actingAs($viewer)->post("/catalog/{$book->id}/items", [])->assertForbidden();
    $this->actingAs($viewer)->get('/catalog/master/authors')->assertForbidden();
});

it('renders every catalogue page', function (): void {
    $book = Book::query()->create(['title' => 'Buku']);
    $this->actingAs(librarian());

    foreach ([
        '/catalog' => 'catalog/index',
        '/catalog/create' => 'catalog/create',
        "/catalog/{$book->id}" => 'catalog/show',
        "/catalog/{$book->id}/edit" => 'catalog/edit',
        '/catalog/master/authors' => 'catalog/master',
    ] as $url => $component) {
        $this->get($url)->assertOk()->assertInertia(fn ($page) => $page->component($component));
    }
});

it('saves a title with its authors in order, creating the names on the way', function (): void {
    $this->actingAs(librarian())
        ->post('/catalog', bookPayload(['authors' => ['Budi Santoso', '  ', 'Ani Lestari']]))
        ->assertSessionHasNoErrors()
        ->assertRedirect();

    $book = Book::query()->sole();

    expect($book->authors->pluck('name')->all())->toBe(['Budi Santoso', 'Ani Lestari'])
        ->and($book->subjects->pluck('name')->all())->toBe(['Komputer'])
        ->and($book->publisher?->name)->toBe('Informatika');
});

it('reuses an existing name instead of duplicating it', function (): void {
    Author::query()->create(['name' => 'Budi Santoso']);

    $this->actingAs(librarian())->post('/catalog', bookPayload());

    expect(Author::query()->where('name', 'Budi Santoso')->count())->toBe(1);
});

it('replaces the authors when a title is edited', function (): void {
    $this->actingAs(librarian())->post('/catalog', bookPayload());
    $book = Book::query()->sole();

    $this->put("/catalog/{$book->id}", bookPayload(['authors' => ['Citra'], 'publisher' => '']))
        ->assertSessionHasNoErrors();

    expect($book->fresh()?->authors->pluck('name')->all())->toBe(['Citra'])
        ->and($book->fresh()?->publisher_id)->toBeNull();
});

it('refuses a title without a name', function (): void {
    $this->actingAs(librarian())
        ->post('/catalog', bookPayload(['title' => '']))
        ->assertSessionHasErrors('title');
});

it('finds a title by its author or by the code on a copy', function (): void {
    $this->actingAs(librarian())->post('/catalog', bookPayload());
    Book::query()->sole()->items()->create(['item_code' => 'B00001', 'status' => 'available']);
    Book::query()->create(['title' => 'Lain']);

    foreach (['Lestari', 'B00001'] as $search) {
        $this->get("/catalog?search={$search}")->assertInertia(fn ($page) => $page
            ->has('books.data', 1)
            ->where('books.data.0.title', 'Pemrograman Web')
            ->where('books.data.0.items_count', 1)
            ->where('books.data.0.available_items_count', 1));
    }
});

it('adds copies and refuses a code already in use', function (): void {
    $book = Book::query()->create(['title' => 'Buku']);
    $copy = ['item_code' => 'B00001', 'status' => 'available'];

    $this->actingAs(librarian())
        ->post("/catalog/{$book->id}/items", $copy)
        ->assertSessionHasNoErrors();

    $this->post("/catalog/{$book->id}/items", $copy)->assertSessionHasErrors('item_code');

    // Saving a copy without changing its code is not a clash with itself.
    $item = $book->items()->sole();
    $this->put("/catalog/{$book->id}/items/{$item->id}", [...$copy, 'status' => 'repair'])
        ->assertSessionHasNoErrors();

    expect($item->fresh()?->status->value)->toBe('repair');
});

it('does not reach a copy through another title', function (): void {
    $owner = Book::query()->create(['title' => 'Pemilik']);
    $other = Book::query()->create(['title' => 'Lain']);
    $item = $owner->items()->create(['item_code' => 'B00001']);

    $this->actingAs(librarian())
        ->delete("/catalog/{$other->id}/items/{$item->id}")
        ->assertNotFound();

    expect($item->fresh())->not->toBeNull();
});

it('will not delete a title that still has copies', function (): void {
    $book = Book::query()->create(['title' => 'Buku']);
    $item = $book->items()->create(['item_code' => 'B00001']);
    $this->actingAs(librarian());

    $this->delete("/catalog/{$book->id}")->assertSessionHasErrors('book');
    expect($book->fresh())->not->toBeNull();

    $this->delete("/catalog/{$book->id}/items/{$item->id}");
    $this->delete("/catalog/{$book->id}")->assertSessionHasNoErrors();
    expect($book->fresh())->toBeNull();
});

it('manages a master list and protects an entry that is in use', function (): void {
    $this->actingAs(librarian(['master']));

    $this->post('/catalog/master/locations', ['name' => 'Rak A'])->assertSessionHasNoErrors();
    $this->post('/catalog/master/locations', ['name' => 'Rak A'])->assertSessionHasErrors('name');

    $location = Location::query()->sole();
    $this->put("/catalog/master/locations/{$location->id}", ['name' => 'Rak B'])
        ->assertSessionHasNoErrors();

    $item = Book::query()->create(['title' => 'Buku'])
        ->items()->create(['item_code' => 'B00001', 'location_id' => $location->id]);

    $this->delete("/catalog/master/locations/{$location->id}")->assertSessionHasErrors('master');

    $item->delete();
    $this->delete("/catalog/master/locations/{$location->id}")->assertSessionHasNoErrors();
    expect(Location::query()->count())->toBe(0);
});

it('has a working screen for every master list', function (): void {
    $this->actingAs(librarian(['master']));

    foreach (['authors', 'publishers', 'subjects', 'collection-types', 'locations', 'material-types'] as $type) {
        $this->post("/catalog/master/{$type}", ['name' => 'Contoh'])->assertSessionHasNoErrors();
        $this->get("/catalog/master/{$type}")->assertInertia(fn ($page) => $page
            ->where('records.data.0.name', 'Contoh')
            ->where('records.data.0.usage_count', 0));
    }

    $this->get('/catalog/master/unknown')->assertNotFound();
});
