<?php

namespace Tests\Feature\Admin;

use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FilamentAdminTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_login_page_is_accessible(): void
    {
        $this->get('/admin/login')->assertStatus(200);
    }

    public function test_unauthenticated_user_is_redirected_to_admin_login(): void
    {
        $this->get('/admin')->assertRedirect('/admin/login');
    }

    public function test_authenticated_admin_can_access_all_filament_resources(): void
    {
        $setting = Setting::query()->create([
            'site_name' => 'GeoTours',
            'site_tagline' => 'Georgia Travel',
            'hero_title' => 'Авторские туры',
            'hero_subtitle' => 'По Грузии',
            'about_title' => 'О нас',
            'phone' => '+995 555 123 456',
            'email' => 'info@geotours.ge',
            'address' => 'Тбилиси',
            'whatsapp_number' => '995555123456',
            'whatsapp_url' => 'https://wa.me/995555123456',
            'telegram_username' => 'geotours_ge',
            'telegram_url' => 'https://t.me/geotours_ge',
        ]);

        $user = User::factory()->create();

        $this->actingAs($user);

        foreach ([
            '/admin',
            '/admin/tours',
            '/admin/posts',
            '/admin/videos',
            '/admin/reviews',
            '/admin/faqs',
            '/admin/inquiries',
            '/admin/settings/' . $setting->id . '/edit',
        ] as $url) {
            $this->get($url)->assertStatus(200);
        }

        $this->get('/admin/settings')
            ->assertRedirect('/admin/settings/' . $setting->id . '/edit');
    }
}
