<?php

namespace Tests\Feature\Admin;

use App\Filament\Resources\FaqResource\Pages\CreateFaq;
use App\Filament\Resources\FaqResource\Pages\EditFaq;
use App\Filament\Resources\FaqResource\Pages\ListFaqs;
use App\Models\Faq;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class FaqWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_search_resets_pagination_and_finds_records_on_earlier_pages(): void
    {
        $this->actingAs(User::factory()->create());
        $faqs = collect(range(1, 12))->map(fn (int $index) => Faq::create([
            'question' => sprintf('Question %02d', $index),
            'answer' => 'Sample answer',
            'page' => 'contacts',
            'sort_order' => $index,
        ]));

        Livewire::test(ListFaqs::class)
            ->set('tableRecordsPerPage', 10)
            ->assertCanSeeTableRecords($faqs->take(10), inOrder: true)
            ->assertCanNotSeeTableRecords($faqs->skip(10))
            ->call('gotoPage', 2)
            ->assertCanSeeTableRecords($faqs->skip(10))
            ->assertCanNotSeeTableRecords([$faqs->first()])
            ->searchTable('Question 01')
            ->assertCanSeeTableRecords([$faqs->first()])
            ->assertCountTableRecords(1);
    }

    public function test_faq_changes_refresh_the_public_contacts_list(): void
    {
        $url = '/api/v1/faqs?page=contacts';
        $this->get('/admin/faqs/create')->assertRedirect('/admin/login');
        $this->getJson($url)->assertOk()->assertJsonCount(0, 'data');
        $this->actingAs(User::factory()->create());

        Livewire::test(CreateFaq::class)
            ->set('data.page', 'contacts')
            ->set('data.question', 'Where is the meeting point?')
            ->set('data.answer', 'At the office')
            ->call('create')
            ->assertHasNoErrors();

        $faq = Faq::sole();
        $this->getJson($url)->assertJsonPath('data.0.answer', 'At the office');
        Livewire::test(ListFaqs::class)
            ->searchTable('meeting')
            ->assertCanSeeTableRecords([$faq])
            ->searchTable('unrelated')
            ->assertCanNotSeeTableRecords([$faq]);

        $edit = Livewire::test(EditFaq::class, ['record' => $faq->getRouteKey()]);
        $edit->set('data.answer', 'At the station')->call('save')->assertHasNoErrors();
        $this->getJson($url)->assertJsonPath('data.0.answer', 'At the station');
        $edit->set('data.is_active', false)->call('save')->assertHasNoErrors();
        $this->getJson($url)->assertJsonCount(0, 'data');
        $this->assertFalse($faq->refresh()->is_active);

        $edit->callAction('delete');
        $this->assertModelMissing($faq);
    }
}
