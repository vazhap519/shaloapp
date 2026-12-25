<?php

namespace App\Http\Resources\Api\V1;

use App\Services\MediaUrlResolver;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Models\Setting */
class SettingResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $teamMembers = collect($this->team_members ?? [])
            ->filter(fn ($item) => is_array($item))
            ->values()
            ->map(fn (array $member): array => [
                'name' => (string) ($member['name'] ?? ''),
                'role' => (string) ($member['role'] ?? ''),
                'experience_badge' => (string) ($member['experience_badge'] ?? ''),
                'bio' => (string) ($member['bio'] ?? ''),
                'languages' => (string) ($member['languages'] ?? ''),
                'quote' => (string) ($member['quote'] ?? ''),
                'photo' => MediaUrlResolver::resolve(isset($member['photo']) ? (string) $member['photo'] : null),
            ])
            ->all();

        $aboutStats = collect($this->about_stats ?? [])
            ->filter(fn ($item) => is_array($item))
            ->values()
            ->map(fn (array $stat): array => [
                'label' => (string) ($stat['label'] ?? ''),
                'value' => (string) ($stat['value'] ?? ''),
                'description' => (string) ($stat['description'] ?? ''),
                'icon' => (string) ($stat['icon'] ?? 'explore'),
            ])
            ->all();

        $homeAdvantages = collect($this->home_advantages ?? [])
            ->filter(fn ($item) => is_array($item))
            ->values()
            ->map(fn (array $item): array => [
                'title' => (string) ($item['title'] ?? ''),
                'description' => (string) ($item['description'] ?? ''),
                'badge' => (string) ($item['badge'] ?? ''),
            ])
            ->all();

        $aboutValues = collect($this->about_values ?? [])
            ->filter(fn ($item) => is_array($item))
            ->values()
            ->map(fn (array $item): array => [
                'title' => (string) ($item['title'] ?? ''),
                'description' => (string) ($item['description'] ?? ''),
            ])
            ->all();

        $aboutProcessSteps = collect($this->about_process_steps ?? [])
            ->filter(fn ($item) => is_array($item))
            ->values()
            ->map(fn (array $item, int $index): array => [
                'step_number' => (string) ($item['step_number'] ?? str_pad((string) ($index + 1), 2, '0', STR_PAD_LEFT)),
                'title' => (string) ($item['title'] ?? ''),
                'description' => (string) ($item['description'] ?? ''),
            ])
            ->all();

        $contactsGallery = collect($this->contacts_gallery ?? [])
            ->filter(fn ($item) => is_array($item))
            ->values()
            ->map(fn (array $item): array => [
                'caption' => (string) ($item['caption'] ?? ''),
                'image' => MediaUrlResolver::resolve(isset($item['image']) ? (string) $item['image'] : null),
            ])
            ->filter(fn (array $item): bool => filled($item['image']))
            ->values()
            ->all();

        return [
            'site_name' => $this->site_name,
            'site_tagline' => $this->site_tagline,
            'favicon' => MediaUrlResolver::fromModelSingle($this->resource, 'favicon', ''),
            'site_logo' => MediaUrlResolver::fromModelSingle($this->resource, 'site_logo', 'webp', $this->site_logo),
            'footer_description' => $this->footer_description,
            'hero' => [
                'badge' => $this->hero_badge,
                'title' => $this->hero_title,
                'subtitle' => $this->hero_subtitle,
                'image' => MediaUrlResolver::fromModelSingle($this->resource, 'hero_image', 'webp', $this->hero_image),
                'trust_badges' => array_values(array_filter($this->hero_trust_badges ?? [], fn ($v) => is_string($v) && trim($v) !== '')),
            ],
            'home' => [
                'advantages' => $homeAdvantages,
                'lead_magnet' => [
                    'badge' => $this->lead_magnet_badge,
                    'title' => $this->lead_magnet_title,
                    'subtitle' => $this->lead_magnet_subtitle,
                    'bullets' => array_values(array_filter($this->lead_magnet_bullets ?? [], fn ($v) => is_string($v) && trim($v) !== '')),
                ],
            ],
            'about' => [
                'badge' => $this->about_badge,
                'title' => $this->about_title,
                'subtitle' => $this->about_subtitle,
                'story' => $this->about_story,
                'quote' => $this->about_quote,
                'quote_author' => $this->about_quote_author,
                'images' => MediaUrlResolver::fromModelMany($this->resource, 'about_images', 'webp', $this->about_images),
                'stats' => $aboutStats,
                'team' => $teamMembers,
                'values' => $aboutValues,
                'process_steps' => $aboutProcessSteps,
                'cta' => [
                    'badge' => $this->about_cta_badge,
                    'title' => $this->about_cta_title,
                    'subtitle' => $this->about_cta_subtitle,
                ],
            ],
            'contacts' => [
                'phone' => $this->phone,
                'email' => $this->email,
                'booking_email' => $this->booking_email,
                'address' => $this->address,
                'address_landmark' => $this->address_landmark,
                'working_hours' => $this->working_hours,
                'legal_info' => $this->legal_info,
                'map_lat' => $this->map_lat,
                'map_lng' => $this->map_lng,
                'map_embed_url' => $this->map_embed_url,
                'gallery' => $contactsGallery,
            ],
            'messengers' => [
                'whatsapp_number' => $this->whatsapp_number,
                'whatsapp_url' => $this->whatsapp_url,
                'email_receipts_enabled' => config('mail.default') === 'smtp' && config('mail.receipts'),
                'telegram_bot_enabled' => (bool) config('services.telegram.enabled'),
                'telegram_username' => $this->telegram_username,
                'telegram_url' => $this->telegram_url,
            ],
            'seo' => [
                'default_meta_title' => $this->default_meta_title,
                'default_meta_description' => $this->default_meta_description,
            ],
            'analytics' => [
                'ga_measurement_id' => $this->ga_measurement_id,
                'yandex_metrika_id' => $this->yandex_metrika_id,
                'google_site_verification' => $this->google_site_verification,
                'yandex_verification' => $this->yandex_verification,
            ],
        ];
    }
}
