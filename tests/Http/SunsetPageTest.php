<?php

declare(strict_types=1);

use App\Models\User;

afterEach(function (): void {
    config(['app.env' => 'testing']);
});

it('shows the shutdown page for guests on every web path', function (): void {
    config(['app.env' => 'production']);

    foreach (['/', '/about', '/@someone', '/an-old-link', '/anything/nested'] as $path) {
        $this->get($path)
            ->assertOk()
            ->assertViewIs('sunset')
            ->assertSee('Pinkary has shut down');
    }
});

it('shows the shutdown page to signed-in users', function (): void {
    config(['app.env' => 'production']);

    $this->actingAs(User::factory()->create())
        ->get('/profile')
        ->assertOk()
        ->assertViewIs('sunset');
});

it('returns 410 when the production API is requested', function (): void {
    config(['app.env' => 'production']);

    $this->getJson('/api/v1/account/github')
        ->assertGone()
        ->assertExactJson(['message' => 'Pinkary has shut down.']);
});

it('keeps the API available outside production', function (): void {
    $this->getJson('/api/v1/account/github')
        ->assertUnauthorized();
});

it('leaves non-production web pages unchanged', function (): void {
    $this->get('/about')
        ->assertOk()
        ->assertViewIs('about');
});

it('shows the shutdown page at the non-production preview path', function (): void {
    $this->get('/__sunset-preview')
        ->assertOk()
        ->assertViewIs('sunset');
});

it('shows the infrastructure timeline starting December 7, 2026', function (): void {
    $this->travelTo('2026-12-06 23:59:59');

    $this->get('/__sunset-preview')
        ->assertDontSee('This page is planned to stay online through December 2026.');

    $this->travelTo('2026-12-07 00:00:00');

    $this->get('/__sunset-preview')
        ->assertSee('This page is planned to stay online through December 2026.')
        ->assertSee('removal on January 1, 2027.');
});
