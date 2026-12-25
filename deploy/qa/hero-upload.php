<?php

// Run only in the disposable VPS workflow. No public route or external traffic.
if (getenv('APP_URL') !== 'https://qa.invalid') {
    exit(1);
}
chdir('/var/www/html');

if (PHP_SAPI === 'cli-server') {
    require 'vendor/autoload.php';
    $app = require 'bootstrap/app.php';
    $app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
    $file = $_FILES['hero'] ?? [];
    if (($file['error'] ?? -1) !== UPLOAD_ERR_OK || ! is_uploaded_file($file['tmp_name'])) {
        http_response_code(422);
        exit('PHP upload error '.($file['error'] ?? 'missing'));
    }
    $settings = App\Models\Setting::firstOrFail();
    if ($settings->hasMedia('qa_multipart_probe')) {
        throw new RuntimeException('Expected an empty QA collection');
    }
    $media = $settings->addMedia($file['tmp_name'])->usingFileName('qa.png')->toMediaCollection('qa_multipart_probe');
    if (getimagesize($media->getPath('webp'))[2] !== IMAGETYPE_WEBP) {
        throw new RuntimeException('Invalid Hero conversion');
    }
    exit('WEBP_OK');
}

if (PHP_SAPI !== 'cli') {
    exit(1);
}
$server = proc_open([PHP_BINARY, '-S', '127.0.0.1:18888', __FILE__], [], $pipes);
if (! is_resource($server)) {
    throw new RuntimeException('QA server did not start');
}
try {
    $image = imagecreatetruecolor(1200, 800);
    ob_start();
    imagepng($image, null, 0);
    $png = ob_get_clean();
    if (strlen($png) < 2800000 || strlen($png) > 3000000) {
        throw new RuntimeException('Unexpected fixture size');
    }
    $body = "--qa-boundary\r\nContent-Disposition: form-data; name=\"hero\"; filename=\"qa.png\"\r\n".
        "Content-Type: image/png\r\n\r\n".$png."\r\n--qa-boundary--\r\n";
    $context = stream_context_create(['http' => [
        'method' => 'POST',
        'header' => "Content-Type: multipart/form-data; boundary=qa-boundary\r\n",
        'content' => $body,
        'ignore_errors' => true,
        'timeout' => 30,
    ]]);
    $result = file_get_contents('http://127.0.0.1:18888/', false, $context);
    if ($result !== 'WEBP_OK') {
        throw new RuntimeException('Upload failed: '.substr((string) $result, 0, 80));
    }
    echo strlen($png)." bytes WEBP_OK\n";
} finally {
    proc_terminate($server);
    proc_close($server);
}
