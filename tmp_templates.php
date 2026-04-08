<?php
require 'vendor/autoload.php';
$app = require 'bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();
$rows = \Modules\CertificateBuilder\app\Models\CertificateTemplate::query()->orderByDesc('is_active')->orderBy('id')->get(['id','template_name','is_active','background_image','signature_image']);
foreach($rows as $r){
  $bgExt = strtolower(pathinfo((string)$r->background_image, PATHINFO_EXTENSION));
  $sigExt = strtolower(pathinfo((string)$r->signature_image, PATHINFO_EXTENSION));
  echo "id={$r->id} active={$r->is_active} name={$r->template_name} bg={$r->background_image} bgExt={$bgExt} sig={$r->signature_image} sigExt={$sigExt}\n";
}
?>
