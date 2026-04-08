<?php
$files=[
'public/uploads/certificates/templates/wsus-img-2026-03-15-05-09-32-2330.png',
'public/uploads/custom-images/wsus-img-2026-03-15-05-36-11-8364.png',
'public/uploads/website-images/signature.png'
];
foreach($files as $f){
 if(!file_exists($f)){echo "$f missing\n";continue;}
 $d=@getimagesize($f);
 $len=strlen('data:image/png;base64,'.base64_encode(file_get_contents($f)));
 $dims = $d ? ($d[0].'x'.$d[1]) : 'na';
 echo basename($f)." dims={$dims} len={$len}\n";
}
