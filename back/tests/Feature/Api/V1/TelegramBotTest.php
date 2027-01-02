<?php

namespace Tests\Feature\Api\V1;

use App\Jobs\SendInquiryNotificationsJob;
use App\Models\Faq;
use App\Models\Inquiry;
use App\Models\Post;
use App\Models\Setting;
use App\Models\TelegramBotSession;
use App\Models\Tour;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as HttpClientRequest;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class TelegramBotTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
        config(['services.telegram.enabled' => true, 'services.telegram.allow_in_tests' => true]);
        if (! app('router')->has('api.v1.telegram.webhook')) {
            app('router')->middleware('api')->prefix('api/v1')->group(base_path('routes/telegram.php'));
        }

        Http::fake([
            'https://api.telegram.org/*' => Http::response(['ok' => true, 'result' => ['message_id' => 101]], 200),
        ]);
    }

    public function test_disabled_notifications_skip_tour_and_duplicate_settings_queries(): void
    {
        config(['services.telegram.bot_token' => '']);
        $tour = $this->createTour();
        $inquiry = Inquiry::query()->create([
            'name' => 'Load Test',
            'contact_info' => 'qa@example.test',
            'tour_id' => $tour->id,
            'status' => Inquiry::STATUS_NEW,
        ]);

        DB::enableQueryLog();
        try {
            app()->call([new SendInquiryNotificationsJob($inquiry->id), 'handle']);
            $queries = collect(DB::getQueryLog())->pluck('query');
        } finally {
            DB::disableQueryLog();
        }

        $this->assertCount(0, $queries->filter(fn (string $sql) => str_contains($sql, '"tours"')));
        $this->assertCount(1, $queries->filter(fn (string $sql) => str_contains($sql, '"settings"')));
    }

    private function createSetting(string $secret = 'secret-qa-token'): Setting
    {
        return Setting::query()->create([
            'site_name' => 'GeoTours',
            'site_tagline' => 'Georgia Travel',
            'hero_title' => 'Авторские туры по Грузии',
            'hero_subtitle' => 'Поездки с заботой и местными гидами.',
            'about_title' => 'О компании GeoTours',
            'phone' => '+995 555 123 456',
            'email' => 'info@geotours.ge',
            'address' => 'Работаем онлайн по всей Грузии',
            'whatsapp_number' => '995555123456',
            'whatsapp_url' => 'https://wa.me/995555123456',
            'telegram_username' => 'geotours_ge',
            'telegram_url' => 'https://t.me/geotours_ge',
            'telegram_bot_token' => '987654321:TEST_TELEGRAM_BOT_TOKEN',
            'telegram_chat_id' => '999000111',
            'telegram_webhook_secret' => $secret,
        ]);
    }

    private function createTour(): Tour
    {
        return Tour::query()->create([
            'title' => 'Казбеги и Троицкая церковь Гергети',
            'slug' => 'kazbegi-gergeti',
            'category' => 'mountain',
            'region' => 'Казбеги',
            'short_description' => 'Живописный горный маршрут по Военно-Грузинской дороге.',
            'full_description' => '<p>Полное описание маршрута.</p>',
            'duration_days' => '1 день',
            'price' => 120,
            'currency' => '₾',
            'highlights' => ['Крепость Ананури', 'Храм Гергети'],
            'itinerary' => [
                ['day_number' => '09:00', 'title' => 'Выезд из Тбилиси', 'description' => 'Встреча с гидом'],
            ],
            'is_active' => true,
            'sort_order' => 1,
        ]);
    }

    /**
     * @param  array<string, mixed>  $update
     */
    private function postWebhook(array $update, string $secret = 'secret-qa-token')
    {
        return $this->postJson('/api/v1/telegram/webhook', $update, [
            'X-Telegram-Bot-Api-Secret-Token' => $secret,
        ]);
    }

    public function test_webhook_rejects_requests_when_secret_is_not_configured(): void
    {
        config(['services.telegram.webhook_secret' => '']);
        $this->createSetting('');

        $this->postJson('/api/v1/telegram/webhook', ['update_id' => 1])->assertForbidden();
        $this->postWebhook(['update_id' => 2], 'arbitrary')->assertForbidden();
        Http::assertNothingSent();
    }

    public function test_webhook_enforces_secret_token(): void
    {
        $this->createSetting('top-secret-123');

        $this->postJson('/api/v1/telegram/webhook', ['update_id' => 1])
            ->assertStatus(403);

        $this->postWebhook(['update_id' => 2], 'wrong-secret')
            ->assertStatus(403);

        $this->postWebhook(['update_id' => 3], 'top-secret-123')
            ->assertStatus(200)
            ->assertJson(['ok' => true]);
    }

    public function test_settings_endpoint_hides_telegram_webhook_secret(): void
    {
        $this->createSetting('SUPER_SECRET_WEBHOOK_VALUE');

        $response = $this->getJson('/api/v1/settings')->assertStatus(200);

        $raw = (string) $response->getContent();
        $this->assertStringNotContainsString('SUPER_SECRET_WEBHOOK_VALUE', $raw);
        $this->assertStringNotContainsString('TEST_TELEGRAM_BOT_TOKEN', $raw);
    }

    public function test_contacts_preserve_configured_contact_details(): void
    {
        $this->createSetting()->update(['email' => 'desk@example.test', 'phone' => '+995 111 222 333']);
        $this->postWebhook([
            'update_id' => 92,
            'message' => [
                'message_id' => 2,
                'from' => ['id' => 555111, 'first_name' => 'QA'],
                'chat' => ['id' => 555111, 'type' => 'private'],
                'text' => '/contacts',
            ],
        ])->assertOk();

        Http::assertSent(function (HttpClientRequest $request): bool {
            $text = $request->data()['text'] ?? '';

            return str_contains($text, 'desk@example.test') && str_contains($text, '+995 111 222 333');
        });
    }

    public function test_contacts_do_not_publish_placeholder_details_for_empty_fields(): void
    {
        $this->createSetting()->update([
            'phone' => '',
            'email' => '',
            'working_hours' => '',
            'address' => '',
            'site_name' => 'ShaloTours',
        ]);

        $this->postWebhook([
            'update_id' => 91,
            'message' => [
                'message_id' => 1,
                'from' => ['id' => 555111, 'first_name' => 'QA'],
                'chat' => ['id' => 555111, 'type' => 'private'],
                'text' => '/contacts',
            ],
        ])->assertOk();

        Http::assertSent(function (HttpClientRequest $request): bool {
            $text = $request->data()['text'] ?? '';

            return str_contains($text, 'Контакты ShaloTours')
                && ! str_contains($text, 'info@geotours.ge')
                && ! str_contains($text, '+995 555 123 456')
                && ! str_contains($text, '09:00')
                && ! str_contains($text, '<blockquote></blockquote>')
                && str_contains(json_encode($request->data()), 'book:custom');
        });
    }

    public function test_start_command_renders_main_menu_and_admin_button_only_for_admin(): void
    {
        $this->createSetting();

        $this->postWebhook([
            'update_id' => 10,
            'message' => [
                'message_id' => 1,
                'from' => ['id' => 555111, 'first_name' => 'Михаил', 'username' => 'misha_ge'],
                'chat' => ['id' => 555111, 'type' => 'private'],
                'text' => '/start',
            ],
        ])->assertStatus(200);

        Http::assertSent(function (HttpClientRequest $req): bool {
            $data = $req->data();
            if (! str_contains($req->url(), '/sendMessage') || (string) ($data['chat_id'] ?? '') !== '555111') {
                return false;
            }
            $markupJson = json_encode($data['reply_markup'] ?? [], JSON_UNESCAPED_UNICODE);

            return str_contains((string) ($data['text'] ?? ''), 'Добро пожаловать в GeoTours')
                && str_contains((string) $markupJson, 'tours:cat:all')
                && ! str_contains((string) $markupJson, 'adm:panel');
        });

        Http::fake([
            'https://api.telegram.org/*' => Http::response(['ok' => true, 'result' => ['message_id' => 102]], 200),
        ]);

        $this->postWebhook([
            'update_id' => 11,
            'message' => [
                'message_id' => 2,
                'from' => ['id' => 999000111, 'first_name' => 'Admin'],
                'chat' => ['id' => 999000111, 'type' => 'private'],
                'text' => '/start',
            ],
        ])->assertStatus(200);

        Http::assertSent(function (HttpClientRequest $req): bool {
            $data = $req->data();
            $markupJson = json_encode($data['reply_markup'] ?? [], JSON_UNESCAPED_UNICODE);

            return (string) ($data['chat_id'] ?? '') === '999000111'
                && str_contains((string) $markupJson, 'adm:panel');
        });
    }

    public function test_tour_catalog_and_tour_details_display_lari_prices_and_faq(): void
    {
        $this->createSetting();
        $tour = $this->createTour();
        $faq = Faq::query()->create([
            'page' => 'general',
            'question' => 'Нужна ли предоплата?',
            'answer' => 'Бронирование без предоплаты, оплата на месте в лари.',
            'is_active' => true,
            'sort_order' => 1,
        ]);

        $this->postWebhook([
            'update_id' => 20,
            'callback_query' => [
                'id' => 'cb-tours-1',
                'from' => ['id' => 222333, 'first_name' => 'Анна'],
                'message' => ['message_id' => 10, 'chat' => ['id' => 222333, 'type' => 'private']],
                'data' => 'tours:cat:all',
            ],
        ])->assertStatus(200);

        Http::assertSent(function (HttpClientRequest $req) use ($tour): bool {
            $data = $req->data();
            $markupJson = json_encode($data['reply_markup'] ?? [], JSON_UNESCAPED_UNICODE);

            return (str_contains($req->url(), '/editMessageText') || str_contains($req->url(), '/sendMessage'))
                && (string) ($data['chat_id'] ?? '') === '222333'
                && str_contains((string) $markupJson, "tour:show:{$tour->id}")
                && str_contains((string) $markupJson, '✓ Все')
                && ! str_contains((string) ($data['text'] ?? ''), '⭐')
                && str_contains((string) $markupJson, '₾120');
        });

        $this->postWebhook([
            'update_id' => 21,
            'callback_query' => [
                'id' => 'cb-tours-2',
                'from' => ['id' => 222333, 'first_name' => 'Анна'],
                'message' => ['message_id' => 11, 'chat' => ['id' => 222333, 'type' => 'private']],
                'data' => "tour:show:{$tour->id}",
            ],
        ])->assertStatus(200);

        Http::assertSent(function (HttpClientRequest $req) use ($tour): bool {
            $data = $req->data();
            $text = (string) ($data['text'] ?? $data['caption'] ?? '');
            $markupJson = json_encode($data['reply_markup'] ?? [], JSON_UNESCAPED_UNICODE);

            return (string) ($data['chat_id'] ?? '') === '222333'
                && str_contains($text, 'Казбеги и Троицкая церковь Гергети')
                && str_contains($text, '₾120 / чел')
                && ! str_contains($text, 'Рейтинг:')
                && str_contains((string) $markupJson, "book:tour:{$tour->id}");
        });

        $this->postWebhook([
            'update_id' => 22,
            'callback_query' => [
                'id' => 'cb-faq-1',
                'from' => ['id' => 222333, 'first_name' => 'Анна'],
                'message' => ['message_id' => 12, 'chat' => ['id' => 222333, 'type' => 'private']],
                'data' => "faq:show:{$faq->id}",
            ],
        ])->assertStatus(200);

        Http::assertSent(function (HttpClientRequest $req): bool {
            $data = $req->data();

            return str_contains((string) ($data['text'] ?? ''), 'оплата на месте в лари');
        });
    }

    public function test_full_booking_wizard_creates_inquiry_resets_session_and_notifies_admin(): void
    {
        $this->createSetting();
        $tour = $this->createTour();
        $touristChat = '777888999';

        // Step 1: Select tour booking
        $this->postWebhook([
            'update_id' => 30,
            'callback_query' => [
                'id' => 'cb-book-1',
                'from' => ['id' => (int) $touristChat, 'first_name' => 'Елена', 'username' => 'elena_trip'],
                'message' => ['message_id' => 30, 'chat' => ['id' => (int) $touristChat, 'type' => 'private']],
                'data' => "book:tour:{$tour->id}",
            ],
        ])->assertStatus(200);

        $this->assertDatabaseHas('telegram_bot_sessions', [
            'chat_id' => $touristChat,
            'step' => TelegramBotSession::STEP_BOOKING_DATE,
        ]);

        // Step 2: Enter date
        $this->postWebhook([
            'update_id' => 31,
            'message' => [
                'message_id' => 31,
                'from' => ['id' => (int) $touristChat, 'first_name' => 'Елена', 'username' => 'elena_trip'],
                'chat' => ['id' => (int) $touristChat, 'type' => 'private'],
                'text' => '18 мая',
            ],
        ])->assertStatus(200);

        // Step 3: Pick 3 guests via inline button
        $this->postWebhook([
            'update_id' => 32,
            'callback_query' => [
                'id' => 'cb-book-2',
                'from' => ['id' => (int) $touristChat, 'first_name' => 'Елена', 'username' => 'elena_trip'],
                'message' => ['message_id' => 32, 'chat' => ['id' => (int) $touristChat, 'type' => 'private']],
                'data' => 'book:guests:3',
            ],
        ])->assertStatus(200);

        // Step 4: Enter name
        $this->postWebhook([
            'update_id' => 33,
            'message' => [
                'message_id' => 33,
                'from' => ['id' => (int) $touristChat, 'first_name' => 'Елена', 'username' => 'elena_trip'],
                'chat' => ['id' => (int) $touristChat, 'type' => 'private'],
                'text' => 'Елена Смирнова',
            ],
        ])->assertStatus(200);

        // Step 5: Enter contact
        $this->postWebhook([
            'update_id' => 34,
            'message' => [
                'message_id' => 34,
                'from' => ['id' => (int) $touristChat, 'first_name' => 'Елена', 'username' => 'elena_trip'],
                'chat' => ['id' => (int) $touristChat, 'type' => 'private'],
                'text' => '+995555777888',
            ],
        ])->assertStatus(200);

        // Step 6: Skip comment to finalize inquiry
        $this->postWebhook([
            'update_id' => 35,
            'callback_query' => [
                'id' => 'cb-book-3',
                'from' => ['id' => (int) $touristChat, 'first_name' => 'Елена', 'username' => 'elena_trip'],
                'message' => ['message_id' => 35, 'chat' => ['id' => (int) $touristChat, 'type' => 'private']],
                'data' => 'book:skip_comment',
            ],
        ])->assertStatus(200);

        $this->assertDatabaseHas('inquiries', [
            'name' => 'Елена Смирнова',
            'contact_info' => '+995555777888',
            'tour_id' => $tour->id,
            'preferred_date' => '18 мая',
            'guests_count' => 3,
            'preferred_channel' => 'telegram',
            'telegram_chat_id' => $touristChat,
            'source' => Inquiry::SOURCE_TELEGRAM,
            'status' => Inquiry::STATUS_NEW,
        ]);

        $this->assertDatabaseHas('telegram_bot_sessions', [
            'chat_id' => $touristChat,
            'step' => TelegramBotSession::STEP_IDLE,
        ]);

        $inquiry = Inquiry::query()->where('contact_info', '+995555777888')->firstOrFail();

        // Tourist confirmation message
        Http::assertSent(function (HttpClientRequest $req) use ($touristChat, $inquiry): bool {
            $data = $req->data();

            return str_contains($req->url(), '/sendMessage')
                && (string) ($data['chat_id'] ?? '') === $touristChat
                && str_contains((string) ($data['text'] ?? ''), "Заявка #{$inquiry->id} принята")
                && str_contains((string) ($data['text'] ?? ''), '₾360');
        });

        // Admin notification with inline status buttons
        Http::assertSent(function (HttpClientRequest $req) use ($inquiry): bool {
            $data = $req->data();
            $markupJson = json_encode($data['reply_markup'] ?? [], JSON_UNESCAPED_UNICODE);

            return str_contains($req->url(), '/sendMessage')
                && (string) ($data['chat_id'] ?? '') === '999000111'
                && str_contains((string) ($data['text'] ?? ''), "Заявка #{$inquiry->id}")
                && str_contains((string) $markupJson, "adm:st:{$inquiry->id}:confirmed");
        });
    }

    public function test_admin_can_view_stats_and_update_inquiry_status_inline(): void
    {
        $this->createSetting();
        $tour = $this->createTour();
        $inquiry = Inquiry::query()->create([
            'name' => 'Александр',
            'contact_info' => '@alex_ge',
            'tour_id' => $tour->id,
            'guests_count' => 2,
            'status' => Inquiry::STATUS_NEW,
        ]);

        $this->postWebhook([
            'update_id' => 40,
            'message' => [
                'message_id' => 40,
                'from' => ['id' => 999000111, 'first_name' => 'Admin'],
                'chat' => ['id' => 999000111, 'type' => 'private'],
                'text' => '/stats',
            ],
        ])->assertStatus(200);

        Http::assertSent(function (HttpClientRequest $req): bool {
            $data = $req->data();

            return str_contains($req->url(), '/sendMessage')
                && (string) ($data['chat_id'] ?? '') === '999000111'
                && str_contains((string) ($data['text'] ?? ''), 'Статистика ShaloTours');
        });

        $this->postWebhook([
            'update_id' => 41,
            'callback_query' => [
                'id' => 'cb-adm-st-1',
                'from' => ['id' => 999000111, 'first_name' => 'Admin'],
                'message' => ['message_id' => 505, 'chat' => ['id' => 999000111, 'type' => 'private']],
                'data' => "adm:st:{$inquiry->id}:confirmed",
            ],
        ])->assertStatus(200);

        $this->assertDatabaseHas('inquiries', [
            'id' => $inquiry->id,
            'status' => Inquiry::STATUS_CONFIRMED,
        ]);

        Http::assertSent(function (HttpClientRequest $req): bool {
            $data = $req->data();

            return str_contains($req->url(), '/editMessageText')
                && (string) ($data['chat_id'] ?? '') === '999000111'
                && (int) ($data['message_id'] ?? 0) === 505
                && str_contains((string) ($data['text'] ?? ''), 'Подтверждена');
        });
    }

    public function test_non_admin_cannot_run_admin_commands_or_status_callbacks(): void
    {
        $this->createSetting();
        $inquiry = Inquiry::query()->create([
            'name' => 'Гость',
            'contact_info' => '+995555999000',
            'status' => Inquiry::STATUS_NEW,
        ]);

        $this->postWebhook([
            'update_id' => 50,
            'message' => [
                'message_id' => 50,
                'from' => ['id' => 111222333, 'first_name' => 'Hacker'],
                'chat' => ['id' => 111222333, 'type' => 'private'],
                'text' => '/stats',
            ],
        ])->assertStatus(200);

        Http::assertSent(function (HttpClientRequest $req): bool {
            $data = $req->data();

            return str_contains($req->url(), '/sendMessage')
                && (string) ($data['chat_id'] ?? '') === '111222333'
                && str_contains((string) ($data['text'] ?? ''), 'только администратору');
        });

        $this->postWebhook([
            'update_id' => 51,
            'callback_query' => [
                'id' => 'cb-unauth-1',
                'from' => ['id' => 111222333, 'first_name' => 'Hacker'],
                'message' => ['message_id' => 600, 'chat' => ['id' => 111222333, 'type' => 'private']],
                'data' => "adm:st:{$inquiry->id}:confirmed",
            ],
        ])->assertStatus(200);

        $this->assertDatabaseHas('inquiries', [
            'id' => $inquiry->id,
            'status' => Inquiry::STATUS_NEW,
        ]);

        Http::assertSent(function (HttpClientRequest $req): bool {
            $data = $req->data();

            return str_contains($req->url(), '/answerCallbackQuery')
                && str_contains((string) ($data['text'] ?? ''), 'Нет доступа')
                && ($data['show_alert'] ?? false) === true;
        });
    }

    public function test_start_deep_links_by_tour_id_and_slug_open_tour_details_directly(): void
    {
        $this->createSetting();
        $tour = $this->createTour();

        $this->postWebhook([
            'update_id' => 60,
            'message' => [
                'message_id' => 60,
                'from' => ['id' => 333444, 'first_name' => 'Олег'],
                'chat' => ['id' => 333444, 'type' => 'private'],
                'text' => "/start tour_{$tour->id}",
            ],
        ])->assertStatus(200);

        Http::assertSent(function (HttpClientRequest $req) use ($tour): bool {
            $data = $req->data();
            $text = (string) ($data['text'] ?? $data['caption'] ?? '');
            $markupJson = json_encode($data['reply_markup'] ?? [], JSON_UNESCAPED_UNICODE);

            return (string) ($data['chat_id'] ?? '') === '333444'
                && str_contains($text, 'Казбеги и Троицкая церковь Гергети')
                && str_contains((string) $markupJson, "book:tour:{$tour->id}");
        });

        Http::fake([
            'https://api.telegram.org/*' => Http::response(['ok' => true, 'result' => ['message_id' => 201]], 200),
        ]);

        $this->postWebhook([
            'update_id' => 61,
            'message' => [
                'message_id' => 61,
                'from' => ['id' => 333444, 'first_name' => 'Олег'],
                'chat' => ['id' => 333444, 'type' => 'private'],
                'text' => '/start tour_kazbegi-gergeti',
            ],
        ])->assertStatus(200);

        Http::assertSent(function (HttpClientRequest $req): bool {
            $data = $req->data();
            $text = (string) ($data['text'] ?? $data['caption'] ?? '');

            return (string) ($data['chat_id'] ?? '') === '333444'
                && str_contains($text, 'Казбеги и Троицкая церковь Гергети');
        });
    }

    public function test_tour_gallery_callback_sends_media_group(): void
    {
        $this->createSetting();
        $tour = $this->createTour();
        $tour->update([
            'gallery' => [
                'https://cdn.example.com/tours/kazbegi-1.webp',
                'https://cdn.example.com/tours/kazbegi-2.webp',
            ],
        ]);

        $this->postWebhook([
            'update_id' => 70,
            'callback_query' => [
                'id' => 'cb-gallery-1',
                'from' => ['id' => 444555, 'first_name' => 'Мария'],
                'message' => ['message_id' => 70, 'chat' => ['id' => 444555, 'type' => 'private']],
                'data' => "tour:gallery:{$tour->id}",
            ],
        ])->assertStatus(200);

        Http::assertSent(function (HttpClientRequest $req): bool {
            $data = $req->data();
            $mediaJson = json_encode($data['media'] ?? [], JSON_UNESCAPED_UNICODE);

            return str_contains($req->url(), '/sendMediaGroup')
                && (string) ($data['chat_id'] ?? '') === '444555'
                && str_contains((string) $mediaJson, 'kazbegi-1.webp')
                && str_contains((string) $mediaJson, 'kazbegi-2.webp');
        });
    }

    public function test_tour_gallery_can_reach_photos_beyond_the_first_album(): void
    {
        $this->createSetting();
        $tour = $this->createTour();
        $tour->update(['gallery' => array_map(fn ($i) => "https://cdn.example.com/tours/gallery-{$i}.webp", range(1, 12))]);
        foreach (['', ':10'] as $i => $suffix) {
            $this->postWebhook([
                'update_id' => 700 + $i,
                'callback_query' => [
                    'id' => 'cb-album-'.$i,
                    'from' => ['id' => 444555, 'first_name' => 'Мария'],
                    'message' => ['message_id' => 700 + $i, 'chat' => ['id' => 444555, 'type' => 'private']],
                    'data' => "tour:gallery:{$tour->id}{$suffix}",
                ],
            ])->assertStatus(200);
        }
        Http::assertSent(fn (HttpClientRequest $req) => str_contains(json_encode($req->data()), "tour:gallery:{$tour->id}:10"));
        Http::assertSent(fn (HttpClientRequest $req) => str_contains(json_encode($req->data()), 'gallery-12.webp'));
    }

    public function test_blog_menu_and_article_view_in_bot(): void
    {
        $this->createSetting();
        $post = Post::query()->create([
            'title' => 'Когда лучше ехать в Грузию',
            'slug' => 'kogda-ehat-v-gruziyu',
            'category' => 'guides',
            'excerpt' => 'Подробный гид по сезонам в Грузии.',
            'content' => '<p>Весна и осень — самое комфортное время для поездок.</p>',
            'reading_time_minutes' => 6,
            'is_published' => true,
            'sort_order' => 1,
        ]);

        $this->postWebhook([
            'update_id' => 80,
            'message' => [
                'message_id' => 80,
                'from' => ['id' => 555666, 'first_name' => 'Игорь'],
                'chat' => ['id' => 555666, 'type' => 'private'],
                'text' => '/blog',
            ],
        ])->assertStatus(200);

        Http::assertSent(function (HttpClientRequest $req) use ($post): bool {
            $data = $req->data();
            $markupJson = json_encode($data['reply_markup'] ?? [], JSON_UNESCAPED_UNICODE);

            return str_contains($req->url(), '/sendMessage')
                && (string) ($data['chat_id'] ?? '') === '555666'
                && str_contains((string) ($data['text'] ?? ''), 'Когда лучше ехать в Грузию')
                && str_contains((string) $markupJson, "blog:show:{$post->id}");
        });

        $this->postWebhook([
            'update_id' => 81,
            'callback_query' => [
                'id' => 'cb-blog-1',
                'from' => ['id' => 555666, 'first_name' => 'Игорь'],
                'message' => ['message_id' => 81, 'chat' => ['id' => 555666, 'type' => 'private']],
                'data' => "blog:show:{$post->id}",
            ],
        ])->assertStatus(200);

        Http::assertSent(function (HttpClientRequest $req): bool {
            $data = $req->data();

            return str_contains($req->url(), '/sendMessage')
                && (string) ($data['chat_id'] ?? '') === '555666'
                && str_contains((string) ($data['text'] ?? ''), 'Подробный гид по сезонам в Грузии');
        });
    }

    public function test_inquiry_status_change_notifies_tourist_telegram_chat(): void
    {
        $this->createSetting();
        $tour = $this->createTour();
        $inquiry = Inquiry::query()->create([
            'name' => 'Дмитрий',
            'contact_info' => '@dmitry_ge',
            'tour_id' => $tour->id,
            'preferred_date' => '22 июня',
            'telegram_chat_id' => '666777888',
            'source' => Inquiry::SOURCE_TELEGRAM,
            'status' => Inquiry::STATUS_NEW,
        ]);

        // Simulate Filament Admin status update directly on Eloquent model
        $inquiry->update(['status' => Inquiry::STATUS_CONFIRMED]);

        Http::assertSent(function (HttpClientRequest $req) use ($inquiry): bool {
            $data = $req->data();

            return str_contains($req->url(), '/sendMessage')
                && (string) ($data['chat_id'] ?? '') === '666777888'
                && str_contains((string) ($data['text'] ?? ''), "заявке #{$inquiry->id} подтверждено");
        });
    }

    public function test_inquiry_creation_dispatches_async_notification_job(): void
    {
        Queue::fake();
        $this->createSetting();

        $this->postJson('/api/v1/inquiries', [
            'name' => 'Наталья',
            'contact_info' => '+995555333222',
            'message' => 'Хотим индивидуальный тур в Кахетию.',
        ])->assertStatus(201);

        Queue::assertPushed(SendInquiryNotificationsJob::class);
    }

    public function test_in_place_menu_editing_itinerary_view_and_wizard_progress_bars(): void
    {
        $this->createSetting();
        $tour = $this->createTour();
        $tour->update([
            'included' => ['Трансфер на комфортном минивэне', 'Русскоязычный гид'],
            'excluded' => ['Обед в ресторане'],
        ]);

        // 1. In-place editing on category switch
        $this->postWebhook([
            'update_id' => 90,
            'callback_query' => [
                'id' => 'cb-cat-mnt',
                'from' => ['id' => 888999, 'first_name' => 'Виктор'],
                'message' => ['message_id' => 90, 'chat' => ['id' => 888999, 'type' => 'private']],
                'data' => 'tours:cat:mountain',
            ],
        ])->assertStatus(200);

        Http::assertSent(function (HttpClientRequest $req): bool {
            $data = $req->data();
            $markupJson = json_encode($data['reply_markup'] ?? [], JSON_UNESCAPED_UNICODE);

            return str_contains($req->url(), '/editMessageText')
                && (string) ($data['chat_id'] ?? '') === '888999'
                && str_contains((string) ($data['text'] ?? ''), '<blockquote>')
                && str_contains((string) $markupJson, '✓ 🥾 Горы');
        });

        // 2. Tour itinerary & included/excluded view
        $this->postWebhook([
            'update_id' => 91,
            'callback_query' => [
                'id' => 'cb-itin-1',
                'from' => ['id' => 888999, 'first_name' => 'Виктор'],
                'message' => ['message_id' => 91, 'chat' => ['id' => 888999, 'type' => 'private'], 'photo' => [['file_id' => 'abc']]],
                'data' => "tour:itinerary:{$tour->id}",
            ],
        ])->assertStatus(200);

        Http::assertSent(function (HttpClientRequest $req): bool {
            $data = $req->data();
            $text = (string) ($data['text'] ?? '');

            return str_contains($req->url(), '/sendMessage')
                && (string) ($data['chat_id'] ?? '') === '888999'
                && str_contains($text, 'Программа и условия')
                && str_contains($text, 'Включено в стоимость')
                && str_contains($text, 'Русскоязычный гид')
                && str_contains($text, 'Оплачивается отдельно')
                && str_contains($text, 'Обед в ресторане');
        });

        // 3. Wizard step 1 -> step 2 visual progress bars
        $this->postWebhook([
            'update_id' => 92,
            'callback_query' => [
                'id' => 'cb-prog-1',
                'from' => ['id' => 888999, 'first_name' => 'Виктор'],
                'message' => ['message_id' => 92, 'chat' => ['id' => 888999, 'type' => 'private']],
                'data' => "book:tour:{$tour->id}",
            ],
        ])->assertStatus(200);

        Http::assertSent(function (HttpClientRequest $req): bool {
            $data = $req->data();
            $text = (string) ($data['text'] ?? '');

            return (string) ($data['chat_id'] ?? '') === '888999'
                && str_contains($text, '▰▱▱▱▱')
                && str_contains($text, 'Шаг 1 из 5');
        });

        $this->postWebhook([
            'update_id' => 93,
            'callback_query' => [
                'id' => 'cb-prog-2',
                'from' => ['id' => 888999, 'first_name' => 'Виктор'],
                'message' => ['message_id' => 93, 'chat' => ['id' => 888999, 'type' => 'private']],
                'data' => 'book:date:flexible',
            ],
        ])->assertStatus(200);

        Http::assertSent(function (HttpClientRequest $req): bool {
            $data = $req->data();
            $text = (string) ($data['text'] ?? '');

            return (string) ($data['chat_id'] ?? '') === '888999'
                && str_contains($text, '▰▰▱▱▱')
                && str_contains($text, 'Шаг 2 из 5')
                && str_contains($text, '<blockquote>');
        });
    }
}
