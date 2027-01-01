<?php

namespace Tests\Feature\Admin;

use App\Filament\Resources\InquiryResource\Pages\EditInquiry;
use App\Models\Inquiry;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Livewire\Livewire;
use Tests\TestCase;

class InquiryWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_process_a_web_inquiry_without_losing_contact_or_history(): void
    {
        Queue::fake();
        $this->postJson('/api/v1/inquiries', [
            'name' => 'QA Guest',
            'contact_info' => 'guest@example.test',
        ])->assertCreated();

        $inquiry = Inquiry::sole();
        $this->get("/admin/inquiries/{$inquiry->id}/edit")->assertRedirect('/admin/login');
        $this->actingAs(User::factory()->create());

        Livewire::test(EditInquiry::class, ['record' => $inquiry->getRouteKey()])
            ->set('data.status', Inquiry::STATUS_IN_PROGRESS)
            ->call('save')
            ->assertHasNoErrors();

        $inquiry->refresh();
        $this->assertSame('guest@example.test', $inquiry->contact_info);
        $this->assertSame(Inquiry::STATUS_IN_PROGRESS, $inquiry->status);
        $this->assertCount(1, $inquiry->status_history);
        $this->assertSame(Inquiry::STATUS_NEW, $inquiry->status_history[0]['from']);
        $this->assertSame(Inquiry::STATUS_IN_PROGRESS, $inquiry->status_history[0]['to']);
    }
}
