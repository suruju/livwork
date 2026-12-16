<?php

namespace Tests\Feature;

use App\Enums\AccommodationReservationStatus;
use App\Models\AccommodationReservation;
use App\Models\Property;
use App\Models\PropertyImage;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class PublicPropertyBoardTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_guest_can_view_only_published_properties(): void
    {
        $published = Property::factory()->published()->create(['title' => 'Visible student room']);
        Property::factory()->create(['title' => 'Hidden draft room']);
        Property::factory()->closed()->create(['title' => 'Hidden closed room']);

        $this->get(route('housing.index'))
            ->assertOk()
            ->assertSee('Find a room that feels like home')
            ->assertSee($published->title)
            ->assertDontSee('Hidden draft room')
            ->assertDontSee('Hidden closed room');
    }

    public function test_guest_can_view_a_published_property(): void
    {
        $property = Property::factory()->published()->create([
            'title' => 'Bright room near the train station',
            'summary' => 'A quiet private room with fast links to campus.',
        ]);
        $property->load('hostProfile.user');

        $this->get(route('housing.show', $property))
            ->assertOk()
            ->assertSee('Bright room near the train station')
            ->assertSee('A quiet private room with fast links to campus.')
            ->assertSee($property->hostProfile->user->name);
    }

    public function test_draft_property_is_not_publicly_visible(): void
    {
        $property = Property::factory()->create();

        $this->get(route('housing.show', $property))->assertNotFound();
    }

    public function test_closed_property_is_not_publicly_visible(): void
    {
        $property = Property::factory()->closed()->create();

        $this->get(route('housing.show', $property))->assertNotFound();
    }

    public function test_housing_board_can_filter_by_search_city_type_room_and_rent(): void
    {
        Property::factory()->published()->create([
            'title' => 'Manchester student room',
            'city' => 'Manchester',
            'property_type' => 'apartment',
            'room_type' => 'private_room',
            'monthly_rent' => 600,
        ]);

        Property::factory()->published()->create([
            'title' => 'London shared student house',
            'city' => 'London',
            'property_type' => 'house',
            'room_type' => 'shared_room',
            'monthly_rent' => 1200,
        ]);

        $this->get(route('housing.index', [
            'q' => 'student',
            'city' => 'Manchester',
            'property_type' => 'apartment',
            'room_type' => 'private_room',
            'max_rent' => 700,
        ]))
            ->assertOk()
            ->assertSee('Manchester student room')
            ->assertDontSee('London shared student house');
    }

    public function test_housing_board_can_filter_by_city(): void
    {
        Property::factory()->published()->create([
            'title' => 'Leeds city room',
            'city' => 'Leeds',
        ]);

        Property::factory()->published()->create([
            'title' => 'Bristol city room',
            'city' => 'Bristol',
        ]);

        $this->get(route('housing.index', ['city' => 'Leeds']))
            ->assertOk()
            ->assertSee('Leeds city room')
            ->assertDontSee('Bristol city room');
    }

    public function test_property_with_two_photos_shows_gallery_and_photo_count(): void
    {
        $property = Property::factory()->published()->create(['title' => 'Two photo home']);
        $first = PropertyImage::factory()->for($property)->create([
            'path' => 'property-images/'.$property->id.'/one.jpg',
            'sort_order' => 1,
        ]);
        $second = PropertyImage::factory()->for($property)->create([
            'path' => 'property-images/'.$property->id.'/two.jpg',
            'sort_order' => 2,
        ]);

        $this->get(route('housing.show', $property))
            ->assertOk()
            ->assertSee('2 photos')
            ->assertSee($first->url, false)
            ->assertSee($second->url, false);
    }

    public function test_property_with_four_photos_shows_all_images_without_gap(): void
    {
        $property = Property::factory()->published()->create(['title' => 'Four photo home']);

        $images = collect(range(1, 4))->map(fn (int $order): PropertyImage => PropertyImage::factory()->for($property)->create([
            'path' => 'property-images/'.$property->id.'/photo-'.$order.'.jpg',
            'sort_order' => $order,
        ]));

        $response = $this->get(route('housing.show', $property));

        $response->assertOk()->assertSee('4 photos');

        foreach ($images as $image) {
            $response->assertSee($image->url, false);
        }

        // The 4th thumbnail spans both right-hand columns (no empty cell).
        $response->assertSee('col-span-2 sm:col-span-2', false);
    }

    public function test_property_with_many_photos_shows_more_photos_overlay(): void
    {
        $property = Property::factory()->published()->create(['title' => 'Many photo home']);

        foreach (range(1, 7) as $order) {
            PropertyImage::factory()->for($property)->create([
                'path' => 'property-images/'.$property->id.'/photo-'.$order.'.jpg',
                'sort_order' => $order,
            ]);
        }

        $this->get(route('housing.show', $property))
            ->assertOk()
            ->assertSee('7 photos')
            ->assertSee('+2')
            ->assertSee('More photos');
    }

    public function test_confirmed_reservation_shows_prominent_reserved_badge_on_board_and_detail(): void
    {
        $property = Property::factory()->published()->create([
            'title' => 'Reserved sunny room',
            'available_rooms' => 1,
        ]);
        AccommodationReservation::factory()
            ->for($property)
            ->confirmed()
            ->create();

        $this->get(route('housing.index'))
            ->assertOk()
            ->assertSee('Reserved sunny room')
            ->assertSee('Reserved')
            ->assertSee('bg-rose-600', false);

        $this->get(route('housing.show', $property))
            ->assertOk()
            ->assertSee('Reserved')
            ->assertSee('bg-rose-600', false)
            ->assertDontSee('Reserve this home')
            ->assertDontSee('Enquire about this room')
            ->assertDontSee('About your host')
            ->assertDontSee('View on Google Maps');
    }

    public function test_pending_reservation_does_not_show_reserved_badge(): void
    {
        $property = Property::factory()->published()->create([
            'title' => 'Pending only room',
            'available_rooms' => 1,
        ]);
        AccommodationReservation::factory()
            ->for($property)
            ->create(['status' => AccommodationReservationStatus::Pending]);

        $this->get(route('housing.index'))
            ->assertOk()
            ->assertSee('Pending only room')
            ->assertDontSee('Reserved');

        $this->get(route('housing.show', $property))
            ->assertOk()
            ->assertDontSee('Reserved');
    }

    public function test_property_page_escapes_user_supplied_content(): void
    {
        $property = Property::factory()->published()->create([
            'summary' => '<script>alert(1)</script>',
            'description' => '<script>alert(2)</script>',
        ]);

        $this->get(route('housing.show', $property))
            ->assertOk()
            ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false)
            ->assertSee('&lt;script&gt;alert(2)&lt;/script&gt;', false)
            ->assertDontSee('<script>alert(1)</script>', false)
            ->assertDontSee('<script>alert(2)</script>', false);
    }
}
