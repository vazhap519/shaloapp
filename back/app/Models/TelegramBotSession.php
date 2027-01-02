<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TelegramBotSession extends Model
{
    use HasFactory;

    public const STEP_IDLE = 'idle';
    public const STEP_BOOKING_DATE = 'booking_date';
    public const STEP_BOOKING_GUESTS = 'booking_guests';
    public const STEP_BOOKING_VEHICLE = 'booking_vehicle';
    public const STEP_BOOKING_NAME = 'booking_name';
    public const STEP_BOOKING_CONTACT = 'booking_contact';
    public const STEP_BOOKING_COMMENT = 'booking_comment';

    protected $fillable = [
        'chat_id',
        'username',
        'first_name',
        'step',
        'payload',
    ];

    protected function casts(): array
    {
        return [
            'payload' => 'array',
        ];
    }

    public static function forChat(string $chatId, ?string $username = null, ?string $firstName = null): self
    {
        $session = self::query()->firstOrCreate(
            ['chat_id' => $chatId],
            [
                'username' => $username,
                'first_name' => $firstName,
                'step' => self::STEP_IDLE,
                'payload' => [],
            ]
        );

        $updates = [];
        if ($username !== null && $username !== '' && $session->username !== $username) {
            $updates['username'] = $username;
        }
        if ($firstName !== null && $firstName !== '' && $session->first_name !== $firstName) {
            $updates['first_name'] = $firstName;
        }

        if ($updates !== []) {
            $session->forceFill($updates)->save();
        }

        return $session;
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    public function setStep(string $step, array $payload = []): void
    {
        $this->update([
            'step' => $step,
            'payload' => $payload,
        ]);
    }

    public function reset(): void
    {
        $this->update([
            'step' => self::STEP_IDLE,
            'payload' => [],
        ]);
    }
}
