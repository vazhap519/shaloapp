<?php

namespace Tests\Feature\Admin;

use App\Filament\Resources\InquiryResource;
use App\Filament\Resources\SettingResource;
use App\Filament\Resources\TourResource;
use App\Models\Setting;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AccessBoundaryTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_from_each_admin_resource(): void
    {
        foreach (['profile', 'tours', 'tours/create', 'posts', 'videos', 'reviews', 'faqs', 'inquiries', 'settings'] as $path) {
            $this->get('/admin/'.$path)->assertRedirect('/admin/login');
        }
    }

    public function test_both_staff_accounts_have_the_same_admin_permissions(): void
    {
        $panel = Filament::getPanel('admin');
        foreach (User::factory()->count(2)->create() as $admin) {
            $this->actingAs($admin);
            $this->assertTrue($admin->canAccessPanel($panel));
            $this->assertTrue(TourResource::canCreate());
            $this->assertTrue(InquiryResource::canViewAny());
            $this->assertTrue(SettingResource::canViewAny());
            if ($panel->isMultiFactorAuthenticationRequired()) {
                $this->get('/admin/inquiries')->assertRedirect($panel->getSetUpRequiredMultiFactorAuthenticationUrl());
            } else {
                $this->get('/admin/inquiries')->assertOk();
            }
        }
    }

    public function test_panel_respects_mfa_configuration_and_protects_settings(): void
    {
        $this->actingAs(User::factory()->create());
        $panel = Filament::getPanel('admin');
        $this->assertTrue($panel->hasMultiFactorAuthentication());
        $this->assertSame((bool) config('services.admin.require_mfa'), $panel->isMultiFactorAuthenticationRequired());

        if ($panel->isMultiFactorAuthenticationRequired()) {
            $this->get('/admin/tours')->assertRedirect($panel->getSetUpRequiredMultiFactorAuthenticationUrl());

            return;
        }

        $this->get('/admin/tours')->assertOk();
        $this->assertTrue(TourResource::canCreate());
        $this->assertTrue(SettingResource::canCreate());
        $setting = Setting::create([
            'hero_title' => 'QA', 'hero_subtitle' => 'QA', 'about_title' => 'QA',
            'phone' => '123', 'email' => 'qa@example.test', 'address' => 'QA',
            'whatsapp_number' => '123', 'whatsapp_url' => 'https://example.test',
            'telegram_username' => 'qa', 'telegram_url' => 'https://example.test',
        ]);
        $this->assertFalse(SettingResource::canCreate());
        $this->assertFalse(SettingResource::canDelete($setting));
    }
}
