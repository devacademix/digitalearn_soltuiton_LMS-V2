<?php
require __DIR__.'/vendor/autoload.php';
use Dompdf\Dompdf;
$html = '<html><body><h3>Test</h3><img src="data:image/png;base64,'.base64_encode(file_get_contents(__DIR__.'/public/uploads/website-images/signature.png')).'" style="width:200px;height:auto;"></body></html>';
$dompdf = new Dompdf(['isRemoteEnabled' => true,'isHtml5ParserEnabled' => true]);
try {
  $dompdf->loadHtml($html);
  $dompdf->setPaper('A4','portrait');
  $dompdf->render();
  file_put_contents(__DIR__.'/public/uploads/certificates/test-img.pdf',$dompdf->output());
  echo "ok";
} catch(Throwable $e){
  echo get_class($e).": ".$e->getMessage();
}
