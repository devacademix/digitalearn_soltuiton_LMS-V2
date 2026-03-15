<?php
require 'vendor/autoload.php';
$app = require 'bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();
$rows = \Modules\CertificateBuilder\app\Models\Certificate::query()->latest('updated_at')->take(12)->get();
foreach($rows as $r){
  $path = public_path($r->pdf_path ?? '');
  $count = 0;
  if ($r->pdf_path && file_exists($path)) {
    $count = preg_match_all('/\/Subtype\s*\/Image/', file_get_contents($path), $m);
  }
  echo $r->id.' | '.$r->certificate_id.' | updated='.$r->updated_at.' | images='.$count.' | issue='.$r->issue_type."\n";
}
?>
