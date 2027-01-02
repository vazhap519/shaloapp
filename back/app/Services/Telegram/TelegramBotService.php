<?php

namespace App\Services\Telegram;

use App\Models\Faq;
use App\Models\Inquiry;
use App\Models\Post;
use App\Models\Review;
use App\Models\Setting;
use App\Models\TelegramBotSession;
use App\Models\Tour;
use App\Services\InquiryService;
use App\Services\MediaUrlResolver;
use App\Services\TelegramNotifier;

final class TelegramBotService
{
    public const BOT_COMMANDS = [
        ['command' => 'start', 'description' => 'Главное меню и подбор тура'],
        ['command' => 'tours', 'description' => 'Каталог туров по Грузии'],
        ['command' => 'book', 'description' => 'Оставить заявку / забронировать'],
        ['command' => 'blog', 'description' => 'Полезные статьи и гид по Грузии'],
        ['command' => 'faq', 'description' => 'Частые вопросы (FAQ)'],
        ['command' => 'contacts', 'description' => 'Контакты и мессенджеры'],
        ['command' => 'cancel', 'description' => 'Отменить текущее оформление'],
    ];

    private const DIVIDER = '━━━━━━━━━━━━━━━━━━';

    private const CATEGORY_LABELS = [
        'all' => 'Все туры по Грузии',
        'oneday' => 'Однодневные туры',
        'multiday' => 'Многодневные экспедиции',
        'wine' => 'Винные и гастро-туры',
        'mountain' => 'Горы и трекинг',
    ];

    public function __construct(
        private readonly TelegramApiClient $client = new TelegramApiClient(),
        private readonly InquiryService $inquiryService = new InquiryService(),
        private readonly TelegramNotifier $notifier = new TelegramNotifier(),
    ) {}

    /**
     * @param  array<string, mixed>  $update
     */
    public function handleUpdate(array $update): void
    {
        if (isset($update['callback_query']) && is_array($update['callback_query'])) {
            $this->handleCallbackQuery($update['callback_query']);
            return;
        }

        if (isset($update['message']) && is_array($update['message'])) {
            $this->handleMessage($update['message']);
        }
    }

    /**
     * @param  array<string, mixed>  $message
     */
    private function handleMessage(array $message): void
    {
        $chatId = (string) ($message['chat']['id'] ?? '');
        if ($chatId === '') {
            return;
        }

        $text = trim((string) ($message['text'] ?? ''));
        if ($text === '') {
            return;
        }

        $from = is_array($message['from'] ?? null) ? $message['from'] : [];
        $session = TelegramBotSession::forChat(
            $chatId,
            isset($from['username']) ? (string) $from['username'] : null,
            isset($from['first_name']) ? (string) $from['first_name'] : null,
        );

        $isAdmin = $this->isAdminChat($chatId);

        if (str_starts_with($text, '/')) {
            $parts = preg_split('/\s+/', $text, 2) ?: [$text];
            $rawCommand = $parts[0] ?? $text;
            $argument = trim((string) ($parts[1] ?? ''));
            $command = strtolower((string) preg_replace('/@.*$/', '', $rawCommand));
            $this->handleCommand($command, $argument, $session, $isAdmin);
            return;
        }

        $this->handleWizardText($session, $text, $isAdmin);
    }

    private function handleCommand(string $command, string $argument, TelegramBotSession $session, bool $isAdmin): void
    {
        $chatId = $session->chat_id;

        if ($command === '/start' && $argument !== '') {
            $this->handleStartDeepLink($argument, $session, $isAdmin);
            return;
        }

        match ($command) {
            '/start' => $this->sendMainMenu($session, $isAdmin, 0, false, true),
            '/tours' => $this->sendToursByCategory($chatId, 'all'),
            '/book' => $this->startBookingWizard($session, null),
            '/blog' => $this->sendBlogMenu($chatId),
            '/faq' => $this->sendFaqMenu($chatId),
            '/contacts' => $this->sendContacts($chatId),
            '/cancel' => $this->cancelBookingWizard($session),
            '/admin' => $isAdmin
                ? $this->sendAdminPanel($chatId)
                : $this->sendUnauthorizedAdminReply($chatId),
            '/stats' => $isAdmin
                ? $this->sendAdminStats($chatId)
                : $this->sendUnauthorizedAdminReply($chatId),
            '/inquiries' => $isAdmin
                ? $this->sendAdminInquiries($chatId)
                : $this->sendUnauthorizedAdminReply($chatId),
            default => $this->sendMainMenu($session, $isAdmin, 0, false, true),
        };
    }

    private function handleStartDeepLink(string $argument, TelegramBotSession $session, bool $isAdmin): void
    {
        $session->reset();

        if (str_starts_with($argument, 'tour_')) {
            $identifier = trim(substr($argument, strlen('tour_')));
            if ($identifier !== '') {
                $tour = ctype_digit($identifier)
                    ? Tour::query()->active()->find((int) $identifier)
                    : Tour::query()->active()->where('slug', $identifier)->first();

                if ($tour !== null) {
                    $this->sendTourDetails($session->chat_id, $tour->id);
                    return;
                }
            }
        }

        $this->sendMainMenu($session, $isAdmin, 0, false, true);
    }

    /**
     * @param  array<string, mixed>  $callbackQuery
     */
    private function handleCallbackQuery(array $callbackQuery): void
    {
        $callbackId = (string) ($callbackQuery['id'] ?? '');
        $data = trim((string) ($callbackQuery['data'] ?? ''));
        $message = is_array($callbackQuery['message'] ?? null) ? $callbackQuery['message'] : [];
        $chatId = (string) ($message['chat']['id'] ?? '');
        $messageId = (int) ($message['message_id'] ?? 0);
        $isPhotoMessage = isset($message['photo']) || isset($message['caption']);

        if ($chatId === '' || $data === '') {
            if ($callbackId !== '') {
                $this->client->answerCallbackQuery($callbackId);
            }
            return;
        }

        $from = is_array($callbackQuery['from'] ?? null) ? $callbackQuery['from'] : [];
        $session = TelegramBotSession::forChat(
            $chatId,
            isset($from['username']) ? (string) $from['username'] : null,
            isset($from['first_name']) ? (string) $from['first_name'] : null,
        );
        $isAdmin = $this->isAdminChat($chatId);

        if (str_starts_with($data, 'adm:')) {
            $this->handleAdminCallback($data, $chatId, $messageId, $isPhotoMessage, $callbackId, $isAdmin);
            return;
        }

        if ($callbackId !== '') {
            $this->client->answerCallbackQuery($callbackId);
        }

        if ($data === 'menu:main') {
            $this->sendMainMenu($session, $isAdmin, $messageId, $isPhotoMessage, false);
            return;
        }

        if ($data === 'menu:faq') {
            $this->sendFaqMenu($chatId, $messageId, $isPhotoMessage);
            return;
        }

        if ($data === 'menu:contacts') {
            $this->sendContacts($chatId, $messageId, $isPhotoMessage);
            return;
        }

        if ($data === 'menu:blog') {
            $this->sendBlogMenu($chatId, $messageId, $isPhotoMessage);
            return;
        }

        if (str_starts_with($data, 'blog:show:')) {
            $postId = (int) substr($data, strlen('blog:show:'));
            $this->sendBlogPost($chatId, $postId);
            return;
        }

        if (str_starts_with($data, 'faq:show:')) {
            $faqId = (int) substr($data, strlen('faq:show:'));
            $this->sendFaqAnswer($chatId, $faqId, $messageId, $isPhotoMessage);
            return;
        }

        if (str_starts_with($data, 'tours:cat:')) {
            $category = substr($data, strlen('tours:cat:'));
            $this->sendToursByCategory($chatId, $category !== '' ? $category : 'all', $messageId, $isPhotoMessage);
            return;
        }

        if (str_starts_with($data, 'tour:itinerary:')) {
            $tourId = (int) substr($data, strlen('tour:itinerary:'));
            $this->sendTourItinerary($chatId, $tourId, $messageId, $isPhotoMessage);
            return;
        }

        if (str_starts_with($data, 'tour:gallery:')) {
            $parts = explode(':', $data);
            $this->sendTourGallery($chatId, (int) $parts[2], max(0, (int) ($parts[3] ?? 0)));
            return;
        }

        if (str_starts_with($data, 'tour:show:')) {
            $tourId = (int) substr($data, strlen('tour:show:'));
            $this->sendTourDetails($chatId, $tourId);
            return;
        }

        if ($data === 'book:custom') {
            $this->startBookingWizard($session, null);
            return;
        }

        if (str_starts_with($data, 'book:tour:')) {
            $tourId = (int) substr($data, strlen('book:tour:'));
            $this->startBookingWizard($session, $tourId);
            return;
        }

        if ($data === 'book:cancel') {
            $this->cancelBookingWizard($session);
            return;
        }

        if ($data === 'book:date:flexible' && $session->step === TelegramBotSession::STEP_BOOKING_DATE) {
            $this->handleWizardDate($session, 'Пока не определился');
            return;
        }

        if (str_starts_with($data, 'book:guests:') && $session->step === TelegramBotSession::STEP_BOOKING_GUESTS) {
            $guests = (int) substr($data, strlen('book:guests:'));
            $this->handleWizardGuests($session, $guests);
            return;
        }

        if (str_starts_with($data, 'book:vehicle:') && $session->step === TelegramBotSession::STEP_BOOKING_VEHICLE) {
            $this->handleWizardVehicle($session, substr($data, strlen('book:vehicle:')));
            return;
        }

        if ($data === 'book:use_name' && $session->step === TelegramBotSession::STEP_BOOKING_NAME) {
            $name = trim((string) ($session->first_name ?? ''));
            if (mb_strlen($name) >= 2) {
                $this->handleWizardName($session, $name);
            }
            return;
        }

        if ($data === 'book:use_username' && $session->step === TelegramBotSession::STEP_BOOKING_CONTACT) {
            $username = trim((string) ($session->username ?? ''));
            if ($username !== '') {
                $this->handleWizardContact($session, '@' . ltrim($username, '@'));
            }
            return;
        }

        if ($data === 'book:skip_comment' && $session->step === TelegramBotSession::STEP_BOOKING_COMMENT) {
            $this->completeBookingWizard($session, null);
        }
    }

