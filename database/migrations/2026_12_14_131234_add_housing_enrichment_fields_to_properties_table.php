<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('properties', function (Blueprint $table) {
            // Accommodation category + precise location (private by default).
            $table->string('accommodation_category', 40)->nullable()->after('room_type');
            $table->string('address_line', 190)->nullable();
            $table->string('postal_code', 20)->nullable();
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->boolean('address_public')->default(false);

            // Optional pricing (whole major units in the property currency,
            // matching monthly_rent/deposit; never floating point).
            $table->unsignedInteger('weekly_rent')->nullable();
            $table->unsignedInteger('daily_rent')->nullable();
            $table->unsignedInteger('utilities_amount')->nullable();
            $table->unsignedInteger('internet_amount')->nullable();
            $table->unsignedInteger('cleaning_amount')->nullable();
            $table->unsignedInteger('other_fees_amount')->nullable();
            $table->string('other_fees_label', 80)->nullable();
            $table->unsignedSmallInteger('internet_speed_mbps')->nullable();

            // Room and occupancy details.
            $table->unsignedTinyInteger('available_rooms')->nullable();
            $table->unsignedTinyInteger('current_residents')->nullable();
            $table->unsignedTinyInteger('people_sharing_room')->nullable();
            $table->string('bathroom_arrangement', 20)->nullable();
            $table->string('kitchen_arrangement', 20)->nullable();
            $table->string('entrance_arrangement', 20)->nullable();
            $table->string('furnishing_status', 30)->nullable();
            $table->string('bed_type', 80)->nullable();
            $table->boolean('has_storage')->nullable();

            // Availability and reservation windows.
            $table->date('available_until')->nullable();
            $table->unsignedTinyInteger('maximum_stay_months')->nullable();
            $table->boolean('advance_booking_allowed')->default(false);
            $table->unsignedTinyInteger('max_advance_booking_months')->nullable();

            // Shared living arrangements and structured house policies.
            $table->boolean('owner_lives_on_property')->nullable();
            $table->boolean('shared_living_room')->nullable();
            $table->string('cleaning_responsibility', 30)->nullable();
            $table->string('cleaning_frequency', 30)->nullable();
            $table->string('guest_policy', 30)->nullable();
            $table->string('overnight_guest_policy', 30)->nullable();
            $table->string('smoking_policy', 30)->nullable();
            $table->string('pet_policy', 30)->nullable();
            $table->string('alcohol_policy', 30)->nullable();
            $table->string('quiet_hours', 80)->nullable();

            // Owner-declared safety and accessibility features.
            $table->json('safety_features')->nullable();
            $table->boolean('emergency_contact_available')->nullable();

            // Reservation and protection settings. No "protected" badge is
            // stored: eligibility is determined by the platform, never the
            // owner.
            $table->boolean('accepts_reservations')->default(false);
            $table->unsignedTinyInteger('max_advance_reservation_months')->nullable();
            $table->string('cancellation_policy', 30)->nullable();
            $table->time('check_in_time')->nullable();
            $table->time('latest_check_in_time')->nullable();
            $table->time('check_out_time')->nullable();
            $table->string('key_collection_arrangement', 190)->nullable();
            $table->boolean('manager_available_on_arrival')->nullable();
            $table->string('arrival_communication_preference', 190)->nullable();
            $table->timestamp('protection_agreement_accepted_at')->nullable();

            // Review workflow (existing published listings are grandfathered:
            // they keep status=published and simply have no review stamps).
            $table->timestamp('submitted_at')->nullable();
            $table->foreignId('reviewed_by')->nullable()->after('submitted_at')->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->text('review_reason')->nullable();

            $table->index(['status', 'submitted_at']);
        });

        $this->backfillAccommodationCategories();
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('properties', function (Blueprint $table) {
            $table->dropForeign(['reviewed_by']);
            $table->dropIndex(['properties_status_submitted_at_index']);

            $table->dropColumn([
                'accommodation_category',
                'address_line',
                'postal_code',
                'latitude',
                'longitude',
                'address_public',
                'weekly_rent',
                'daily_rent',
                'utilities_amount',
                'internet_amount',
                'cleaning_amount',
                'other_fees_amount',
                'other_fees_label',
                'internet_speed_mbps',
                'available_rooms',
                'current_residents',
                'people_sharing_room',
                'bathroom_arrangement',
                'kitchen_arrangement',
                'entrance_arrangement',
                'furnishing_status',
                'bed_type',
                'has_storage',
                'available_until',
                'maximum_stay_months',
                'advance_booking_allowed',
                'max_advance_booking_months',
                'owner_lives_on_property',
                'shared_living_room',
                'cleaning_responsibility',
                'cleaning_frequency',
                'guest_policy',
                'overnight_guest_policy',
                'smoking_policy',
                'pet_policy',
                'alcohol_policy',
                'quiet_hours',
                'safety_features',
                'emergency_contact_available',
                'accepts_reservations',
                'max_advance_reservation_months',
                'cancellation_policy',
                'check_in_time',
                'latest_check_in_time',
                'check_out_time',
                'key_collection_arrangement',
                'manager_available_on_arrival',
                'arrival_communication_preference',
                'protection_agreement_accepted_at',
                'submitted_at',
                'reviewed_by',
                'reviewed_at',
                'review_reason',
            ]);
        });
    }

    private function backfillAccommodationCategories(): void
    {
        DB::table('properties')
            ->select(['id', 'property_type', 'room_type'])
            ->orderBy('id')
            ->chunkById(200, function ($rows): void {
                foreach ($rows as $row) {
                    $category = match (true) {
                        $row->room_type === 'entire_place' && $row->property_type === 'apartment' => 'entire_apartment',
                        $row->room_type === 'entire_place' && $row->property_type === 'studio' => 'private_studio',
                        $row->room_type === 'shared_room' => 'shared_bedroom',
                        $row->property_type === 'shared_house' => 'shared_house',
                        $row->property_type === 'studio' => 'private_studio',
                        $row->room_type === 'private_room' => 'private_room_shared_property',
                        default => 'other',
                    };

                    DB::table('properties')
                        ->where('id', $row->id)
                        ->update(['accommodation_category' => $category]);
                }
            });
    }
};
