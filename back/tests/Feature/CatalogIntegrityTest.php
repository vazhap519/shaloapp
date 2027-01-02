<?php

namespace Tests\Feature;

use App\Models\Tour;
use App\Services\TourCatalog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CatalogIntegrityTest extends TestCase
{
    use RefreshDatabase;

    public function test_xml_drafts_keep_their_terms_and_stay_out_of_the_public_api(): void
    {
        $source = file_get_contents(database_path('catalog/shalotours_ru.xml'));
        $xml = simplexml_load_string($source, options: LIBXML_NONET);
        $rows = TourCatalog::parse($source);
        $this->assertCount(count($xml->tour), $rows);
        foreach (['slug', 'title', 'meta_title', 'meta_description'] as $field) {
            $values = array_column($rows, $field);
            $this->assertCount(count($rows), array_unique(array_filter($values)));
        }

        TourCatalog::process($rows, true);
        $this->getJson('/api/v1/tours')->assertOk()->assertJsonCount(0, 'data');
        foreach ($xml->tour as $entry) {
            $tour = Tour::where('slug', (string) $entry->slug)->sole();
            $this->assertFalse($tour->is_active);
            $this->assertSame((string) $entry->title, $tour->title);
            $this->assertSame((string) $entry->route, $tour->route_summary);
            $this->assertSame((string) $entry->duration, $tour->duration_days);
            $this->assertSame((string) $entry->main_photo_alt, $tour->image_alt);
            $this->assertSame((string) $entry->map_url, $tour->map_embed_url);
            $this->assertCount(count($entry->itinerary->stage), $tour->itinerary);
            $this->assertSame('GEL', (string) $entry->currency);
            $this->assertSame('₾', $tour->currency);
            $this->assertSame('vehicle', $tour->price_type);
            foreach ([$entry->min_group_size, $entry->max_group_size] as $size) {
                $this->assertSame((float) $entry->price, $tour->estimatedTotal((int) $size));
            }
            $this->getJson('/api/v1/tours/'.$tour->slug)->assertNotFound();
        }
    }

    public function test_unreviewed_tours_do_not_publish_the_database_default_rating(): void
    {
        $tour = Tour::create([
            'title' => 'Rating QA', 'slug' => 'rating-qa', 'duration_days' => '1',
            'short_description' => 'QA', 'full_description' => 'QA', 'price' => 1, 'is_active' => true,
        ]);
        $this->getJson('/api/v1/tours')->assertJsonPath('data.0.rating', 0);
        $this->getJson('/api/v1/tours/rating-qa')->assertJsonPath('data.rating', 0);
        $tour->update(['reviews_count' => 2, 'rating' => 4.5]);
        $this->getJson('/api/v1/tours')->assertJsonPath('data.0.rating', 4.5);
        $this->getJson('/api/v1/tours/rating-qa')->assertJsonPath('data.rating', 4.5);
    }
}