    private function handleAdminCallback(
        string $data,
        string $chatId,
        int $messageId,
        bool $isPhotoMessage,
        string $callbackId,
        bool $isAdmin
    ): void {
        if (! $isAdmin) {
            if ($callbackId !== '') {
                $this->client->answerCallbackQuery($callbackId, '⛔ Нет доступа', true);
            }
            return;
        }

        if ($data === 'adm:panel') {
            if ($callbackId !== '') {
                $this->client->answerCallbackQuery($callbackId);
            }
            $this->sendAdminPanel($chatId, $messageId, $isPhotoMessage);
            return;
        }

        if ($data === 'adm:stats') {
            if ($callbackId !== '') {
                $this->client->answerCallbackQuery($callbackId);
            }
            $this->sendAdminStats($chatId, $messageId, $isPhotoMessage);
            return;
        }

        if ($data === 'adm:inquiries') {
            if ($callbackId !== '') {
                $this->client->answerCallbackQuery($callbackId);
            }
            $this->sendAdminInquiries($chatId, $messageId, $isPhotoMessage);
            return;
        }

        if (str_starts_with($data, 'adm:inq:')) {
            if ($callbackId !== '') {
                $this->client->answerCallbackQuery($callbackId);
            }
            $inquiryId = (int) substr($data, strlen('adm:inq:'));
            $inquiry = Inquiry::query()->with('tour:id,title,price,currency,price_type,vehicle_options')->find($inquiryId);
            if ($inquiry === null) {
                $this->sendOrEditMessage($chatId, $messageId, $isPhotoMessage, "Заявка #{$inquiryId} не найдена.");
                return;
            }
            $keyboard = $this->notifier->buildAdminStatusKeyboard($inquiry);
            $keyboard['inline_keyboard'][] = [
                ['text' => '⬅️ К списку заявок', 'callback_data' => 'adm:inquiries'],
                ['text' => '🏠 Меню', 'callback_data' => 'menu:main'],
            ];
            $this->sendOrEditMessage(
                $chatId,
                $messageId,
                $isPhotoMessage,
                $this->notifier->formatInquiryMessage($inquiry),
                $keyboard,
            );
            return;
        }

        if (preg_match('/^adm:st:(\d+):(in_progress|confirmed|closed)$/', $data, $matches) === 1) {
            $inquiryId = (int) $matches[1];
            $newStatus = $matches[2];
            $inquiry = Inquiry::query()->with('tour:id,title,price,currency,price_type,vehicle_options')->find($inquiryId);

            if ($inquiry === null) {
                if ($callbackId !== '') {
                    $this->client->answerCallbackQuery($callbackId, 'Заявка не найдена', true);
                }
                return;
            }

            $inquiry->update(['status' => $newStatus]);
            $inquiry->refresh();

            $statusLabel = Inquiry::STATUS_LABELS[$newStatus] ?? $newStatus;
            if ($callbackId !== '') {
                $this->client->answerCallbackQuery($callbackId, "Статус обновлён: {$statusLabel}");
            }

            if ($messageId > 0) {
                $this->client->editMessageText(
                    $chatId,
                    $messageId,
                    $this->notifier->formatInquiryMessage($inquiry),
                    $this->notifier->buildAdminStatusKeyboard($inquiry),
                );
            }
            return;
        }

        if ($callbackId !== '') {
            $this->client->answerCallbackQuery($callbackId);
        }
    }

    private function sendMainMenu(
        TelegramBotSession $session,
        bool $isAdmin,
        int $messageId = 0,
        bool $isPhotoMessage = false,
        bool $withHeroPhoto = false
    ): void {
        $session->reset();
        $setting = $this->readSettings();
        $siteName = $this->escape((string) ($setting?->site_name ?: 'ShaloTours'));
        $tagline = trim((string) ($setting?->site_tagline ?? 'Georgia Travel'));
        $subtitle = trim((string) ($setting?->hero_subtitle ?? ''));

        $lines = [
            "🇬🇪 <b>Добро пожаловать в {$siteName}!</b>",
        ];

        if ($tagline !== '') {
            $lines[] = '<i>' . $this->escape($tagline) . '</i>';
        }

        $lines[] = self::DIVIDER;
        $lines[] = '<blockquote>' . $this->escape(
            $subtitle !== ''
                ? $subtitle
                : 'Авторские групповые и индивидуальные туры по всей Грузии на русском языке.'
        ) . '</blockquote>';
        $lines[] = '';
        $lines[] = '⭐ <b>4.98</b> рейтинг  ·  🚐 Мини-группы  ·  💳 Оплата на месте в <b>₾</b>';

        $frontendUrl = $this->frontendUrl();
        if (! $this->isPublicHttpsUrl($frontendUrl)) {
            $lines[] = '🌐 Сайт: ' . $this->escape($frontendUrl);
        }

        $keyboard = [
            [['text' => '🗺 Все туры по Грузии', 'callback_data' => 'tours:cat:all']],
            [
                ['text' => '🏔 Однодневные', 'callback_data' => 'tours:cat:oneday'],
                ['text' => '⛰ Многодневные', 'callback_data' => 'tours:cat:multiday'],
            ],
            [
                ['text' => '🍷 Винные', 'callback_data' => 'tours:cat:wine'],
                ['text' => '🥾 Горы и трекинг', 'callback_data' => 'tours:cat:mountain'],
            ],
            [['text' => '✨ Подобрать индивидуальный тур', 'callback_data' => 'book:custom']],
            [
                ['text' => '📰 Гид и статьи', 'callback_data' => 'menu:blog'],
                ['text' => '❓ Частые вопросы', 'callback_data' => 'menu:faq'],
            ],
            [['text' => '📞 Контакты', 'callback_data' => 'menu:contacts']],
        ];

        if ($this->isPublicHttpsUrl($frontendUrl)) {
            $keyboard[] = [['text' => '🌐 Открыть сайт', 'url' => $frontendUrl]];
        }

        if ($isAdmin) {
            $keyboard[] = [['text' => '🛠 Админ-панель', 'callback_data' => 'adm:panel']];
        }

        $text = implode("\n", $lines);
        $markup = ['inline_keyboard' => $keyboard];

        if ($withHeroPhoto && $messageId === 0 && $setting !== null) {
            $localHero = $setting->getFirstMedia('hero_image')?->getPath('webp');
            $heroUrl = MediaUrlResolver::fromModelSingle($setting, 'hero_image', 'webp', $setting->hero_image);

            if ((is_string($localHero) && is_file($localHero)) || $this->isPublicHttpsUrl($heroUrl)) {
                $this->client->sendPhoto(
                    $session->chat_id,
                    $localHero,
                    $heroUrl,
                    $this->truncateTelegramCaption($text, 990),
                    $markup,
                );
                return;
            }
        }

        $this->sendOrEditMessage($session->chat_id, $messageId, $isPhotoMessage, $text, $markup);
    }

