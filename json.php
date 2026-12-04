<?php
include 'lib/main.inc.php';

$uid = $_GET['uid'] ?? false;

$payload = get_urls($uid);

$data = get_polaroid_data($uid);
if (!$data) erreur(502);
$payload['isLegacy'] = $data['legacy'] ?? false;
photoCache($uid, json_encode($payload));

header('Content-type: application/json');
echo json_encode($payload);
