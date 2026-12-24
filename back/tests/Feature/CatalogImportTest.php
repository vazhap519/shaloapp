<?php

namespace Tests\Feature;

use App\Filament\Resources\TourResource\Pages\ListTours;
use App\Models\Tour;
use App\Models\User;
use App\Services\TourCatalog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Livewire\Livewire;
use Tests\TestCase;

class CatalogImportTest extends TestCase
{
    use RefreshDatabase;

    public function test_catalog_is_previewed_then_inserted_once_without_overwriting_edits(): void
    {
        $this->artisan('tours:import-ru')->expectsOutput('WOULD_CREATE=6')->assertSuccessful();
        $this->assertDatabaseCount('tours', 0);
        $this->artisan('tours:import-ru --apply')->expectsOutput('CREATED=6')->assertSuccessful();
        $this->assertDatabaseCount('tours', 6);
        foreach (Tour::ordered()->get() as $i => $tour) {
            $this->assertFalse($tour->is_active);
            $this->assertSame((float) [350, 400, 450, 350, 200, 180][$i], $tour->estimatedTotal(8));
            $this->assertNotEmpty($tour->itinerary[0]['day_number']);
            $this->assertStringContainsString('<h2>', $tour->full_description);
            $this->assertNotEmpty($tour->seo_keywords);
        }
        $tour->update(['price' => 501, 'is_active' => true]);
        $this->artisan('tours:import-ru --apply')->expectsOutput('CREATED=0')->assertSuccessful();
        $this->assertTrue($tour->refresh()->is_active);
        $this->assertSame('501.00', $tour->price);
    }

    public function test_admin_import_preview_and_export(): void
    {
        $this->actingAs(User::factory()->create());
        $file = UploadedFile::fake()->createWithContent('catalog.xml', file_get_contents(database_path('catalog/shalotours_ru.xml')));
        $page = Livewire::test(ListTours::class)
            ->mountAction('importTours')->fillForm(['catalog' => $file]);
        $this->assertDatabaseCount('tours', 0);
        $page->callMountedAction()->assertHasNoErrors();
        $this->assertDatabaseCount('tours', 6);
        $page->callAction('exportTours')->assertFileDownloaded();
        $json = TourCatalog::export();
        Tour::query()->delete();
        $page->callAction('importTours', ['catalog' => UploadedFile::fake()->createWithContent('tours.json', $json)])->assertHasNoErrors();
        $this->assertDatabaseCount('tours', 6);
    }
}
