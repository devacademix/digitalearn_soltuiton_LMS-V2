<?php
require __DIR__ . '/vendor/autoload.php';
$app = require __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();
$service = app(Modules\CertificateBuilder\app\Services\CertificateService::class);
$student = App\Models\User::where('role','user')->first() ?: App\Models\User::first();
$course = App\Models\Course::first();
if(!$student||!$course){ echo "missing-data\n"; exit; }
$cert = $service->generateManualCertificate((int)$student->id,(int)$course->id,null,now());
echo ($cert->pdf_path ?? 'none')."\n";
