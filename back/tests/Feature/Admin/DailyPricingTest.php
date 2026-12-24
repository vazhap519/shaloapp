<?php

namespace Tests\Feature\Admin;

use App\Filament\Resources\TourResource\Pages\CreateTour;
use App\Models\Tour;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class DailyPricingTest extends TestCase
{
    use RefreshDatabase;

    public function test_multiple_vehicles_use_the_selected_rate_and_enforce_capacity(): void
    {
        $tour = Tour::create([
            'title' => 'Fleet', 'short_description' => 'Short', 'full_description' => 'Full',
            'day_count' => 3, 'is_active' => true,
            'vehicle_options' => [
                ['name' => 'Минивэн', 'capacity' => 7, 'rate' => 450.25],
                ['name' => 'Седан', 'capacity' => 3, 'rate' => 300],
            ],
        ]);
        $this->assertSame('900.00', $tour->price);
        $this->assertSame('vehicle', $tour->price_type);
        $data = [
            'name' => 'Test', 'contact_info' => '@example', 'tour_id' => $tour->id,
            'guests_count' => 4, 'vehicle_name' => 'Минивэн', 'vehicle_total' => 1350.75,
        ];
        $url = '/api/v1/inquiries';
        $this->postJson($url, ['vehicle_name' => 'Седан', 'vehicle_total' => 900] + $data)
            ->assertJsonValidationErrors('vehicle_name');
        $this->postJson($url, ['vehicle_total' => 900] + $data)
            ->assertJsonValidationErrors('vehicle_total');
        $this->postJson($url, $data)->assertCreated();
        $this->assertStringContainsString('Минивэн', \App\Models\Inquiry::first()->message);
        $this->assertStringContainsString('1350.75', \App\Models\Inquiry::first()->message);
    }

    public function test_daily_form_and_totals(): void
    {
        $this->actingAs(User::factory()->create());
        Livewire::test(CreateTour::class)
            ->set('data.daily_price', '100.25')
            ->set('data.day_count', 3)
            ->assertSet('data.duration_days', '3 дня')
            ->assertSet('data.price', 300.75);

        $tour = Tour::create([
            'title' => 'Test', 'short_description' => 'Short', 'full_description' => 'Full',
            'duration_days' => '3 дня', 'price' => 120, 'price_type' => 'vehicle',
        ]);
        $this->assertSame(120.0, $tour->estimatedTotal(4));
        $tour->update(['day_count' => 3, 'daily_price' => 100.25, 'vehicle_type' => 'Седан']);
        $this->assertSame(300.75, $tour->refresh()->estimatedTotal(4));
        $tour->update(['day_count' => 2, 'price_type' => 'person']);
        $this->assertSame(802.0, $tour->refresh()->estimatedTotal(4));
        $tour->update(['price_type' => 'group']);
        $this->assertSame(200.5, $tour->refresh()->estimatedTotal(4));
    }
}
