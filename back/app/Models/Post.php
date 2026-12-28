<?php

namespace App\Models;

use App\Services\FrontendRevalidator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

class Post extends Model implements HasMedia
{
    use HasFactory;
    use InteractsWithMedia;

    public const CATEGORY_LABELS = [
        'guides' => 'Путеводители',
        'tips' => 'Советы туристам',
        'food' => 'Кухня и вино',
        'routes' => 'Маршруты',
    ];

    protected $fillable = [
        'title',
        'slug',
        'category',
        'excerpt',
        'content',
        'cover_image',
        'image_alt',
        'author_name',
        'reading_time_minutes',
        'meta_title',
        'meta_description',
        'seo_keywords',
        'is_published',
        'published_at',
        'sort_order',
    ];

    protected function content(): \Illuminate\Database\Eloquent\Casts\Attribute
    {
        return \Illuminate\Database\Eloquent\Casts\Attribute::make(
            get: static fn ($value) => $value === null ? null : \Illuminate\Support\Str::sanitizeHtml((string) $value),
            set: static fn ($value) => $value === null ? null : \Illuminate\Support\Str::sanitizeHtml((string) $value),
        );
    }

    protected function casts(): array
    {
        return [
            'reading_time_minutes' => 'integer',
            'seo_keywords' => 'array',
            'is_published' => 'boolean',
            'published_at' => 'datetime',
            'sort_order' => 'integer',
        ];
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('cover_image')->singleFile();
    }

    public function registerMediaConversions(?Media $media = null): void
    {
        $this->addMediaConversion('webp')
            ->format('webp')
            ->quality(82)
            ->nonQueued()
            ->performOnCollections('cover_image');

        $this->addMediaConversion('thumb')
            ->format('webp')
            ->width(640)
            ->quality(80)
            ->nonQueued()
            ->performOnCollections('cover_image');
    }

    protected static function booted(): void
    {
        static::saving(function (Post $post): void {
            if (blank($post->slug) && filled($post->title)) {
                $baseSlug = Str::slug($post->title);
                $slug = $baseSlug !== '' ? $baseSlug : 'post-' . Str::random(6);
                $counter = 1;

                while (
                    static::query()
                        ->where('slug', $slug)
                        ->when($post->exists, fn (Builder $q) => $q->whereKeyNot($post->getKey()))
                        ->exists()
                ) {
                    $slug = $baseSlug . '-' . $counter++;
                }

                $post->slug = $slug;
            }
        });

        static::saved(fn () => FrontendRevalidator::revalidate());
        static::deleted(fn () => FrontendRevalidator::revalidate());
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('is_published', true);
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('sort_order')->orderByDesc('published_at')->orderByDesc('id');
    }
}
