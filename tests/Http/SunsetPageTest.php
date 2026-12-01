<?php

declare(strict_types=1);

use App\Models\User;

afterEach(function (): void {
    app()->detectEnvironment(fn (): string => 'testing');
});

it('shows the shutdown page for guests on every web path', function (): void {
    app()->detectEnvironment(fn (): string => 'production');

    foreach (['/', '/about', '/@someone', '/an-old-link', '/anything/nested'] as $path) {
        $this->get($path)
            ->assertOk()
            ->assertViewIs('sunset')
            ->assertSee('Pinkary has shut down');
    }
});

it('shows the shutdown page to signed-in users', function (): void {
    app()->detectEnvironment(fn (): string => 'production');

    $this->actingAs(User::factory()->create())
        ->get('/profile')
        ->assertOk()
        ->assertViewIs('sunset');
});

it('keeps the API available', function (): void {
    app()->detectEnvironment(fn (): string => 'production');

    $this->getJson('/api/v1/account/github')
        ->assertUnauthorized();
});

it('leaves non-production web pages unchanged', function (): void {
    $this->get('/about')
        ->assertOk()
        ->assertViewIs('about');
});
