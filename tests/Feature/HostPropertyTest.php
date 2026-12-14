<?php

namespace Tests\Feature;

use App\Enums\PropertyStatus;
use App\Models\HostProfile;
use App\Models\Property;
use App\Models\PropertyImage;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class HostPropertyTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_verified_host_can_view_listings_and_the_create_form(): void
    {
        $host = $this->host();
        $property = $this->propertyFor($host, ['title' => 'My visible listing']);
        $this->propertyFor(User::factory()->student()->verifiedHost()->create(), ['title' => 'Another host listing']);

        $this->actingAs($host)
            ->get(route('host.properties.index'))
            ->assertOk()
            ->assertSee('Your housing listings')
            ->assertSee($property->title)
            ->assertDontSee('Another host listing');

        $this->actingAs($host)
            ->get(route('host.properties.create'))
            ->assertOk()
            ->assertSee('Add a property')
            ->assertSee('Amenities and house rules');
    }

    public function test_host_listings_actions_are_icon_buttons_with_labels(): void
    {
        $host = $this->host();
        $this->propertyFor($host, ['title' => 'Published room', 'status' => PropertyStatus::Published]);
        $this->propertyFor($host, ['title' => 'Draft room', 'status' => PropertyStatus::Draft]);

        $this->actingAs($host)
            ->get(route('host.properties.index'))
            ->assertOk()
            ->assertSee('aria-label="'.__('View').'"', false)
            ->assertSee('aria-label="'.__('Edit').'"', false)
            ->assertSee('aria-label="'.__('Close').'"', false)
            ->assertSee('aria-label="'.__('Publish').'"', false)
            ->assertSee('aria-label="'.__('Delete').'"', false);
    }

    public function test_verified_host_can_create_a_draft_property(): void
    {
        $host = $this->host();

        $response = $this->actingAs($host)
            ->post(route('host.properties.store'), $this->propertyPayload());

        $property = Property::query()->firstOrFail();

        $response->assertRedirect(route('host.properties.edit', $property));
        $response->assertSessionHas('status', 'Property saved as a draft.');

        $this->assertSame(PropertyStatus::Draft, $property->status);
        $this->assertSame('sunny-room-near-campus', $property->slug);
        $this->assertSame(['wifi', 'desk'], $property->amenities);
        $this->assertFalse($property->bills_included);
        $this->assertDatabaseHas('properties', [
            'title' => 'Sunny room near campus',
            'status' => 'draft',
        ]);
    }

    public function test_duplicate_property_titles_receive_unique_slugs(): void
    {
        $host = $this->host();

        $this->actingAs($host)->post(route('host.properties.store'), $this->propertyPayload());
        $this->actingAs($host)->post(route('host.properties.store'), $this->propertyPayload());

        $slugs = Property::query()->pluck('slug');

        $this->assertCount(2, $slugs);
        $this->assertNotSame($slugs[0], $slugs[1]);
    }

    public function test_property_validation_rejects_missing_required_fields(): void
    {
        $host = $this->host();

        $response = $this->actingAs($host)
            ->from(route('host.properties.create'))
            ->post(route('host.properties.store'), []);

        $response->assertRedirect(route('host.properties.create'));
        $response->assertSessionHasErrors(['title', 'summary', 'description', 'property_type', 'room_type', 'city', 'country', 'monthly_rent', 'currency', 'available_from', 'minimum_stay_months', 'max_guests']);
        $this->assertDatabaseCount('properties', 0);
    }

    public function test_verified_host_can_update_their_own_property(): void
    {
        $host = $this->host();
        $property = $this->propertyFor($host, ['title' => 'Old title']);

        $this->actingAs($host)
            ->from(route('host.properties.edit', $property))
            ->put(route('host.properties.update', $property), $this->propertyPayload([
                'title' => 'New title',
                'monthly_rent' => 725,
                'bills_included' => 1,
                'amenities' => ['wifi', 'laundry', 'heating'],
            ]))
            ->assertRedirect(route('host.properties.edit', $property))
            ->assertSessionHas('status', 'Property updated.');

        $property->refresh();

        $this->assertSame('New title', $property->title);
        $this->assertSame(725, $property->monthly_rent);
        $this->assertTrue($property->bills_included);
        $this->assertSame(['wifi', 'laundry', 'heating'], $property->amenities);
    }

    public function test_verified_host_cannot_update_another_hosts_property(): void
    {
        $host = $this->host();
        $property = $this->propertyFor(User::factory()->student()->verifiedHost()->create(), ['title' => 'Protected title']);

        $this->actingAs($host)
            ->put(route('host.properties.update', $property), $this->propertyPayload(['title' => 'Hijacked title']))
            ->assertNotFound();

        $this->assertSame('Protected title', $property->fresh()->title);
    }

    public function test_verified_host_can_publish_and_close_a_property(): void
    {
        $host = $this->host();
        $property = $this->propertyFor($host);

        $this->actingAs($host)
            ->patch(route('host.properties.publish', $property))
            ->assertRedirect()
            ->assertSessionHas('status', 'Property published.');

        $property->refresh();

        $this->assertSame(PropertyStatus::Published, $property->status);
        $this->assertNotNull($property->published_at);
        $this->assertNull($property->closed_at);

        $this->actingAs($host)
            ->patch(route('host.properties.close', $property))
            ->assertRedirect()
            ->assertSessionHas('status', 'Property closed.');

        $property->refresh();

        $this->assertSame(PropertyStatus::Closed, $property->status);
        $this->assertNotNull($property->closed_at);
    }

    public function test_verified_host_can_delete_their_own_property_and_photos(): void
    {
        Storage::fake('public');

        $host = $this->host();
        $property = $this->propertyFor($host);
        $image = PropertyImage::factory()->for($property)->create([
            'path' => 'property-images/'.$property->id.'/cover.jpg',
            'sort_order' => 1,
        ]);
        Storage::disk('public')->put($image->path, 'photo');

        $this->actingAs($host)
            ->delete(route('host.properties.destroy', $property))
            ->assertRedirect(route('host.properties.index'))
            ->assertSessionHas('status', 'Property deleted.');

        $this->assertModelMissing($property);
        $this->assertModelMissing($image);
        Storage::disk('public')->assertMissing($image->path);
    }

    public function test_verified_host_cannot_delete_another_hosts_property(): void
    {
        $host = $this->host();
        $property = $this->propertyFor(User::factory()->student()->verifiedHost()->create());

        $this->actingAs($host)
            ->delete(route('host.properties.destroy', $property))
            ->assertNotFound();

        $this->assertModelExists($property);
    }

    public function test_verified_host_can_create_a_property_with_area_google_maps_link_and_multiple_photos(): void
    {
        Storage::fake('public');

        $host = $this->host();

        $this->actingAs($host)
            ->get(route('host.properties.create'))
            ->assertOk()
            ->assertSee('Area / dimensions')
            ->assertSee('Google Maps link');

        $response = $this->actingAs($host)
            ->post(route('host.properties.store'), $this->propertyPayload([
                'area_dimension' => '15 × 16 ft · 240 sq ft',
                'google_maps_url' => 'https://maps.app.goo.gl/abcXYZ123',
                'photos' => [
                    UploadedFile::fake()->image('room-one.jpg', 1200, 800),
                    UploadedFile::fake()->image('room-two.jpg', 1200, 800),
                ],
            ]));

        $property = Property::query()->firstOrFail();

        $response->assertRedirect(route('host.properties.edit', $property));
        $this->assertSame('15 × 16 ft · 240 sq ft', $property->area_dimension);
        $this->assertSame('https://maps.app.goo.gl/abcXYZ123', $property->google_maps_url);
        $this->assertCount(2, $property->images);
    }

    public function test_google_maps_url_must_be_a_google_maps_link(): void
    {
        $host = $this->host();

        $this->actingAs($host)
            ->from(route('host.properties.create'))
            ->post(route('host.properties.store'), $this->propertyPayload([
                'google_maps_url' => 'https://example.com/not-a-maps-link',
            ]))
            ->assertRedirect(route('host.properties.create'))
            ->assertSessionHasErrors('google_maps_url');

        $this->actingAs($host)
            ->from(route('host.properties.create'))
            ->post(route('host.properties.store'), $this->propertyPayload([
                'google_maps_url' => 'not-a-url',
            ]))
            ->assertRedirect(route('host.properties.create'))
            ->assertSessionHasErrors('google_maps_url');

        $this->assertDatabaseCount('properties', 0);
    }

    public function test_published_property_shows_area_and_google_maps_button_on_public_page(): void
    {
        $host = $this->host();
        $property = $this->propertyFor($host);
        $property->update([
            'status' => PropertyStatus::Published,
            'published_at' => now(),
            'area_dimension' => '15 × 16 ft · 240 sq ft',
            'google_maps_url' => 'https://maps.app.goo.gl/abcXYZ123',
        ]);

        $this->get(route('housing.show', $property))
            ->assertOk()
            ->assertSee('15 × 16 ft · 240 sq ft')
            ->assertSee('View on Google Maps')
            ->assertSee('https://maps.app.goo.gl/abcXYZ123', false);
    }

    public function test_property_without_google_maps_link_shows_no_map_button_on_public_page(): void
    {
        $host = $this->host();
        $property = $this->propertyFor($host, ['area_dimension' => null, 'google_maps_url' => null]);
        $property->update([
            'status' => PropertyStatus::Published,
            'published_at' => now(),
        ]);

        $this->get(route('housing.show', $property))
            ->assertOk()
            ->assertDontSee('View on Google Maps')
            ->assertSee('Area / dimensions');
    }

    public function test_verified_host_can_upload_property_photos(): void
    {
        Storage::fake('public');

        $host = $this->host();
        $property = $this->propertyFor($host);

        $this->actingAs($host)
            ->from(route('host.properties.edit', $property))
            ->post(route('host.properties.photos.store', $property), [
                'photos' => [
                    UploadedFile::fake()->image('room-one.jpg', 1200, 800),
                    UploadedFile::fake()->image('room-two.jpg', 1200, 800),
                ],
            ])
            ->assertRedirect(route('host.properties.edit', $property))
            ->assertSessionHas('status', 'Property photos added.');

        $images = $property->images()->get();

        $this->assertCount(2, $images);
        $this->assertSame([1, 2], $images->pluck('sort_order')->all());
        Storage::disk('public')->assertExists($images->first()->path);
    }

    public function test_property_photos_reject_non_image_files(): void
    {
        Storage::fake('public');

        $host = $this->host();
        $property = $this->propertyFor($host);

        $this->actingAs($host)
            ->from(route('host.properties.edit', $property))
            ->post(route('host.properties.photos.store', $property), [
                'photos' => [UploadedFile::fake()->create('notes.txt', 10, 'text/plain')],
            ])
            ->assertRedirect(route('host.properties.edit', $property))
            ->assertSessionHasErrors('photos.0');

        $this->assertDatabaseCount('property_images', 0);
    }

    public function test_verified_host_can_delete_a_property_photo(): void
    {
        Storage::fake('public');

        $host = $this->host();
        $property = $this->propertyFor($host);
        $image = PropertyImage::factory()->for($property)->create([
            'path' => 'property-images/'.$property->id.'/photo.jpg',
            'sort_order' => 1,
        ]);
        Storage::disk('public')->put($image->path, 'photo');

        $this->actingAs($host)
            ->from(route('host.properties.edit', $property))
            ->delete(route('host.properties.photos.destroy', [$property, $image]))
            ->assertRedirect(route('host.properties.edit', $property))
            ->assertSessionHas('status', 'Property photo removed.');

        $this->assertModelMissing($image);
        Storage::disk('public')->assertMissing($image->path);
    }

    public function test_verified_host_cannot_upload_photos_to_another_hosts_property(): void
    {
        Storage::fake('public');

        $host = $this->host();
        $property = $this->propertyFor(User::factory()->student()->verifiedHost()->create());

        $this->actingAs($host)
            ->post(route('host.properties.photos.store', $property), [
                'photos' => [UploadedFile::fake()->image('room.jpg', 1200, 800)],
            ])
            ->assertNotFound();

        $this->assertDatabaseCount('property_images', 0);
    }

    public function test_student_without_host_verification_cannot_manage_properties(): void
    {
        $student = User::factory()->student()->create();

        $this->actingAs($student)
            ->get(route('host.properties.index'))
            ->assertForbidden();
    }

    private function host(): User
    {
        return User::factory()->student()->verifiedHost()->create();
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function propertyFor(User $host, array $attributes = []): Property
    {
        $hostProfile = $host->hostProfile()->first()
            ?? HostProfile::factory()->for($host)->create();

        return Property::factory()->for($hostProfile)->create($attributes);
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function propertyPayload(array $overrides = []): array
    {
        return array_merge([
            'title' => 'Sunny room near campus',
            'summary' => 'A bright room in a friendly shared house close to the bus route.',
            'description' => 'The room is furnished and includes a desk, wardrobe, and plenty of natural light.',
            'property_type' => 'house',
            'room_type' => 'private_room',
            'city' => 'Manchester',
            'country' => 'United Kingdom',
            'address_area' => 'Fallowfield',
            'monthly_rent' => 650,
            'currency' => 'GBP',
            'bills_included' => 0,
            'deposit' => 300,
            'available_from' => '2027-01-15',
            'minimum_stay_months' => 3,
            'bedrooms' => 3,
            'bathrooms' => 2,
            'max_guests' => 1,
            'amenities' => ['wifi', 'desk'],
            'house_rules' => 'No smoking indoors. Quiet after 10pm.',
        ], $overrides);
    }
}
