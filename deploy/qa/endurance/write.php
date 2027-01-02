<?php

use App\Services\InquiryService;
use Illuminate\Contracts\Console\Kernel;

require 'vendor/autoload.php';
$app = require 'bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

if (! $app->environment('ci') || config('database.connections.pgsql.database') !== 'qa_stack'
    || config('database.default') !== 'pgsql' || config('database.connections.pgsql.host') !== 'postgres'
    || config('mail.default') !== 'array' || config('queue.default') !== 'database') {
    throw new RuntimeException('Only available in isolated QA');
}

$service = $app->make(InquiryService::class);
$start = (int) getenv('START_AT');
$end = $start + (int) getenv('DURATION');
$client = (int) getenv('CLIENT');
while (microtime(true) < $start) {
    usleep(10000);
}
$count = 0;
$times = [];
while (microtime(true) < $end) {
    $before = microtime(true);
    $service->create([
        'name' => "Endurance-$client-$count",
        'contact_info' => 'load@example.test',
        'tour_id' => 1 + ($count % 2000),
        'message' => 'Synthetic booking',
        'guests_count' => 2,
    ]);
    $elapsed = microtime(true) - $before;
    $times[] = round(1000 * $elapsed, 2);
    $count++;
    usleep(max(0, (int) ((0.2 - $elapsed) * 1000000)));
}
sort($times);
echo json_encode(['client' => $client, 'writes' => $count,
    'p95' => $times[(int) floor($count * 0.95)], 'max' => max($times)]);
