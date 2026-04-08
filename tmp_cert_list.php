<?php
require 'vendor/autoload.php';
$app = require 'bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();
$rows = \Modules\CertificateBuilder\app\Models\Certificate::query()->latest('id')->take(10)->get();
foreach ($rows as $r) {
  $path = public_path($r->pdf_path ?? '');
  $exists = $r->pdf_path && file_exists($path);
  $imgCount = 0;
  if ($exists) {
    $pdf = file_get_contents($path);
    $imgCount = preg_match_all('/\/Subtype\s*\/Image/', $pdf, $m);
  }
  echo $r->id . ' | ' . $r->certificate_id . ' | issue=' . $r->issue_type . ' | updated=' . $r->updated_at . ' | images=' . $imgCount . PHP_EOL;
}
?>
