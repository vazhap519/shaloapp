<?php

use App\Services\TourCatalog;
use Illuminate\Support\Facades\Artisan;

Artisan::command('tours:import-ru {--apply : Insert missing drafts}', function () {
    $rows = TourCatalog::parse(file_get_contents(database_path('catalog/shalotours_ru.xml')));
    $apply = $this->option('apply');
    $result = TourCatalog::process($rows, $apply);
    foreach ($result['skip'] as $slug) {
        $this->line("SKIP $slug");
    }
    foreach ($result['new'] as $slug) {
        $this->line(($apply ? 'DRAFT ' : 'PREVIEW ').$slug);
    }
    $this->info(($apply ? 'CREATED=' : 'WOULD_CREATE=').count($result['new']));
});
