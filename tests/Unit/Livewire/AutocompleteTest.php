<?php

declare(strict_types=1);

use App\Livewire\Autocomplete;
use App\Services\Autocomplete as AutocompleteService;
use App\Services\Autocomplete\Result;
use App\Services\Autocomplete\Types\Mentions;
use Illuminate\Support\Collection;
use Livewire\Livewire;

test('component can be rendered', function (): void {
    Livewire::test(Autocomplete::class)->assertStatus(200);
});

test('the render method returns the correct view', function (): void {
    $view = Livewire::test(Autocomplete::class)->instance()->render();

    expect($view->name())->toBe('livewire.autocomplete');
});

test('autocompleteTypes computed property returns correct data', function (): void {
    $result = Livewire::test(Autocomplete::class)->instance()->autocompleteTypes;
    $expected = collect(AutocompleteService::types())
        ->map(fn (string $type) => (new $type)->toArray())
        ->all();

    expect($result)->toBe($expected);
});

test('setAutocompleteSearchParams sets matchedTypes and query when not empty', function (): void {
    $component = Livewire::test(Autocomplete::class);
    $component->call('setAutocompleteSearchParams', ['mentions'], 'username');

    $component->assertSet('matchedTypes', ['mentions'])
        ->assertSet('query', 'username');
});

test('setAutocompleteSearchParams does not set values when matchedTypes is empty', function (): void {
    $component = Livewire::test(Autocomplete::class);

    $component->call('setAutocompleteSearchParams', [], 'username');

    $component->assertSet('matchedTypes', [])
        ->assertSet('query', '');
});

test('setAutocompleteSearchParams resets values when matchedTypes is empty', function (): void {
    $component = Livewire::test(Autocomplete::class);

    $component->set('matchedTypes', ['mentions']);
    $component->set('query', 'user');

    $component->call('setAutocompleteSearchParams', [], 'bazz');

    $component->assertSet('matchedTypes', [])
        ->assertSet('query', '');
});

test('setAutocompleteSearchParams only uses matchedTypes that exist as an Autocomplete Type alias', function (): void {
    $component = Livewire::test(Autocomplete::class);

    $component->call('setAutocompleteSearchParams', ['mentions', 'foobar'], 'username');

    $component->assertSet('matchedTypes', ['mentions']) // note 'foobar' is missing
        ->assertSet('query', 'username');
});

test('autocompleteResults computed property returns correct data', function (): void {
    $user = App\Models\User::factory()->create(['username' => 'bazz']);
    App\Models\User::factory()->create(['username' => 'fellow']);

    $component = Livewire::test(Autocomplete::class);
    $component->set('matchedTypes', ['mentions']);
    $component->set('query', 'baz');

    /** @var Collection $result */
    $result = $component->instance()->autocompleteResults;

    expect($result)->toBeInstanceOf(Collection::class)
        ->and($result->count())->toBe(1)
        ->and($result->first())->toBeInstanceOf(Result::class)
        ->and($result->first()->id)->toBe($user->id);
});

test('autocomplete renders all matching mention results', function (): void {
    App\Models\User::factory()->create([
        'username' => 'maria',
        'name' => 'Maria',
        'email_verified_at' => now(),
    ]);
    App\Models\User::factory()->create([
        'username' => 'matt',
        'name' => 'Matt',
        'email_verified_at' => now(),
    ]);

    $component = Livewire::test(Autocomplete::class);
    $component->set('matchedTypes', ['mentions']);
    $component->set('query', 'ma');

    $component->assertSeeInOrder(['Maria', 'Matt']);
});

test('mention search excludes users blocked by or blocking the search user', function (): void {
    $searchUser = App\Models\User::factory()->create(['username' => 'mention-search-user']);
    $blockedUser = App\Models\User::factory()->create(['username' => 'mention-blocked-user']);
    $blockingUser = App\Models\User::factory()->create(['username' => 'mention-blocking-user']);
    $visibleUser = App\Models\User::factory()->create(['username' => 'mention-visible-user']);

    $searchUser->blocks()->attach($blockedUser);
    $blockingUser->blocks()->attach($searchUser);

    $results = (new Mentions)->search('mention-', $searchUser->id);

    expect($results->pluck('id')->all())->toBe([$visibleUser->id]);
});

test('autocompleteResults returns empty collection when no matched types are set', function (): void {
    $component = Livewire::test(Autocomplete::class);

    $component->set('matchedTypes', []);
    $component->set('query', 'username');

    /** @var Collection $result */
    $result = $component->instance()->autocompleteResults;

    expect($result)->toBeInstanceOf(Collection::class)
        ->and($result->isEmpty())->toBeTrue();
});

test('autocompleteResults ignores unknown types', function (): void {
    $component = Livewire::test(Autocomplete::class);

    $component->set('matchedTypes', ['invalid_type']);
    $component->set('query', 'username');

    /** @var Collection $result */
    $result = $component->instance()->autocompleteResults;

    expect($result)->toBeInstanceOf(Collection::class)
        ->and($result->isEmpty())->toBeTrue();
});

test('autocompleteResults ignores non-string types', function (): void {
    $component = Livewire::test(Autocomplete::class);

    // @phpstan-ignore-next-line
    $component->set('matchedTypes', [1]);
    $component->set('query', 'username');

    /** @var Collection $result */
    $result = $component->instance()->autocompleteResults;

    expect($result)->toBeInstanceOf(Collection::class)
        ->and($result->isEmpty())->toBeTrue();
});

test('setAutocompleteSearchParams ignores nested array types', function (): void {
    $component = Livewire::test(Autocomplete::class);

    $component->call('setAutocompleteSearchParams', [['mentions'], 'mentions'], 'username');

    $component->assertSet('matchedTypes', ['mentions'])
        ->assertSet('query', 'username');
});

test('autocompleteResults ignores nested array types', function (): void {
    $component = Livewire::test(Autocomplete::class);

    // @phpstan-ignore-next-line
    $component->set('matchedTypes', [['mentions']]);
    $component->set('query', 'username');

    /** @var Collection $result */
    $result = $component->instance()->autocompleteResults;

    expect($result)->toBeInstanceOf(Collection::class)
        ->and($result->isEmpty())->toBeTrue();
});

test('autocompleteResults ignores unknown types but keeps valid ones', function (): void {
    $user = App\Models\User::factory()->create(['username' => 'bazz']);

    $component = Livewire::test(Autocomplete::class);
    $component->set('matchedTypes', ['mentions', 'invalid_type']);
    $component->set('query', 'baz');

    /** @var Collection $result */
    $result = $component->instance()->autocompleteResults;

    expect($result)->toBeInstanceOf(Collection::class)
        ->and($result->count())->toBe(1)
        ->and($result->first()->id)->toBe($user->id);
});

test('component properties are initialized correctly', function (): void {
    $component = Livewire::test(Autocomplete::class);

    expect($component->instance()->matchedTypes)->toBe([])
        ->and($component->instance()->query)->toBe('');
});
