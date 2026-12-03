<?php
function url_to_file($url){
    if(!$url) return;
    $content = get_content($url);
    if(!$content) return;

    return to_temp_file($content);
}

$GLOBALS['to_temp_file']=[];
function to_temp_file($data){
		$tmpdir = '/home/coworking/tmp';
    $tmpfile = tempnam($tmpdir, 'tmp');
    file_put_contents($tmpfile, $data);
    $GLOBALS['to_temp_file'][]=$tmpfile;
    return $tmpfile;
}

function purge_temp_files() {
    foreach($GLOBALS['to_temp_file'] as $file) {
        unlink($file);
    }
}
/**
 * Récupère le contenu d'une URL et le met en cache dans un fichier temporaire.
 *
 * @param string $url URL à récupérer.
 * @return string Contenu de l'URL.
 */
function get_content($url) {
    $hash = sha1($url);
	$tmpdir = '/home/coworking/tmp/get_content';
	if(!is_dir($tmpdir)) {
		mkdir($tmpdir,0777, true);
	}
    $filePath = $tmpdir.'/local-get_content-' . $hash;

    // Vérifie si le fichier existe déjà dans /tmp
    // An empty content (failed read) is never cached: the empty file would be re-read forever
    // and the polaroid generation would crash (getimagesize(null)).
    if (!file_exists($filePath) || filesize($filePath) === 0) {
        $content = @file_get_contents($url);
        if ($content !== false && $content !== '') {
            file_put_contents($filePath, $content);
        }
    } else {
        $content = file_get_contents($filePath);
    }

    return $content;
}
function erreur($code) {
    noCacheHeaders();
    http_response_code($code);
    die;
}