    private function sendToursByCategory(
        string $chatId,
        string $category,
        int $messageId = 0,
        bool $isPhotoMessage = false
    ): void {
        $normalizedCategory = array_key_exists($category, self::CATEGORY_LABELS) ? $category : 'all';
        $categoryTitle = self::CATEGORY_LABELS[$normalizedCategory];

        $tours = Tour::query()
            ->active()
            ->ordered()
            ->when(
                $normalizedCategory !== 'all',
                fn ($query) => $query->where('category', $normalizedCategory)
            )
            ->get();

        if ($tours->isEmpty()) {
            $this->sendOrEditMessage(
                $chatId,
                $messageId,
                $isPhotoMessage,
                "🗺 <b>{$this->escape($categoryTitle)}</b>\n" . self::DIVIDER . "\n<blockquote>По выбранной категории маршруты скоро появятся. Выберите другую категорию или закажите индивидуальный тур:</blockquote>",
                [
                    'inline_keyboard' => [
                        [['text' => '🗺 Все туры по Грузии', 'callback_data' => 'tours:cat:all']],
                        [['text' => '✨ Индивидуальный подбор', 'callback_data' => 'book:custom']],
                        [['text' => '🏠 Главное меню', 'callback_data' => 'menu:main']],
                    ],
                ]
            );
            return;
        }

        $previewLines = [];
        $keyboard = [];

        foreach ($tours as $index => $tour) {
            $num = $index + 1;
            $price = (float) $tour->price;
            $currency = (string) ($tour->currency ?: '₾');
            $escapedCurrency = $this->escape($currency);
            $ratingText = (float) $tour->rating > 0 ? ' · ⭐ ' . number_format((float) $tour->rating, 2, '.', '') : '';
            $duration = $this->escape((string) $tour->duration_days);

            $previewLines[] = "<b>{$num}.</b> " . $this->escape((string) $tour->title)
                . "\n    ⏱ {$duration} · 💰 <b>{$escapedCurrency}{$price}</b> {$tour->priceUnit()}{$ratingText}";

            $btnLabel = "{$num}. " . $this->truncateText((string) $tour->title, 34) . " · {$currency}{$price} {$tour->priceUnit()}";
            $keyboard[] = [['text' => $btnLabel, 'callback_data' => "tour:show:{$tour->id}"]];
        }

        $filterBadge = fn (string $cat, string $label): string => $normalizedCategory === $cat ? "✓ {$label}" : $label;

        $keyboard[] = [
            ['text' => $filterBadge('all', 'Все'), 'callback_data' => 'tours:cat:all'],
            ['text' => $filterBadge('oneday', '1 день'), 'callback_data' => 'tours:cat:oneday'],
            ['text' => $filterBadge('multiday', 'Много дн.'), 'callback_data' => 'tours:cat:multiday'],
        ];
        $keyboard[] = [
            ['text' => $filterBadge('wine', '🍷 Винные'), 'callback_data' => 'tours:cat:wine'],
            ['text' => $filterBadge('mountain', '🥾 Горы'), 'callback_data' => 'tours:cat:mountain'],
            ['text' => '🏠 Меню', 'callback_data' => 'menu:main'],
        ];

        $text = implode("\n", [
            "🗺 <b>{$this->escape($categoryTitle)}</b>  ·  <i>{$tours->count()} маршрутов</i>",
            self::DIVIDER,
            '<blockquote>' . implode("\n\n", array_slice($previewLines, 0, 8)) . '</blockquote>',
            '',
            '👇 Нажмите на тур ниже для фото, программы и бронирования:',
        ]);

        $this->sendOrEditMessage($chatId, $messageId, $isPhotoMessage, $text, ['inline_keyboard' => $keyboard]);
    }

    private function sendTourDetails(string $chatId, int $tourId): void
    {
        $tour = Tour::query()->active()->find($tourId);
        if ($tour === null) {
            $this->client->sendMessage(
                $chatId,
                'Этот тур временно недоступен. Посмотрите весь актуальный каталог:',
                [
                    'inline_keyboard' => [
                        [['text' => '🗺 Все туры', 'callback_data' => 'tours:cat:all']],
                        [['text' => '🏠 Главное меню', 'callback_data' => 'menu:main']],
                    ],
                ]
            );
            return;
        }

        $price = (float) $tour->price;
        $rawCurrency = (string) ($tour->currency ?: '₾');
        $currency = $this->escape($rawCurrency);

        $badges = array_values(array_filter([
            filled($tour->badge) ? (string) $tour->badge : null,
            filled($tour->secondary_badge) ? (string) $tour->secondary_badge : null,
        ]));

        $lines = [];
        if ($badges !== []) {
            $lines[] = '🔥 <i>' . $this->escape(implode(' · ', $badges)) . '</i>';
        }

        $lines[] = '🏔 <b>' . $this->escape((string) $tour->title) . '</b>';

        $specs = [
            "💰 <b>Цена:</b> {$currency}{$price} {$tour->priceUnit()}",
            '⏱ <b>Длительность:</b> ' . $this->escape((string) $tour->duration_days),
        ];

        if (filled($tour->region)) {
            $specs[] = '📍 <b>Регион:</b> ' . $this->escape((string) $tour->region);
        }
        if (filled($tour->group_size)) {
            $specs[] = '👥 <b>Группа:</b> ' . $this->escape((string) $tour->group_size);
        }
        if ((float) $tour->rating > 0) {
            $ratingText = number_format((float) $tour->rating, 2, '.', '');
            $reviewsSuffix = $tour->reviews_count > 0 ? " ({$tour->reviews_count} отзывов)" : '';
            $specs[] = "⭐ <b>Рейтинг:</b> {$ratingText}{$reviewsSuffix}";
        }

        $lines[] = '<blockquote>' . implode("\n", $specs) . '</blockquote>';

        if (filled($tour->short_description)) {
            $lines[] = $this->escape($this->truncateText((string) $tour->short_description, 220));
        }

        $highlights = is_array($tour->highlights) ? array_slice($tour->highlights, 0, 4) : [];
        if ($highlights !== []) {
            $lines[] = '';
            $lines[] = '✨ <b>Главное в маршруте:</b>';
            foreach ($highlights as $highlight) {
                $lines[] = '• ' . $this->escape($this->truncateText((string) $highlight, 65));
            }
        }

        $frontendTourUrl = rtrim($this->frontendUrl(), '/') . '/tours/' . $tour->slug;
        if (! $this->isPublicHttpsUrl($frontendTourUrl)) {
            $lines[] = '';
            $lines[] = '🔗 ' . $this->escape($frontendTourUrl);
        }

        $caption = $this->truncateTelegramCaption(implode("\n", $lines), 950);

        $galleryMediaCount = $tour->getMedia('gallery')->count();
        $galleryArrayCount = is_array($tour->gallery) ? count($tour->gallery) : 0;
        $galleryCount = $galleryMediaCount > 0 ? $galleryMediaCount : $galleryArrayCount;

        $keyboard = [
            [['text' => "✅ Забронировать · {$rawCurrency}{$price} {$tour->priceUnit()}", 'callback_data' => "book:tour:{$tour->id}"]],
        ];

        $secondRow = [['text' => '📋 Программа и условия', 'callback_data' => "tour:itinerary:{$tour->id}"]];
        if ($galleryCount > 0) {
            $secondRow[] = ['text' => "📸 Все фото ({$galleryCount})", 'callback_data' => "tour:gallery:{$tour->id}"];
        }
        $keyboard[] = $secondRow;

        if ($this->isPublicHttpsUrl($frontendTourUrl)) {
            $keyboard[] = [['text' => '🌐 Подробнее на сайте', 'url' => $frontendTourUrl]];
        }

        $keyboard[] = [
            ['text' => '⬅️ Все туры', 'callback_data' => 'tours:cat:all'],
            ['text' => '🏠 Меню', 'callback_data' => 'menu:main'],
        ];

        $localPath = $tour->getFirstMedia('main_image')?->getPath('webp');
        $photoUrl = MediaUrlResolver::fromModelSingle($tour, 'main_image', 'webp', $tour->main_image);

        $this->client->sendPhoto(
            $chatId,
            $localPath,
            $photoUrl,
            $caption,
            ['inline_keyboard' => $keyboard],
        );
    }

