<?php

use App\Filament\Resources\Spaces\Pages\CreateSpace;
use App\Filament\Resources\Spaces\Pages\EditSpace;
use App\Filament\Resources\Spaces\Pages\ListSpaces;
use App\Models\Amenity;
use App\Models\Booking;
use App\Models\Space;
use App\Models\User;
use Filament\Actions\Testing\TestAction;
use Livewire\Livewire;

beforeEach(function () {
    $this->actingAs(User::factory()->admin()->create());
});

it('lists spaces, including inactive ones', function () {
    $spaces = Space::factory()->count(2)->create()->push(Space::factory()->inactive()->create());

    Livewire::test(ListSpaces::class)->assertCanSeeTableRecords($spaces);
});

it('creates a space with the hourly rate entered in dollars', function () {
    $amenities = Amenity::factory()->count(2)->create();

    Livewire::test(CreateSpace::class)
        ->fillForm([
            'name' => 'Garden Room',
            'slug' => 'garden-room',
            'description' => 'A quiet room overlooking the courtyard.',
            'capacity' => 8,
            'hourly_rate_cents' => '42.50',
            'opens_at' => '09:00',
            'closes_at' => '17:00',
            'is_active' => true,
            'amenities' => $amenities->modelKeys(),
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $space = Space::where('slug', 'garden-room')->sole();

    expect($space->hourly_rate_cents)->toBe(4250)
        ->and($space->amenities)->toHaveCount(2)
        ->and(substr($space->opens_at, 0, 5))->toBe('09:00');
});

it('suggests a slug from the name of a new space', function () {
    Livewire::test(CreateSpace::class)
        ->fillForm(['name' => 'Rooftop Terrace'])
        ->assertFormSet(['slug' => 'rooftop-terrace']);
});

it('shows the stored rate in dollars when editing', function () {
    $space = Space::factory()->create(['hourly_rate_cents' => 4500]);

    Livewire::test(EditSpace::class, ['record' => $space->getRouteKey()])
        ->assertFormSet(['hourly_rate_cents' => '45.00']);
});

it('rejects a duplicate slug and a closing time before opening', function () {
    Space::factory()->create(['slug' => 'taken']);

    Livewire::test(CreateSpace::class)
        ->fillForm([
            'name' => 'Clash',
            'slug' => 'taken',
            'description' => 'x',
            'capacity' => 2,
            'hourly_rate_cents' => '10',
            'opens_at' => '18:00',
            'closes_at' => '09:00',
        ])
        ->call('create')
        ->assertHasFormErrors(['slug' => 'unique', 'closes_at' => 'after']);
});

it('only lets admins delete spaces that have never been booked', function () {
    $booked = Space::factory()->create();
    Booking::factory()->for($booked)->create();
    $unused = Space::factory()->create();

    Livewire::test(ListSpaces::class)
        ->assertActionDisabled(TestAction::make('delete')->table($booked))
        ->assertActionEnabled(TestAction::make('delete')->table($unused))
        ->callAction(TestAction::make('delete')->table($unused));

    expect(Space::find($unused->id))->toBeNull()
        ->and(Space::find($booked->id))->not->toBeNull();
});
