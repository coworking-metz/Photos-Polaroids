<?php

include 'lib/main.inc.php';

$uid = $_GET['uid']??false;
$anonyme = $_GET['anonyme']??false;
$size = $_GET['size']??false;
if(!$uid) erreur(404);

$taille = get_taille($size);
if (!$taille) erreur(404);
$data = get_polaroid_data($uid);
if (!$data || empty($data['photo'])) erreur(502); // pas de cache sur une erreur
photoCache($uid, photoSeed($data, 'photo', $size));


outputImageWithHeaders($data['photo'], $taille['width'], $taille['quality']);