    private function sendTourItinerary(
        string $chatId,
        int $tourId,
        int $messageId = 0,
        bool $isPhotoMessage = false
    ): void {
        $tour = Tour::query()->active()->find($tourId);
        if ($tour === null) {
            $this->sendToursByCategory($chatId, 'all', $messageId, $isPhotoMessage);
            return;
        }

        $lines = [
            '📋 <b>Программа и условия: ' . $this->escape((string) $tour->title) . '</b>',
            self::DIVIDER,
        ];

        $itinerary = is_array($tour->itinerary) ? array_slice($tour->itinerary, 0, 10) : [];
        if ($itinerary !== []) {
            $lines[] = '🗓 <b>Программа маршрута:</b>';
            $stepLines = [];
            foreach ($itinerary as $index => $step) {
                if (! is_array($step)) {
                    continue;
                }
                $day = trim((string) ($step['day_number'] ?? ''));
                $stepTitle = trim((string) ($step['title'] ?? ''));
                $stepDesc = trim((string) ($step['description'] ?? ''));
                $prefix = $day !== '' ? "<b>{$this->escape($day)}</b> · " : '<b>' . ($index + 1) . '.</b> ';
                $entry = $prefix . $this->escape($this->truncateText($stepTitle, 90));
                if ($stepDesc !== '') {
                    $entry .= "\n  <i>" . $this->escape($this->truncateText($stepDesc, 140)) . '</i>';
                }
                $stepLines[] = $entry;
            }
            if ($stepLines !== []) {
                $lines[] = '<blockquote>' . implode("\n", $stepLines) . '</blockquote>';
            }
        }

        $included = is_array($tour->included) ? array_slice($tour->included, 0, 8) : [];
        if ($included !== []) {
            $lines[] = '';
            $lines[] = '✅ <b>Включено в стоимость:</b>';
            $incLines = array_map(
                fn ($item): string => '• ' . $this->escape($this->truncateText((string) $item, 100)),
                $included
            );
            $lines[] = '<blockquote>' . implode("\n", $incLines) . '</blockquote>';
        }

        $excluded = is_array($tour->excluded) ? array_slice($tour->excluded, 0, 6) : [];
        if ($excluded !== []) {
            $lines[] = '';
            $lines[] = '➖ <b>Оплачивается отдельно:</b>';
            $excLines = array_map(
                fn ($item): string => '• ' . $this->escape($this->truncateText((string) $item, 100)),
                $excluded
            );
            $lines[] = '<blockquote>' . implode("\n", $excLines) . '</blockquote>';
        }

        if ($itinerary === [] && $included === [] && $excluded === []) {
            $lines[] = '<blockquote>Подробное расписание уточняйте при бронировании — наш гид адаптирует маршрут под ваши пожелания.</blockquote>';
        }

        $text = $this->truncateTelegramCaption(implode("\n", $lines), 3900);
        $rawCurrency = (string) ($tour->currency ?: '₾');
        $price = (float) $tour->price;

        $this->sendOrEditMessage($chatId, $messageId, $isPhotoMessage, $text, [
            'inline_keyboard' => [
                [['text' => "✅ Забронировать · {$rawCurrency}{$price} {$tour->priceUnit()}", 'callback_data' => "book:tour:{$tour->id}"]],
                [
                    ['text' => '⬅️ Назад к туру', 'callback_data' => "tour:show:{$tour->id}"],
                    ['text' => '🏠 Меню', 'callback_data' => 'menu:main'],
                ],
            ],
        ]);
    }

    private function sendTourGallery(string $chatId, int $tourId, int $offset): void
    {
        $tour = Tour::query()->active()->find($tourId);
        if ($tour === null) {
            $this->client->sendMessage($chatId, 'Тур не найден.', [
                'inline_keyboard' => [[['text' => '🗺 Все туры', 'callback_data' => 'tours:cat:all']]],
            ]);
            return;
        }

        $mediaItems = [];
        $galleryMedia = $tour->getMedia('gallery');
        foreach ($galleryMedia as $index => $media) {
            $localPath = $media->hasGeneratedConversion('webp') ? $media->getPath('webp') : $media->getPath();
            $url = $media->hasGeneratedConversion('webp') ? $media->getUrl('webp') : $media->getUrl();
            $mediaItems[] = [
                'local_path' => is_string($localPath) && is_file($localPath) ? $localPath : null,
                'url' => MediaUrlResolver::resolve($url),
                'caption' => $index === 0 ? '📸 <b>' . $this->escape((string) $tour->title) . '</b>' : null,
            ];
        }

        if ($mediaItems === [] && is_array($tour->gallery)) {
            foreach ($tour->gallery as $index => $rawPath) {
                if (! is_string($rawPath) || trim($rawPath) === '') {
                    continue;
                }
                $mediaItems[] = [
                    'local_path' => null,
                    'url' => MediaUrlResolver::resolve($rawPath),
                    'caption' => $index === 0 ? '📸 <b>' . $this->escape((string) $tour->title) . '</b>' : null,
                ];
            }
        }

        $page = array_slice($mediaItems, $offset, 10);
        $next = $offset + count($page);
        $sent = $page !== [] ? $this->client->sendMediaGroup($chatId, $page) : null;

        if ($sent === null) {
            $this->client->sendMessage(
                $chatId,
                '📸 Дополнительные фотографии для тура «<b>' . $this->escape((string) $tour->title) . '</b>» доступны на странице тура на сайте.',
                [
                    'inline_keyboard' => [
                        [['text' => '✅ Забронировать этот тур', 'callback_data' => "book:tour:{$tour->id}"]],
                        [
                            ['text' => '⬅️ Назад к туру', 'callback_data' => "tour:show:{$tour->id}"],
                            ['text' => '🏠 Меню', 'callback_data' => 'menu:main'],
                        ],
                    ],
                ]
            );
            return;
        }

        $this->client->sendMessage(
            $chatId,
            'Понравился маршрут «<b>' . $this->escape((string) $tour->title) . '</b>»? Вы можете сразу оставить заявку:',
            [
                'inline_keyboard' => [
                    ...($next < count($mediaItems) ? [[[
                        'text' => '📸 Ещё фото · осталось '.(count($mediaItems) - $next),
                        'callback_data' => "tour:gallery:{$tour->id}:{$next}",
                    ]]] : []),
                    [['text' => '✅ Забронировать этот тур', 'callback_data' => "book:tour:{$tour->id}"]],
                    [
                        ['text' => '⬅️ Назад к туру', 'callback_data' => "tour:show:{$tour->id}"],
                        ['text' => '🏠 Меню', 'callback_data' => 'menu:main'],
                    ],
                ],
            ]
        );
    }

