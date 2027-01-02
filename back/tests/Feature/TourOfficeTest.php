<?php

namespace Tests\Feature;

use App\Filament\Resources\TourResource\Pages\ListTours;
use App\Jobs\SendInquiryNotificationsJob;
use App\Models\Inquiry;
use App\Models\Setting;
use App\Models\Tour;
use App\Models\User;
use App\Services\TourCatalog;
use Database\Seeders\SettingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Livewire\Livewire;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Writer\XLSX\Writer;
use Tests\TestCase;

class TourOfficeTest extends TestCase
{
    use RefreshDatabase;

    public function test_word_and_excel_upload(): void
    {
        $this->actingAs(User::factory()->create());
        $rows = [['Название', 'URL', 'Категория', 'Длительность', 'Цена', 'Тип цены', 'Краткое описание', 'Описание'],
            ['Поездка в Телави', 'telavi', 'Винный и гастро', '1 день', '350,50', 'За автомобиль', 'Коротко', 'Подробнее']];
        $path = tempnam(sys_get_temp_dir(), 'tour');
        try {
            $writer = new Writer;
            $writer->openToFile($path);
            foreach ($rows as $row) {
                $writer->addRow(Row::fromValues($row));
            }
            $writer->close();
            $files = ['xlsx' => file_get_contents($path)];
            $zip = new \ZipArchive;
            $zip->open($path, \ZipArchive::OVERWRITE);
            $xml = '<w:document xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main"><w:body><w:tbl>';
            foreach ($rows as $row) {
                $xml .= '<w:tr>';
                foreach ($row as $v) {
                    $xml .= '<w:tc><w:p><w:r><w:t>'.$v.'</w:t></w:r></w:p></w:tc>';
                }
                $xml .= '</w:tr>';
            }
            $zip->addFromString('word/document.xml', $xml.'</w:tbl></w:body></w:document>');
            $zip->close();
            $files['docx'] = file_get_contents($path);
            foreach ($files as $ext => $bytes) {
                $file = UploadedFile::fake()->createWithContent("tour.$ext", $bytes);
                $this->assertSame('telavi', TourCatalog::uploaded($file)[0]['slug']);
                Livewire::test(ListTours::class)->callAction('importTours', ['catalog' => $file])->assertHasNoErrors();
                $this->assertSame('350.50', Tour::sole()->price);
                $this->assertFalse(Tour::sole()->is_active);
                Tour::query()->delete();
            }
        } finally {
            unlink($path);
        }
    }

    public function test_broken_documents_are_rejected_before_import(): void
    {
        foreach (['docx', 'xlsx', 'xls'] as $ext) {
            try {
                TourCatalog::uploaded(UploadedFile::fake()->createWithContent("bad.$ext", 'broken'));
                $this->fail('Expected invalid document');
            } catch (\InvalidArgumentException $exception) {
                $this->assertNotEmpty($exception->getMessage());
            }
        }
        $this->assertDatabaseCount('tours', 0);
    }

    public function test_tour_mail_goes_to_booking_and_admin_separately(): void
    {
        $this->seed(SettingSeeder::class);
        Setting::first()->update(['booking_email' => 'booking@example.test']);
        User::factory()->create(['email' => 'admin@example.test']);
        config(['mail.default' => 'localtest', 'mail.mailers.localtest' => ['transport' => 'array'], 'mail.booking_admin' => null, 'services.telegram.enabled' => false]);
        $this->artisan('tours:import-ru --apply');
        $tour = Tour::first();
        $inquiry = Inquiry::create(['tour_id' => $tour->id, 'name' => 'Guest', 'contact_info' => '@example']);
        $job = new SendInquiryNotificationsJob($inquiry->id);
        app()->call([$job, 'handle']);
        $mail = app('mailer')->getSymfonyTransport();
        $this->assertCount(2, $mail->messages());
        $addresses = $mail->messages()->map(fn ($sent) => $sent->getOriginalMessage()->getTo()[0]->getAddress())->values()->all();
        $this->assertSame(['booking@example.test', 'admin@example.test'], $addresses);
        config(['mail.booking_admin' => 'BOOKING@example.test']);
        app()->call([$job, 'handle']);
        $this->assertCount(3, $mail->messages());
    }
}
