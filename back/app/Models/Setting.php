<?php

namespace App\Models;

use App\Services\FrontendRevalidator;
use App\Services\WebpImageConverter;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

class Setting extends Model implements HasMedia
{
    use HasFactory;
    use InteractsWithMedia;

    protected $fillable = [
        'site_name',
        'site_tagline',
        'site_logo',
        'footer_description',
        'hero_badge',
        'hero_title',
        'hero_subtitle',
        'hero_image',
        'hero_trust_badges',
        'home_advantages',
        'lead_magnet_badge',
        'lead_magnet_title',
        'lead_magnet_subtitle',
        'lead_magnet_bullets',
        'about_badge',
        'about_title',
        'about_subtitle',
        'about_story',
        'about_quote',
        'about_quote_author',
        'about_images',
        'about_stats',
        'team_members',
        'about_values',
        'about_process_steps',
        'about_cta_badge',
        'about_cta_title',
        'about_cta_subtitle',
        'phone',
        'email',
        'booking_email',
        'address',
        'address_landmark',
        'working_hours',
        'legal_info',
        'map_lat',
        'map_lng',
        'map_embed_url',
        'contacts_gallery',
        'whatsapp_number',
        'whatsapp_url',
        'telegram_username',
        'telegram_url',
        'default_meta_title',
        'default_meta_description',
        'ga_measurement_id',
        'yandex_metrika_id',
        'google_site_verification',
        'yandex_verification',
        'telegram_bot_token',
        'telegram_chat_id',
        'telegram_webhook_secret',
    ];

    protected function aboutStory(): \Illuminate\Database\Eloquent\Casts\Attribute
    {
        return \Illuminate\Database\Eloquent\Casts\Attribute::make(
            get: static fn ($value) => $value === null ? null : \Illuminate\Support\Str::sanitizeHtml((string) $value),
            set: static fn ($value) => $value === null ? null : \Illuminate\Support\Str::sanitizeHtml((string) $value),
        );
    }

    protected function casts(): array
    {
        return [
            'hero_trust_badges' => 'array',
            'home_advantages' => 'array',
            'lead_magnet_bullets' => 'array',
            'about_images' => 'array',
            'about_stats' => 'array',
            'team_members' => 'array',
            'about_values' => 'array',
            'about_process_steps' => 'array',
            'contacts_gallery' => 'array',
        ];
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('favicon')->acceptsMimeTypes(['image/png', 'image/webp'])->singleFile();
        $this->addMediaCollection('site_logo')->singleFile();
        $this->addMediaCollection('hero_image')->singleFile();
        $this->addMediaCollection('about_images');
    }

    public function registerMediaConversions(?Media $media = null): void
    {
        $this->addMediaConversion('webp')
            ->format('webp')
            ->quality(82)
            ->nonQueued();
    }

    protected static function booted(): void
    {
        static::saving(function (Setting $setting): void {
            if (is_array($setting->team_members)) {
                $setting->team_members = array_map(function ($member) {
                    if (is_array($member) && ! empty($member['photo']) && is_string($member['photo'])) {
                        $member['photo'] = WebpImageConverter::convertPublicPathToWebp($member['photo']);
                    }

                    return $member;
                }, $setting->team_members);
            }

            if (is_array($setting->contacts_gallery)) {
                $setting->contacts_gallery = array_map(function ($item) {
                    if (is_array($item) && ! empty($item['image']) && is_string($item['image'])) {
                        $item['image'] = WebpImageConverter::convertPublicPathToWebp($item['image']);
                    }

                    return $item;
                }, $setting->contacts_gallery);
            }
        });

        static::saved(fn () => FrontendRevalidator::revalidate());
        static::deleted(fn () => FrontendRevalidator::revalidate());
    }
}