    private function sendBlogMenu(string $chatId, int $messageId = 0, bool $isPhotoMessage = false): void
    {
        $posts = Post::query()->published()->ordered()->limit(5)->get();

        if ($posts->isEmpty()) {
            $this->sendOrEditMessage(
                $chatId,
                $messageId,
                $isPhotoMessage,
                '📰 <b>Гид и статьи о Грузии</b>' . "\n" . self::DIVIDER . "\n<blockquote>Полезные статьи и путеводители скоро появятся здесь.</blockquote>",
                [
                    'inline_keyboard' => [
                        [['text' => '🗺 Все туры', 'callback_data' => 'tours:cat:all']],
                        [['text' => '🏠 Главное меню', 'callback_data' => 'menu:main']],
                    ],
                ]
            );
            return;
        }

        $listLines = [];
        $keyboard = [];

        foreach ($posts as $index => $post) {
            $num = $index + 1;
            $listLines[] = "<b>{$num}.</b> " . $this->escape((string) $post->title) . " <i>({$post->reading_time_minutes} мин)</i>";
            $keyboard[] = [
                [
                    'text' => "{$num}. " . $this->truncateText((string) $post->title, 44),
                    'callback_data' => "blog:show:{$post->id}",
                ],
            ];
        }

        $keyboard[] = [['text' => '🏠 Главное меню', 'callback_data' => 'menu:main']];

        $text = implode("\n", [
            '📰 <b>Гид и полезные статьи о Грузии</b>',
            self::DIVIDER,
            '<blockquote>' . implode("\n", $listLines) . '</blockquote>',
            '',
            '👇 Выберите статью для чтения:',
        ]);

        $this->sendOrEditMessage($chatId, $messageId, $isPhotoMessage, $text, ['inline_keyboard' => $keyboard]);
    }

    private function sendBlogPost(string $chatId, int $postId): void
    {
        $post = Post::query()->published()->find($postId);
        if ($post === null) {
            $this->sendBlogMenu($chatId);
            return;
        }

        $plainBody = trim((string) preg_replace('/\s+/', ' ', strip_tags((string) ($post->content ?? ''))));
        $summary = filled($post->excerpt) ? (string) $post->excerpt : $plainBody;

        $lines = [
            '📰 <b>' . $this->escape((string) $post->title) . '</b>',
            "⏱ <i>Время чтения: {$post->reading_time_minutes} мин</i>",
            self::DIVIDER,
            '<blockquote>' . $this->escape($this->truncateText($summary, 400)) . '</blockquote>',
        ];

        if ($plainBody !== '' && $plainBody !== $summary) {
            $lines[] = '';
            $lines[] = $this->escape($this->truncateText($plainBody, 340));
        }

        $articleUrl = rtrim($this->frontendUrl(), '/') . '/blog/' . $post->slug;
        if (! $this->isPublicHttpsUrl($articleUrl)) {
            $lines[] = '';
            $lines[] = '🔗 ' . $this->escape($articleUrl);
        }

        $caption = $this->truncateTelegramCaption(implode("\n", $lines), 950);

        $keyboard = [];
        if ($this->isPublicHttpsUrl($articleUrl)) {
            $keyboard[] = [['text' => '🌐 Читать полностью на сайте', 'url' => $articleUrl]];
        }
        $keyboard[] = [['text' => '🗺 Выбрать тур по Грузии', 'callback_data' => 'tours:cat:all']];
        $keyboard[] = [
            ['text' => '⬅️ К статьям', 'callback_data' => 'menu:blog'],
            ['text' => '🏠 Меню', 'callback_data' => 'menu:main'],
        ];

        $localPath = $post->getFirstMedia('cover_image')?->getPath('webp');
        $photoUrl = MediaUrlResolver::fromModelSingle($post, 'cover_image', 'webp', $post->cover_image);

        $this->client->sendPhoto(
            $chatId,
            $localPath,
            $photoUrl,
            $caption,
            ['inline_keyboard' => $keyboard],
        );
    }

    private function sendFaqMenu(string $chatId, int $messageId = 0, bool $isPhotoMessage = false): void
    {
        $faqs = Faq::query()->active()->ordered()->limit(6)->get();

        if ($faqs->isEmpty()) {
            $this->sendOrEditMessage(
                $chatId,
                $messageId,
                $isPhotoMessage,
                '❓ <b>Частые вопросы</b>' . "\n" . self::DIVIDER . "\n<blockquote>Раздел скоро пополнится. Вы можете задать любой вопрос напрямую нашим гидам.</blockquote>",
                [
                    'inline_keyboard' => [
                        [['text' => '✨ Задать вопрос', 'callback_data' => 'book:custom']],
                        [['text' => '🏠 Главное меню', 'callback_data' => 'menu:main']],
                    ],
                ]
            );
            return;
        }

        $listLines = [];
        $keyboard = [];

        foreach ($faqs as $index => $faq) {
            $num = $index + 1;
            $listLines[] = "<b>{$num}.</b> " . $this->escape((string) $faq->question);
            $keyboard[] = [
                [
                    'text' => "{$num}. " . $this->truncateText((string) $faq->question, 46),
                    'callback_data' => "faq:show:{$faq->id}",
                ],
            ];
        }

        $keyboard[] = [['text' => '🏠 Главное меню', 'callback_data' => 'menu:main']];

        $text = implode("\n", [
            '❓ <b>Частые вопросы (FAQ)</b>',
            self::DIVIDER,
            '<blockquote>' . implode("\n", $listLines) . '</blockquote>',
            '',
            '👇 Нажмите на вопрос, чтобы открыть ответ:',
        ]);

        $this->sendOrEditMessage($chatId, $messageId, $isPhotoMessage, $text, ['inline_keyboard' => $keyboard]);
    }

    private function sendFaqAnswer(
        string $chatId,
        int $faqId,
        int $messageId = 0,
        bool $isPhotoMessage = false
    ): void {
        $faq = Faq::query()->active()->find($faqId);
        if ($faq === null) {
            $this->sendFaqMenu($chatId, $messageId, $isPhotoMessage);
            return;
        }

        $text = implode("\n", [
            '❓ <b>' . $this->escape((string) $faq->question) . '</b>',
            self::DIVIDER,
            '<blockquote>' . $this->escape((string) $faq->answer) . '</blockquote>',
        ]);

        $this->sendOrEditMessage($chatId, $messageId, $isPhotoMessage, $text, [
            'inline_keyboard' => [
                [['text' => '✨ Оставить заявку / Вопрос', 'callback_data' => 'book:custom']],
                [
                    ['text' => '⬅️ К вопросам', 'callback_data' => 'menu:faq'],
                    ['text' => '🏠 Меню', 'callback_data' => 'menu:main'],
                ],
            ],
        ]);
    }

    private function sendContacts(string $chatId, int $messageId = 0, bool $isPhotoMessage = false): void
    {
        $setting = $this->readSettings();
        $siteName = $this->escape((string) ($setting?->site_name ?: 'ShaloTours'));
        $details = [];
        if (filled($setting?->phone)) {
            $details[] = '📱 <b>Телефон:</b> <code>'.$this->escape($setting->phone).'</code>';
        }
        if (filled($setting?->email)) {
            $details[] = '✉️ <b>Email:</b> '.$this->escape($setting->email);
        }
        if (filled($setting?->working_hours)) {
            $details[] = '🕒 <b>Режим работы:</b> '.$this->escape($setting->working_hours);
        }
        if (filled($setting?->address)) {
            $details[] = '📍 <b>Формат:</b> '.$this->escape($setting->address);
        }

        $lines = ["📞 <b>Контакты {$siteName}</b>", self::DIVIDER];
        if ($details !== []) {
            $lines[] = '<blockquote>'.implode("\n", $details).'</blockquote>';
        }
        $lines[] = '';
        $lines[] = '💬 Оставьте заявку здесь, и мы свяжемся с вами.';
        $text = implode("\n", $lines);

        $keyboard = [];
        $whatsappUrl = trim((string) ($setting?->whatsapp_url ?? ''));
        $telegramUrl = trim((string) ($setting?->telegram_url ?? ''));

        $messengerButtons = [];
        if ($this->isPublicHttpsUrl($whatsappUrl)) {
            $messengerButtons[] = ['text' => '💬 WhatsApp', 'url' => $whatsappUrl];
        }
        if ($this->isPublicHttpsUrl($telegramUrl)) {
            $messengerButtons[] = ['text' => '✈️ Telegram', 'url' => $telegramUrl];
        }
        if ($messengerButtons !== []) {
            $keyboard[] = $messengerButtons;
        }

        $keyboard[] = [['text' => '✨ Оставить заявку', 'callback_data' => 'book:custom']];
        $keyboard[] = [['text' => '🏠 Главное меню', 'callback_data' => 'menu:main']];

        $this->sendOrEditMessage($chatId, $messageId, $isPhotoMessage, $text, ['inline_keyboard' => $keyboard]);
    }

