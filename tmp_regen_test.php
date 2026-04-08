<?php
require 'vendor/autoload.php';
$app = require 'bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();
$cert = \Modules\CertificateBuilder\app\Models\Certificate::query()->latest('id')->first();
if (!$cert) { echo "no-certificate\n"; exit(0);} 
$service = app(\Modules\CertificateBuilder\app\Services\CertificateService::class);
$service->generateManualCertificate((int)$cert->student_id, (int)$cert->course_id, $cert->template_id, now());
$fresh = \Modules\CertificateBuilder\app\Models\Certificate::find($cert->id);
$pdfPath = public_path($fresh->pdf_path);
$count = 0;
if (file_exists($pdfPath)) {
  $count = preg_match_all('/\/Subtype\s*\/Image/', file_get_contents($pdfPath), $m);
}
echo "cert=" . $fresh->certificate_id . " images=" . $count . " path=" . $fresh->pdf_path . "\n";
?>
