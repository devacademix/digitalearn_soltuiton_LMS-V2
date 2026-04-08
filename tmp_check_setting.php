<?php
require 'vendor/autoload.php';
$app = require 'bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();
$setting = Illuminate\Support\Facades\Cache::get('setting') ?? (object) [];
$keys = ['logo','footer_logo','default_certificate_signature','default_certificate_instructor_name','default_certificate_instructor_title'];
foreach ($keys as $k) {
  $v = data_get($setting, $k);
  echo $k . '=' . ($v === null ? 'NULL' : $v) . PHP_EOL;
}
if (class_exists('\\Modules\\FooterSetting\\app\\Models\\FooterSetting')) {
  $logo = \Modules\FooterSetting\app\Models\FooterSetting::query()->value('logo');
  echo 'footer_logo_table=' . ($logo ?? 'NULL') . PHP_EOL;
}
?>