    private function startBookingWizard(TelegramBotSession $session, ?int $tourId): void
    {
        $tour = $tourId !== null ? Tour::query()->active()->find($tourId) : null;

        if ($tourId !== null && $tour === null) {
            $this->client->sendMessage(
                $session->chat_id,
                'Выбранный тур не найден или временно недоступен. Вы можете выбрать другой маршрут или заказать индивидуальный подбор.',
                [
                    'inline_keyboard' => [
                        [['text' => '🗺 Все туры', 'callback_data' => 'tours:cat:all']],
                        [['text' => '✨ Индивидуальный подбор', 'callback_data' => 'book:custom']],
                    ],
                ]
            );
            return;
        }

        $payload = [
            'tour_id' => $tour?->id,
            'tour_title' => $tour?->title ?? 'Индивидуальный подбор маршрута по Грузии',
        ];
        $session->setStep(TelegramBotSession::STEP_BOOKING_DATE, $payload);

        $header = $this->formatWizardHeader(1, 'Дата поездки', $payload);

        $this->client->sendMessage(
            $session->chat_id,
            "{$header}\n\nНапишите желаемую дату или месяц поездки (например, <i>15 мая</i> или <i>12–18 октября</i>):",
            [
                'inline_keyboard' => [
                    [['text' => '📅 Пока не определился', 'callback_data' => 'book:date:flexible']],
                    [['text' => '❌ Отмена', 'callback_data' => 'book:cancel']],
                ],
            ]
        );
    }

    private function handleWizardText(TelegramBotSession $session, string $text, bool $isAdmin): void
    {
        match ($session->step) {
            TelegramBotSession::STEP_BOOKING_DATE => $this->handleWizardDate($session, $text),
            TelegramBotSession::STEP_BOOKING_GUESTS => $this->handleWizardGuestsText($session, $text),
            TelegramBotSession::STEP_BOOKING_VEHICLE => $this->client->sendMessage($session->chat_id, 'Выберите автомобиль кнопкой выше.'),
            TelegramBotSession::STEP_BOOKING_NAME => $this->handleWizardName($session, $text),
            TelegramBotSession::STEP_BOOKING_CONTACT => $this->handleWizardContact($session, $text),
            TelegramBotSession::STEP_BOOKING_COMMENT => $this->completeBookingWizard($session, $text),
            default => $this->sendMainMenu($session, $isAdmin),
        };
    }

    private function handleWizardDate(TelegramBotSession $session, string $dateText): void
    {
        $cleanDate = $this->truncateText($dateText, 100);
        if ($cleanDate === '') {
            $this->client->sendMessage($session->chat_id, 'Укажите желаемую дату поездки или нажмите кнопку «Пока не определился».');
            return;
        }

        $payload = is_array($session->payload) ? $session->payload : [];
        $payload['preferred_date'] = $cleanDate;
        $session->setStep(TelegramBotSession::STEP_BOOKING_GUESTS, $payload);

        $header = $this->formatWizardHeader(2, 'Количество гостей', $payload);

        $this->client->sendMessage(
            $session->chat_id,
            "{$header}\n\nСколько человек поедет? Выберите кнопку или напишите число от 1 до 8:",
            [
                'inline_keyboard' => [
                    [
                        ['text' => '1', 'callback_data' => 'book:guests:1'],
                        ['text' => '2', 'callback_data' => 'book:guests:2'],
                        ['text' => '3', 'callback_data' => 'book:guests:3'],
                        ['text' => '4', 'callback_data' => 'book:guests:4'],

                    ],
                    [
                        ['text' => '5', 'callback_data' => 'book:guests:5'],
                        ['text' => '6', 'callback_data' => 'book:guests:6'],
                        ['text' => '7', 'callback_data' => 'book:guests:7'],
                        ['text' => '8', 'callback_data' => 'book:guests:8'],
                    ],
                    [['text' => '❌ Отмена', 'callback_data' => 'book:cancel']],
                ],
            ]
        );
    }

    private function handleWizardGuestsText(TelegramBotSession $session, string $text): void
    {
        $digits = trim($text);
        if (! ctype_digit($digits)) {
            $this->client->sendMessage($session->chat_id, 'Пожалуйста, укажите количество участников числом от 1 до 8 (или выберите кнопку выше).');
            return;
        }

        $count = (int) $digits;
        if ($count < 1 || $count > 8) {
            $this->client->sendMessage($session->chat_id, 'Количество участников должно быть от 1 до 8.');
            return;
        }

        $this->handleWizardGuests($session, $count);
    }

    private function handleWizardGuests(TelegramBotSession $session, int $guests): void
    {
        $payload = is_array($session->payload) ? $session->payload : [];
        $tour = isset($payload['tour_id']) ? Tour::query()->active()->find($payload['tour_id']) : null;
        if (isset($payload['tour_id']) && ! $tour) {
            $session->reset();
            $this->client->sendMessage($session->chat_id, 'Тур больше недоступен. Выберите другой тур.');
            return;
        }
        $maxGuests = $tour?->vehicle_options
            ? min(8, (int) collect($tour->vehicle_options)->max('capacity'))
            : ($tour?->vehicle_type === 'Седан' ? 4 : 8);
        if ($guests < 1 || $guests > $maxGuests) {
            $this->client->sendMessage($session->chat_id, "Допустимое количество участников: от 1 до {$maxGuests}.");
            return;
        }
        $payload['guests_count'] = $guests;
        unset($payload['vehicle_name'], $payload['vehicle_total']);
        if ($tour?->vehicle_options) {
            $this->showWizardVehicles($session, $tour, $payload);
            return;
        }
        $this->promptWizardName($session, $payload);
    }

    private function showWizardVehicles(TelegramBotSession $session, Tour $tour, array $payload): void
    {
        $keyboard = [];
        $choices = [];
        foreach ($tour->vehicle_options as $option) {
            if ((int) $option['capacity'] < (int) $payload['guests_count']) {
                continue;
            }
            $total = round((float) $option['rate'] * (int) $tour->day_count, 2);
            $key = substr(hash('sha256', json_encode([$tour->id, $option['name'], $total, $option['capacity']], JSON_THROW_ON_ERROR)), 0, 24);
            $choices[$key] = ['name' => $option['name'], 'total' => $total];
            $keyboard[] = [['text' => $option['name'] . ' · ' . $tour->currency . $total, 'callback_data' => 'book:vehicle:' . $key]];
        }
        $keyboard[] = [['text' => '❌ Отмена', 'callback_data' => 'book:cancel']];
        $payload['vehicle_choices'] = $choices;
        $session->setStep(TelegramBotSession::STEP_BOOKING_VEHICLE, $payload);
        $this->client->sendMessage($session->chat_id, $choices ? 'Выберите автомобиль. Указана стоимость за весь тур:' : 'Нет подходящего автомобиля. Начните бронирование заново.', ['inline_keyboard' => $keyboard]);
    }

    private function handleWizardVehicle(TelegramBotSession $session, string $key): void
    {
        $payload = is_array($session->payload) ? $session->payload : [];
        $tour = Tour::query()->active()->find($payload['tour_id'] ?? null);
        if (! $tour) {
            $session->reset();
            $this->client->sendMessage($session->chat_id, 'Тур больше недоступен.');
            return;
        }
        $choice = $payload['vehicle_choices'][$key] ?? null;
        foreach ($tour->vehicle_options ?? [] as $option) {
            $total = round((float) $option['rate'] * (int) $tour->day_count, 2);
            if ($choice && $option['name'] === $choice['name'] && $total === (float) $choice['total'] && (int) $option['capacity'] >= (int) $payload['guests_count']) {
                $payload['vehicle_name'] = $option['name'];
                $payload['vehicle_total'] = $total;
                unset($payload['vehicle_choices']);
                $this->promptWizardName($session, $payload);
                return;
            }
        }
        $this->showWizardVehicles($session, $tour, $payload);
    }

