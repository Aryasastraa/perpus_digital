<?php

declare(strict_types=1);

use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

it('opens the guide page for a user holding no permissions', function (): void {
    $this->actingAs(User::factory()->create())
        ->get('/guide')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('guide/index'));
});

it('keeps the guide away from guests', function (): void {
    $this->get('/guide')->assertRedirect('/login');
});

it('shares whether the welcome tour has been seen', function (): void {
    $this->actingAs(User::factory()->create()->fresh())
        ->get('/guide')
        ->assertInertia(fn (Assert $page) => $page->where('auth.user.guide_seen_at', null));
});

it('marks the welcome tour seen', function (): void {
    $user = User::factory()->create();

    $this->actingAs($user)->post('/guide/seen')->assertRedirect();

    expect($user->fresh()->guide_seen_at)->not->toBeNull();
});

/*
 * ⚠️ Replaying the tour from the header must not move the date — it records
 * when the user was first shown around.
 */
it('does not move the date when the tour is seen again', function (): void {
    $user = User::factory()->create();
    $user->forceFill(['guide_seen_at' => now()->subWeek()])->save();
    $first = $user->fresh()->guide_seen_at;

    $this->actingAs($user)->post('/guide/seen');

    expect($user->fresh()->guide_seen_at->equalTo($first))->toBeTrue();
});
