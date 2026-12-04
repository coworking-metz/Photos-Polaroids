<?php

include 'lib/main.inc.php';

$uid = $_GET['uid']??false;
$anonyme = $_GET['anonyme']??false;
$classic = $_GET['classic']??false;
$size = $_GET['size']??false;
if(!$uid) erreur(404);


$data = get_polaroid_data($uid);
if (!$data) erreur(502); // pas de cache sur une erreur
photoCache($uid, photoSeed($data, 'polaroid', $size, $anonyme, $classic));


generer_polaroid($data, ['size'=>$size, 'anonyme'=>$anonyme, 'classic'=>$classic]);



purge_temp_files();