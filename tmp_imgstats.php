<?php
$path = __DIR__ . '/public/uploads/custom-images/wsus-img-2026-03-15-06-08-04-8298.png';
if (!file_exists($path)) { echo "missing\n"; exit; }
$im = @imagecreatefrompng($path);
if (!$im) { echo "cannot-open\n"; exit; }
$w = imagesx($im); $h = imagesy($im);
$opaque=0; $dark=0; $light=0;
for($y=0;$y<$h;$y++){
  for($x=0;$x<$w;$x++){
    $rgba = imagecolorat($im,$x,$y);
    $a = ($rgba & 0x7F000000) >> 24;
    $r = ($rgba >> 16) & 0xFF;
    $g = ($rgba >> 8) & 0xFF;
    $b = $rgba & 0xFF;
    if ($a < 120){
      $opaque++;
      $lum = 0.2126*$r + 0.7152*$g + 0.0722*$b;
      if ($lum < 120) $dark++; else $light++;
    }
  }
}
imagedestroy($im);
echo "dim={$w}x{$h} opaque={$opaque} dark={$dark} light={$light}\n";
?>