    private function promptWizardName(TelegramBotSession $session, array $payload): void
    {
        $session->setStep(TelegramBotSession::STEP_BOOKING_NAME, $payload);

        $keyboard = [];
        $firstName = trim((string) ($session->first_name ?? ''));
        if (mb_strlen($firstName) >= 2) {
            $keyboard[] = [
                [
                    'text' => '👤 Использовать «' . $this->truncateText($firstName, 24) . '»',
                    'callback_data' => 'book:use_name',
                ],
            ];
        }
        $keyboard[] = [['text' => '❌ Отмена', 'callback_data' => 'book:cancel']];

        $header = $this->formatWizardHeader(3, 'Ваше имя', $payload);

        $this->client->sendMessage(
            $session->chat_id,
            "{$header}\n\nКак к вам обращаться? Напишите ваше имя:",
            ['inline_keyboard' => $keyboard],
        );
    }

    private function handleWizardName(TelegramBotSession $session, string $nameText): void
    {
        $name = $this->truncateText(trim($nameText), 100);
        if (mb_strlen($name) < 2) {
            $this->client->sendMessage($session->chat_id, 'Имя должно содержать минимум 2 символа. Попробуйте еще раз:');
            return;
        }

        $payload = is_array($session->payload) ? $session->payload : [];
        $payload['name'] = $name;
        $session->setStep(TelegramBotSession::STEP_BOOKING_CONTACT, $payload);

        $keyboard = [];
        $username = trim((string) ($session->username ?? ''));
        if ($username !== '') {
            $handle = '@' . ltrim($username, '@');
            if (mb_strlen($handle) >= 5) {
                $keyboard[] = [
                    [
                        'text' => '✈️ Использовать ' . $this->truncateText($handle, 26),
                        'callback_data' => 'book:use_username',
                    ],
                ];
            }
        }
        $keyboard[] = [['text' => '❌ Отмена', 'callback_data' => 'book:cancel']];

        $header = $this->formatWizardHeader(4, 'Контакт для связи', $payload);

        $this->client->sendMessage(
            $session->chat_id,
            "{$header}\n\nУкажите ваш телефон, WhatsApp или @username для связи:",
            ['inline_keyboard' => $keyboard],
        );
    }

    private function handleWizardContact(TelegramBotSession $session, string $contactText): void
    {
        $contact = $this->truncateText(trim($contactText), 150);
        if (mb_strlen($contact) < 5) {
            $this->client->sendMessage($session->chat_id, 'Контакт слишком короткий (минимум 5 символов). Укажите номер телефона, WhatsApp или @username:');
            return;
        }

        $payload = is_array($session->payload) ? $session->payload : [];
        $payload['contact_info'] = $contact;
        $session->setStep(TelegramBotSession::STEP_BOOKING_COMMENT, $payload);

        $header = $this->formatWizardHeader(5, 'Пожелания к туру', $payload);

        $this->client->sendMessage(
            $session->chat_id,
            "{$header}\n\nНапишите пожелания (откуда забрать, дети, интересы) или нажмите «Пропустить»:",
            [
                'inline_keyboard' => [
                    [['text' => '⏭ Пропустить и отправить заявку', 'callback_data' => 'book:skip_comment']],
                    [['text' => '❌ Отмена', 'callback_data' => 'book:cancel']],
                ],
            ]
        );
    }

    private function completeBookingWizard(TelegramBotSession $session, ?string $commentText): void
    {
        $payload = is_array($session->payload) ? $session->payload : [];
        $tourId = isset($payload['tour_id']) && is_numeric($payload['tour_id']) ? (int) $payload['tour_id'] : null;
        $tour = $tourId !== null ? Tour::query()->active()->find($tourId) : null;

        $name = trim((string) ($payload['name'] ?? $session->first_name ?? 'Гость Telegram'));
        $contact = trim((string) ($payload['contact_info'] ?? ($session->username ? '@' . ltrim($session->username, '@') : $session->chat_id)));
        if ($tourId !== null && $tour === null) {
            $session->reset();
            $this->client->sendMessage($session->chat_id, 'Тур больше недоступен. Выберите другой тур.');
            return;
        }
        $guests = (int) ($payload['guests_count'] ?? 2);
        $maxGuests = $tour?->vehicle_options
            ? min(8, (int) collect($tour->vehicle_options)->max('capacity'))
            : ($tour?->vehicle_type === 'Седан' ? 4 : 8);
        if ($guests < 1 || $guests > $maxGuests) {
            $session->setStep(TelegramBotSession::STEP_BOOKING_GUESTS, $payload);
            $this->client->sendMessage($session->chat_id, 'Пожалуйста, укажите количество участников от 1 до 8.');
            return;
        }
        $preferredDate = trim((string) ($payload['preferred_date'] ?? ''));

        $comment = $commentText !== null ? trim($commentText) : '';
        $messageText = $comment !== ''
            ? '[Telegram Bot] ' . $comment
            : '[Telegram Bot] Заявка оформлена через Telegram-бота';

        $vehicle = [];
        if ($tour?->vehicle_options) {
            foreach ($tour->vehicle_options as $option) {
                $total = round((float) $option['rate'] * (int) $tour->day_count, 2);
                if ($option['name'] === ($payload['vehicle_name'] ?? null) && $total === (float) ($payload['vehicle_total'] ?? -1) && (int) $option['capacity'] >= $guests) {
                    $vehicle = ['vehicle_name' => $option['name'], 'vehicle_total' => $total];
                    break;
                }
            }
            if (! $vehicle) {
                $this->showWizardVehicles($session, $tour, $payload);
                return;
            }
        }
        try {
            $inquiry = $this->inquiryService->create([
            'name' => $name,
            'contact_info' => $contact,
            'tour_id' => $tour?->id,
            'preferred_date' => $preferredDate !== '' ? $preferredDate : null,
            'guests_count' => $guests,
            'preferred_channel' => 'telegram',
            'telegram_chat_id' => $session->chat_id,
            'source' => Inquiry::SOURCE_TELEGRAM,
            'message' => $messageText,
            ] + $vehicle);
        } catch (\Illuminate\Validation\ValidationException $exception) {
            $this->client->sendMessage($session->chat_id, 'Не удалось оформить заявку. Проверьте параметры и начните бронирование заново.', ['inline_keyboard' => [[['text' => '❌ Отмена', 'callback_data' => 'book:cancel']]]]);
            return;
        }

        $session->reset();

        $tourTitle = $this->escape((string) ($tour?->title ?? $payload['tour_title'] ?? 'Индивидуальный тур'));
        $receiptLines = [
            "🗺 <b>Тур:</b> {$tourTitle}",
            '📅 <b>Дата:</b> ' . $this->escape($preferredDate !== '' ? $preferredDate : 'Не указана'),
            "👥 <b>Гостей:</b> {$guests}",
        ];

        if ($inquiry->vehicle_name) {
            $receiptLines[] = '🚗 <b>Автомобиль:</b> ' . $this->escape($inquiry->vehicle_name);
        }
        if ($inquiry->total_price !== null) {
            $currency = $this->escape((string) ($inquiry->currency ?: '₾'));
            $total = $inquiry->total_price;
            $receiptLines[] = "💰 <b>Ориентировочно итого:</b> ~{$currency}{$total}";
        }

        $receiptLines[] = '👤 <b>Имя:</b> ' . $this->escape($name);
        $receiptLines[] = '📞 <b>Контакт:</b> ' . $this->escape($contact);

        $lines = [
            "✅ <b>Заявка #{$inquiry->id} принята!</b>",
            self::DIVIDER,
            '<blockquote>' . implode("\n", $receiptLines) . '</blockquote>',
            '',
            '⏱ <i>Среднее время ответа гида — 5–15 минут.</i>',
            'Мы уведомим вас здесь, как только гид подтвердит бронирование.',
        ];

        $this->client->sendMessage($session->chat_id, implode("\n", $lines), [
            'inline_keyboard' => [
                [['text' => '🗺 Посмотреть другие туры', 'callback_data' => 'tours:cat:all']],
                [['text' => '🏠 Главное меню', 'callback_data' => 'menu:main']],
            ],
        ]);
    }

    private function cancelBookingWizard(TelegramBotSession $session): void
    {
        $session->reset();
        $this->client->sendMessage(
            $session->chat_id,
            'Оформление заявки отменено.',
            ['inline_keyboard' => [[['text' => '🏠 Главное меню', 'callback_data' => 'menu:main']]]]
        );
    }

