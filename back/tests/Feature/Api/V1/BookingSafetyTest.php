<?php

namespace Tests\Feature\Api\V1;

use App\Models\Tour;
use App\Models\Inquiry;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class BookingSafetyTest extends TestCase
{
    use RefreshDatabase;

    private function tour(array $extra = []): Tour
    {
        return Tour::create($extra + [
            "title" => "Booking QA",
            "short_description" => "Test",
            "full_description" => "Test",
            "duration_days" => "1",
            "price" => 400,
            "price_type" => "person",
            "vehicle_type" => "Седан",
            "is_active" => true,
        ]);
    }

    private function payload(Tour $tour): array
    {
        return [
            "name" => "QA Guest",
            "contact_info" => "qa@example.test",
            "tour_id" => $tour->id,
            "guests_count" => 4,
        ];
    }

    public function test_sedan_capacity_and_price_snapshot(): void
    {
        Queue::fake();
        $tour = $this->tour();
        $data = $this->payload($tour);
        $this->postJson("/api/v1/inquiries", ["guests_count" => 5] + $data)->assertJsonValidationErrors("guests_count");
        $this->postJson("/api/v1/inquiries", $data)->assertCreated();
        $row = Inquiry::firstOrFail();
        $this->assertSame(4, $row->vehicle_capacity);
        $this->assertSame("1600.00", $row->total_price);
        $tour->update(["price" => 500]);
        $this->assertSame("1600.00", $row->fresh()->total_price);
    }

    public function test_minivan_capacity(): void
    {
        Queue::fake();
        $tour = $this->tour(["vehicle_type" => "Минивэн", "price_type" => "vehicle"]);
        $data = $this->payload($tour);
        $this->postJson("/api/v1/inquiries", ["guests_count" => 9] + $data)->assertJsonValidationErrors("guests_count");
        $this->postJson("/api/v1/inquiries", ["guests_count" => 8] + $data)->assertCreated();
        $row = Inquiry::firstOrFail();
        $this->assertSame(8, $row->vehicle_capacity);
        $this->assertSame("400.00", $row->total_price);
    }

    public function test_invalid_booking_is_rejected(): void
    {
        Queue::fake();
        $tour = $this->tour();
        $data = $this->payload($tour);
        $this->postJson("/api/v1/inquiries", ["preferred_date" => "2000-01-01"] + $data)->assertJsonValidationErrors("preferred_date");
        $this->postJson("/api/v1/inquiries", ["preferred_date" => "invalid"] + $data)->assertJsonValidationErrors("preferred_date");
        $this->postJson("/api/v1/inquiries", ["guests_count" => null] + $data)->assertJsonValidationErrors("guests_count");
        $tour->update(["is_active" => false]);
        $this->postJson("/api/v1/inquiries", $data)->assertJsonValidationErrors("tour_id");
        $this->assertDatabaseCount("inquiries", 0);
    }
}
