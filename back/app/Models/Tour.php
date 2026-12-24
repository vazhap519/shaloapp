<?php

namespace App\Models;

use App\Services\FrontendRevalidator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

class Tour extends Model implements HasMedia
{
    use HasFactory;
    use InteractsWithMedia;

    public const PRICE_TYPES = [
        'person' => 'За человека',
        'group' => 'За группу',
        'vehicle' => 'За автомобиль',
    ];

    public function priceUnit(): string
    {
        return match ($this->price_type) {
            'group' => 'за группу',
            'vehicle' => 'за автомобиль',
            default => '/ чел',
        };
    }

    public function estimatedTotal(int $guests): float
    {
        $units = in_array($this->price_type, ['group', 'vehicle'], true) ? 1 : $guests;

        return round((float) $this->price * $units, 2);
    }

    protected $fillable = [
        'title',
        'slug',
        'category',
        'region',
        'badge',
        'secondary_badge',
        'available_dates',
        'route_summary',
        'route_distance',
        'route_elevation',
        'transport_type',
        'map_embed_url',
        'group_size',
        'difficulty_level',
        'start_location',
        'guide_name',
        'guide_role',
        'rating',
        'reviews_count',
        'short_description',
        'highlights',
        'full_description',
        'duration_days',
        'price',
        'price_type',
        'currency',
        'price_secondary',
        'main_image',
        'image_alt',
        'video_url',
        'gallery',
        'itinerary',
        'included',
        'excluded',
        'meta_title',
        'meta_description',
        'seo_keywords',
        'og_title',
        'og_description',
        'canonical_url',
        'robots',
        'is_active',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'available_dates' => 'array',
            'price' => 'decimal:2',
            'rating' => 'decimal:2',
            'reviews_count' => 'integer',
            'highlights' => 'array',
            'gallery' => 'array',
            'itinerary' => 'array',
            'included' => 'array',
            'excluded' => 'array',
            'seo_keywords' => 'array',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('main_image')->singleFile();
        $this->addMediaCollection('gallery');
        $this->addMediaCollection('video_file')->singleFile();
        $this->addMediaCollection('route_map_image')->singleFile();
        $this->addMediaCollection('guide_photo')->singleFile();
    }

    public function registerMediaConversions(?Media $media = null): void
    {
        $this->addMediaConversion('webp')
            ->format('webp')
            ->quality(82)
            ->nonQueued()
            ->performOnCollections('main_image', 'gallery', 'route_map_image', 'guide_photo');

        $this->addMediaConversion('thumb')
            ->format('webp')
            ->width(640)
            ->quality(80)
            ->nonQueued()
            ->performOnCollections('main_image', 'gallery');
    }

    protected static function booted(): void
    {
        static::saving(function (Tour $tour): void {
            if (blank($tour->slug) && filled($tour->title)) {
                $baseSlug = Str::slug($tour->title);
                $slug = $baseSlug !== '' ? $baseSlug : 'tour-' . Str::random(6);
                $counter = 1;

                while (
                    static::query()
                        ->where('slug', $slug)
                        ->when($tour->exists, fn (Builder $q) => $q->whereKeyNot($tour->getKey()))
                        ->exists()
                ) {
                    $slug = $baseSlug . '-' . $counter++;
                }

                $tour->slug = $slug;
            }
        });

        static::saved(fn () => FrontendRevalidator::revalidate());
        static::deleted(fn () => FrontendRevalidator::revalidate());
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('sort_order')->orderByDesc('id');
    }

    public function inquiries(): HasMany
    {
        return $this->hasMany(Inquiry::class);
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }

    public function faqs(): HasMany
    {
        return $this->hasMany(Faq::class);
    }

    public function videos(): HasMany
    {
        return $this->hasMany(Video::class);
    }
}