    private function sendAdminPanel(string $chatId, int $messageId = 0, bool $isPhotoMessage = false): void
    {
        $text = implode("\n", [
            '🛠 <b>Админ-панель ShaloTours</b>',
            self::DIVIDER,
            '<blockquote>Управляйте заявками туристов и отслеживайте показатели сайта прямо в Telegram.</blockquote>',
        ]);

        $this->sendOrEditMessage($chatId, $messageId, $isPhotoMessage, $text, [
            'inline_keyboard' => [
                [
                    ['text' => '📊 Статистика', 'callback_data' => 'adm:stats'],
                    ['text' => '📋 Последние заявки', 'callback_data' => 'adm:inquiries'],
                ],
                [['text' => '🏠 Главное меню', 'callback_data' => 'menu:main']],
            ],
        ]);
    }

    private function sendAdminStats(string $chatId, int $messageId = 0, bool $isPhotoMessage = false): void
    {
        $activeTours = Tour::query()->active()->count();
        $totalTours = Tour::query()->count();
        $totalInquiries = Inquiry::query()->count();
        $newInquiries = Inquiry::query()->where('status', Inquiry::STATUS_NEW)->count();
        $todayInquiries = Inquiry::query()->whereDate('created_at', today())->count();
        $publishedPosts = Post::query()->published()->count();
        $activeReviews = Review::query()->active()->count();

        $statsBlock = implode("\n", [
            "🆕 <b>Новых заявок:</b> {$newInquiries} (всего: {$totalInquiries})",
            "📅 <b>Заявок сегодня:</b> {$todayInquiries}",
            "🗺 <b>Активных туров:</b> {$activeTours} (всего: {$totalTours})",
            "📰 <b>Статей в блоге:</b> {$publishedPosts}",
            "⭐ <b>Активных отзывов:</b> {$activeReviews}",
        ]);

        $text = implode("\n", [
            '📊 <b>Статистика ShaloTours</b>',
            self::DIVIDER,
            "<blockquote>{$statsBlock}</blockquote>",
        ]);

        $this->sendOrEditMessage($chatId, $messageId, $isPhotoMessage, $text, [
            'inline_keyboard' => [
                [['text' => '📋 Открыть последние заявки', 'callback_data' => 'adm:inquiries']],
                [
                    ['text' => '🛠 Админ-панель', 'callback_data' => 'adm:panel'],
                    ['text' => '🏠 Меню', 'callback_data' => 'menu:main'],
                ],
            ],
        ]);
    }

    private function sendAdminInquiries(string $chatId, int $messageId = 0, bool $isPhotoMessage = false): void
    {
        $inquiries = Inquiry::query()
            ->with('tour:id,title')
            ->latest('id')
            ->limit(5)
            ->get();

        if ($inquiries->isEmpty()) {
            $this->sendOrEditMessage($chatId, $messageId, $isPhotoMessage, '📋 <b>Заявки</b>' . "\n" . self::DIVIDER . "\n<blockquote>Заявок пока нет.</blockquote>", [
                'inline_keyboard' => [
                    [['text' => '🛠 Админ-панель', 'callback_data' => 'adm:panel']],
                    [['text' => '🏠 Главное меню', 'callback_data' => 'menu:main']],
                ],
            ]);
            return;
        }

        $listLines = [];
        $keyboard = [];

        foreach ($inquiries as $inquiry) {
            $statusLabel = Inquiry::STATUS_LABELS[$inquiry->status] ?? $inquiry->status;
            $tourShort = $inquiry->tour ? ' · ' . $this->truncateText((string) $inquiry->tour->title, 20) : '';
            $listLines[] = "• <b>#{$inquiry->id}</b> — " . $this->escape((string) $inquiry->name) . " (<i>{$statusLabel}</i>){$tourShort}";

            $keyboard[] = [
                [
                    'text' => "#{$inquiry->id} · " . $this->truncateText((string) $inquiry->name, 22) . " ({$statusLabel})",
                    'callback_data' => "adm:inq:{$inquiry->id}",
                ],
            ];
        }

        $keyboard[] = [
            ['text' => '📊 Статистика', 'callback_data' => 'adm:stats'],
            ['text' => '🏠 Меню', 'callback_data' => 'menu:main'],
        ];

        $text = implode("\n", [
            '📋 <b>Последние 5 заявок</b>',
            self::DIVIDER,
            '<blockquote>' . implode("\n", $listLines) . '</blockquote>',
            '',
            '👇 Нажмите на заявку для управления статусом:',
        ]);

        $this->sendOrEditMessage($chatId, $messageId, $isPhotoMessage, $text, ['inline_keyboard' => $keyboard]);
    }

    private function sendUnauthorizedAdminReply(string $chatId): void
    {
        $this->client->sendMessage(
            $chatId,
            '⛔ Эта команда доступна только администратору.',
            ['inline_keyboard' => [[['text' => '🏠 Главное меню', 'callback_data' => 'menu:main']]]]
        );
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function formatWizardHeader(int $step, string $stepTitle, array $payload): string
    {
        $bar = str_repeat('▰', $step) . str_repeat('▱', max(0, 5 - $step));
        $summary = ['🗺 <b>Тур:</b> ' . $this->escape((string) ($payload['tour_title'] ?? 'Индивидуальный подбор'))];

        if (filled($payload['preferred_date'] ?? null)) {
            $summary[] = '📅 <b>Дата:</b> ' . $this->escape((string) $payload['preferred_date']);
        }
        if (isset($payload['guests_count'])) {
            $summary[] = '👥 <b>Гостей:</b> ' . (int) $payload['guests_count'];
        }
        if (filled($payload['name'] ?? null)) {
            $summary[] = '👤 <b>Имя:</b> ' . $this->escape((string) $payload['name']);
        }
        if (filled($payload['contact_info'] ?? null)) {
            $summary[] = '📞 <b>Контакт:</b> ' . $this->escape((string) $payload['contact_info']);
        }

        return implode("\n", [
            "{$bar}  <b>Шаг {$step} из 5 · {$this->escape($stepTitle)}</b>",
            '<blockquote>' . implode("\n", $summary) . '</blockquote>',
        ]);
    }

    /**
     * @param  array<string, mixed>|null  $replyMarkup
     */
    private function sendOrEditMessage(
        string $chatId,
        int $messageId,
        bool $isPhotoMessage,
        string $text,
        ?array $replyMarkup = null
    ): void {
        if ($messageId > 0 && ! $isPhotoMessage) {
            $res = $this->client->editMessageText($chatId, $messageId, $text, $replyMarkup);
            $description = strtolower((string) ($res['description'] ?? ''));

            if (($res['ok'] ?? false) === true || str_contains($description, 'message is not modified')) {
                return;
            }
        }

        $this->client->sendMessage($chatId, $text, $replyMarkup);
    }

    private function isAdminChat(string $chatId): bool
    {
        $adminChatId = $this->client->getAdminChatId();

        return $adminChatId !== '' && hash_equals($adminChatId, $chatId);
    }

    private function frontendUrl(): string
    {
        return (string) config('services.frontend.url');
    }

    private function isPublicHttpsUrl(?string $url): bool
    {
        if ($url === null || $url === '') {
            return false;
        }

        $parsed = parse_url($url);
        if (! is_array($parsed)) {
            return false;
        }

        $scheme = strtolower((string) ($parsed['scheme'] ?? ''));
        $host = strtolower((string) ($parsed['host'] ?? ''));

        if ($scheme !== 'https' || $host === '') {
            return false;
        }

        return ! in_array($host, ['localhost', '127.0.0.1', '::1'], true);
    }

    private function readSettings(): ?Setting
    {
        try {
            return Setting::query()->first();
        } catch (\Throwable) {
            return null;
        }
    }

    private function truncateText(string $value, int $maxChars): string
    {
        $trimmed = trim($value);
        if (mb_strlen($trimmed) <= $maxChars) {
            return $trimmed;
        }

        return rtrim(mb_substr($trimmed, 0, max(1, $maxChars - 1))) . '…';
    }

    private function truncateTelegramCaption(string $htmlText, int $maxLength): string
    {
        if (mb_strlen($htmlText) <= $maxLength) {
            return $htmlText;
        }

        $plain = strip_tags($htmlText);

        return rtrim(mb_substr($plain, 0, max(1, $maxLength - 1))) . '…';
    }

    private function escape(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}
