<?php
session_start();
header('Content-Type: image/png');
header('Cache-Control: no-store');
$abc = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
$str = '';
for ($i = 0; $i < 6; $i++) {
    $str .= $abc[random_int(0, strlen($abc)-1)];
}
$_SESSION['captcha'] = $str;
$pic = imagecreatetruecolor(260, 85);
$bg = imagecolorallocate($pic, 239, 239, 245);
imagefill($pic, 0, 0, $bg);
for ($i=0; $i<30; $i++) {
    $c = imagecolorallocate($pic, random_int(120,210), random_int(120,210), random_int(120,210));
    imageline($pic, random_int(0,259), random_int(0,84), random_int(0,259), random_int(0,84), $c);
}
for ($i = 0; $i < 6; $i++) {
    // Встроенный шрифт увеличиваю, чтобы не зависеть от системных шрифтов
    $tmp = imagecreatetruecolor(10, 15);
    $white = imagecolorallocate($tmp, 255,255,255);
    imagefill($tmp, 0,0,$white);
    imagecolortransparent($tmp,$white);
    $black = imagecolorallocate($tmp, 30,30,70);
    imagestring($tmp, 5, 0, 0, $str[$i], $black);
    imagecopyresized($pic, $tmp, 14 + 40*$i, random_int(15,35), 0, 0, 23, 35, 10,15);
    imagedestroy($tmp);
}
imagepng($pic);
imagedestroy($pic);
