<?php

namespace App\Models;

use App\Jobs\NotifyTouristInquiryStatusJob;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Inquiry extends Model
{
    use HasFactory;

    public const STATUS_NEW = 'new';
    public const STATUS_IN_PROGRESS = 'in_progress';
    public const STATUS_CONFIRMED = 'confirmed';
    public const STATUS_CLOSED = 'closed';

    public const STATUS_LABELS = [
        self::STATUS_NEW => 'Новая',
        self::STATUS_IN_PROGRESS => 'В работе',
        self::STATUS_CONFIRMED => 'Подтверждена',
        self::STATUS_CLOSED => 'Закрыта',
    ];

    public const SOURCE_WEBSITE = 'website';
    public const SOURCE_TELEGRAM = 'telegram';

    public const SOURCE_LABELS = [
        self::SOURCE_WEBSITE => 'Сайт',
        self::SOURCE_TELEGRAM => 'Telegram-бот',
    ];

    protected $fillable = [
        'name',
        'contact_info',
        'request_key',
        'confirmation_email',
        'tour_id',
        'message',
        'status',
        'preferred_channel',
        'telegram_chat_id',
        'source',
        'preferred_date',
        'guests_count',
        'vehicle_name',
        'vehicle_capacity',
        'price_type',
        'unit_price',
        'total_price',
        'currency',
        'day_count',
    ];

    protected static function booted(): void
    {
        static::updating(function (Inquiry $inquiry): void {
            if ($inquiry->isDirty('status')) {
                $history = $inquiry->status_history ?? [];
                $history[] = [
                    'from' => $inquiry->getOriginal('status'),
                    'to' => $inquiry->status,
                    'at' => now()->toIso8601String(),
                ];
                $inquiry->status_history = $history;
            }
        });

        static::updated(function (Inquiry $inquiry): void {
            if (
                config('services.telegram.enabled')
                && $inquiry->wasChanged('status')
                && filled($inquiry->telegram_chat_id)
                && in_array(
                    $inquiry->status,
                    [self::STATUS_IN_PROGRESS, self::STATUS_CONFIRMED, self::STATUS_CLOSED],
                    true
                )
            ) {
                NotifyTouristInquiryStatusJob::dispatch($inquiry->id, (string) $inquiry->status);
            }
        });
    }

    protected function casts(): array
    {
        return [
            'status_history' => 'array',
            'guests_count' => 'integer',
            'vehicle_capacity' => 'integer',
            'unit_price' => 'decimal:2',
            'total_price' => 'decimal:2',
            'day_count' => 'integer',
        ];
    }

    public function tour(): BelongsTo
    {
        return $this->belongsTo(Tour::class);
    }
}
