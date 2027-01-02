<?php

namespace Tests\Feature\Api\V1;

use App\Filament\Resources\TourResource\Pages\EditTour;
use App\Models\Tour;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Livewire\Livewire;
use Tests\TestCase;

class ToursApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function createTour(array $overrides = []): Tour
    {
        return Tour::query()->create(array_merge([
            'title' => 'Тур в Казбеги',
            'slug' => 'kazbegi-tour-'.uniqid(),
            'category' => 'mountain',
            'region' => 'Мцхета-Мтианети',
            'badge' => 'Хит продаж',
            'secondary_badge' => 'Горная экспедиция',
            'route_summary' => 'Тбилиси → Жинвали → Ананури → Казбеги',
            'route_distance' => '320 км',
            'route_elevation' => '2 170 м',
            'transport_type' => 'Mercedes Sprinter VIP',
            'group_size' => 'до 12 человек',
            'difficulty_level' => 'Легкий',
            'start_location' => 'Тбилиси',
            'guide_name' => 'Георгий Бакурадзе',
            'guide_role' => 'Ведущий горный гид',
            'rating' => 4.95,
            'reviews_count' => 142,
            'short_description' => 'Краткое описание авторского тура к подножию Казбека.',
            'highlights' => ['Крепость Ананури', 'Церковь Гергети'],
            'full_description' => '<p>Полное описание маршрута в горы Казбеги.</p>',
            'duration_days' => '1 день (10–11 часов)',
            'price' => 45.00,
            'currency' => '$',
            'price_secondary' => '120 GEL',
            'itinerary' => [
                ['day_number' => 'День 1', 'title' => 'Выезд из Тбилиси', 'description' => 'Встреча с гидом'],
            ],
            'included' => ['Комфортный трансфер', 'Услуги гида'],
            'excluded' => ['Обед'],
            'meta_title' => 'Тур в Казбеги из Тбилиси — GeoTours',
            'meta_description' => 'Экскурсия в Казбеги на русском языке.',
            'is_active' => true,
            'sort_order' => 1,
        ], $overrides));
    }

    public function test_list_exposes_indexing_rules_for_sitemap(): void
    {
        $this->createTour(['robots' => 'noindex, follow', 'canonical_url' => 'https://example.org/tours/primary']);

        $this->getJson('/api/v1/tours')->assertOk()
            ->assertJsonPath('data.0.robots', 'noindex, follow')
            ->assertJsonPath('data.0.canonical_url', 'https://example.org/tours/primary');
    }

    public function test_index_returns_only_active_tours_ordered_by_sort_order(): void
    {
        $second = $this->createTour([
            'title' => 'Второй тур',
            'slug' => 'second-tour',
            'sort_order' => 20,
        ]);

        $first = $this->createTour([
            'title' => 'Первый тур',
            'slug' => 'first-tour',
            'sort_order' => 5,
        ]);

        $this->createTour([
            'title' => 'Скрытый тур',
            'slug' => 'hidden-tour',
            'is_active' => false,
            'sort_order' => 1,
        ]);

        $response = $this->getJson('/api/v1/tours');

        $response->assertStatus(200)
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.slug', $first->slug)
            ->assertJsonPath('data.1.slug', $second->slug)
            ->assertJsonMissingPath('data.0.full_description')
            ->assertJsonMissingPath('data.0.itinerary');
    }

    public function test_footer_returns_only_four_active_links_in_catalog_order(): void
    {
        $this->createTour(['is_active' => false, 'sort_order' => 0]);
        foreach ([5, 2, 3, 4, 1] as $order) {
            $this->createTour(['sort_order' => $order, 'slug' => 'link-'.$order]);
        }

        $links = $this->getJson('/api/v1/tours?view=footer')->assertOk()->assertJsonCount(4, 'data');
        $this->assertSame(['link-1', 'link-2', 'link-3', 'link-4'], array_column($links->json('data'), 'slug'));
        $this->assertEqualsCanonicalizing(['slug', 'title', 'id'], array_keys($links->json('data.0')));
        $this->getJson('/api/v1/tours')->assertJsonCount(5, 'data')->assertJsonStructure(['data' => [['price']]]);
        Tour::where('slug', 'link-1')->firstOrFail()->update(['is_active' => false]);
        $this->getJson('/api/v1/tours?view=footer')->assertJsonPath('data.0.slug', 'link-2');
    }

    public function test_index_filters_tours_by_category(): void
    {
        $this->createTour(['title' => 'Горный Казбек', 'slug' => 'mountain-tour', 'category' => 'mountain']);
        $wine = $this->createTour(['title' => 'Винная Кахетия', 'slug' => 'wine-tour', 'category' => 'wine']);

        $response = $this->getJson('/api/v1/tours?category=wine');

        $response->assertStatus(200)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.slug', $wine->slug);
    }

    public function test_admin_can_change_tour_price_type(): void
    {
        $this->actingAs(User::factory()->create());
        $tour = $this->createTour();
        $editor = Livewire::test(EditTour::class, [
            'record' => $tour->getRouteKey(),
        ])->assertSet('data.price_type', 'person');

        foreach (['group', 'vehicle', 'person'] as $type) {
            $editor->set('data.price_type', $type)->call('save')->assertHasNoErrors();
            $this->assertSame($type, $tour->refresh()->price_type);
        }
    }

    public function test_price_types_control_totals_and_are_exposed_on_both_endpoints(): void
    {
        foreach (['person', 'group', 'vehicle'] as $type) {
            $data = ['price' => 85.50];
            if ($type !== 'person') {
                $data['price_type'] = $type;
            }
            $tour = $this->createTour($data)->refresh();
            $this->assertSame($type, $tour->price_type);
            $this->assertSame($type === 'person' ? 256.50 : 85.50, $tour->estimatedTotal(3));
            $this->getJson('/api/v1/tours/'.$tour->slug)->assertJsonPath('data.price_type', $type);
        }
        $this->getJson('/api/v1/tours')->assertJsonCount(3, 'data')
            ->assertJsonStructure(['data' => [['price_type']]]);
    }

    public function test_show_returns_full_tour_payload_with_seo_and_route(): void
    {
        $tour = $this->createTour(['slug' => 'kakheti-wine-day']);

        $response = $this->getJson('/api/v1/tours/'.$tour->slug);

        $response->assertStatus(200)
            ->assertJsonPath('data.slug', 'kakheti-wine-day')
            ->assertJsonPath('data.route_distance', '320 км')
            ->assertJsonPath('data.route_elevation', '2 170 м')
            ->assertJsonPath('data.guide.name', 'Георгий Бакурадзе')
            ->assertJsonPath('data.meta_title', 'Тур в Казбеги из Тбилиси — GeoTours')
            ->assertJsonPath('data.price_secondary', '120 GEL');
    }

    public function test_show_returns_404_for_missing_or_inactive_tour(): void
    {
        $this->createTour(['slug' => 'archived-tour', 'is_active' => false]);

        $this->getJson('/api/v1/tours/non-existent-slug')->assertStatus(404);
        $this->getJson('/api/v1/tours/archived-tour')->assertStatus(404);
    }

    public function test_large_cached_catalog_preserves_json_and_category_isolation(): void
    {
        $tour = $this->createTour([
            'category' => 'mountain',
            'short_description' => str_repeat('საქართველო ', 1500),
        ]);
        $first = $this->getJson('/api/v1/tours')->assertOk()
            ->assertJsonPath('data.0.short_description', $tour->short_description);

        $cached = $this->getJson('/api/v1/tours')->assertOk()
            ->assertHeader('Content-Type', 'application/json');
        $this->assertSame($first->getContent(), $cached->getContent());
        $this->getJson('/api/v1/tours?category=sea')->assertExactJson(['data' => []]);

        $tour->update(['is_active' => false]);
        $this->getJson('/api/v1/tours')->assertExactJson(['data' => []]);
    }

    public function test_large_list_negotiates_gzip_without_changing_json(): void
    {
        if (! function_exists('gzencode')) {
            $this->markTestSkipped('zlib is unavailable');
        }

        $this->createTour(['short_description' => str_repeat('Tour ', 4000)]);
        $compressed = $this->getJson('/api/v1/tours', ['Accept-Encoding' => 'br, gzip'])
            ->assertOk()->assertHeader('Content-Encoding', 'gzip');
        $this->assertStringContainsString('Accept-Encoding', $compressed->headers->get('Vary'));

        $plain = $this->getJson('/api/v1/tours', ['Accept-Encoding' => 'gzip;q=0'])
            ->assertOk()->assertHeaderMissing('Content-Encoding');
        $this->assertSame($plain->getContent(), gzdecode($compressed->getContent()));
    }

    public function test_updating_tour_invalidates_api_cache(): void
    {
        $tour = $this->createTour([
            'title' => 'Старое название тура',
            'slug' => 'cache-test-tour',
        ]);

        $this->getJson('/api/v1/tours')
            ->assertStatus(200)
            ->assertJsonPath('data.0.title', 'Старое название тура');

        $tour->update(['title' => 'Обновлённый Казбеги']);

        $this->getJson('/api/v1/tours')
            ->assertStatus(200)
            ->assertJsonPath('data.0.title', 'Обновлённый Казбеги');

        $this->getJson('/api/v1/tours/cache-test-tour')
            ->assertStatus(200)
            ->assertJsonPath('data.title', 'Обновлённый Казбеги');
    }
}
