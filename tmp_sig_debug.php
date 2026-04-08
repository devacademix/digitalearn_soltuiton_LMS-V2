<?php
require 'vendor/autoload.php';
$app = require 'bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();
$service = app(\Modules\CertificateBuilder\app\Services\CertificateService::class);
$setting = Illuminate\Support\Facades\Cache::get('setting') ?? (object)[];
$sig = data_get($setting, 'default_certificate_signature');
$ref = new ReflectionClass($service);
$method = $ref->getMethod('resolveSignatureImageSource');
$method->setAccessible(true);
$res = $method->invoke($service, $sig, 'uploads/website-images/signature.png');
echo 'settingSig=' . ($sig ?? 'NULL') . PHP_EOL;
echo 'resolved=' . (is_string($res) ? 'yes' : 'no') . PHP_EOL;
echo 'len=' . (is_string($res) ? strlen($res) : 0) . PHP_EOL;
