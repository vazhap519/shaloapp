<?php

namespace App\Models;

use App\Services\FrontendRevalidator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Faq extends Model
{
    use HasFactory;

    public const PAGE_OPTIONS = [
        'general' => 'Общие (везде)',
        'tours' => 'Страницы туров',
        'about' => 'Страница «О нас»',
        'contacts' => 'Страница «Контакты»',
    ];

    protected $fillable = [
        'tour_id',
        'page',
        'question',
        'answer',
        'is_active',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::saved(fn () => FrontendRevalidator::revalidate());
        static::deleted(fn () => FrontendRevalidator::revalidate());
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('sort_order')->orderBy('id');
    }

    public function tour(): BelongsTo
    {
        return $this->belongsTo(Tour::class);
    }
}
