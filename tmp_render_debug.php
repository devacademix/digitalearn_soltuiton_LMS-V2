<?php
require 'vendor/autoload.php';
$app = require 'bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();
$cert = \Modules\CertificateBuilder\app\Models\Certificate::query()->latest('id')->first();
if (!$cert) { echo "no-cert\n"; exit; }
$student = \App\Models\User::find($cert->student_id);
$course = \App\Models\Course::withTrashed()->find($cert->course_id);
$template = $cert->template_id ? \Modules\CertificateBuilder\app\Models\CertificateTemplate::find($cert->template_id) : null;
$service = app(\Modules\CertificateBuilder\app\Services\CertificateService::class);
$ref = new ReflectionClass($service);
$m = $ref->getMethod('renderCertificatePdf');
$m->setAccessible(true);
$path = $m->invoke($service, $cert, $student, $course, $template, \Carbon\Carbon::parse($cert->issue_date));
$pdfAbs = public_path($path);
$imgCount = preg_match_all('/\/Subtype\s*\/Image/', file_get_contents($pdfAbs), $x);
echo "path=$path\nimages=$imgCount\n";
