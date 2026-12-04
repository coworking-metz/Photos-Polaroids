<?php

// function noCacheHeaders() {
//     header("Cache-Control: no-cache, must-revalidate, max-age=0");
//     header("Expires: Sat, 26 Jul 1997 05:00:00 GMT"); // Date in the past
//     header('Pragma: no-cache'); // HTTP 1.0.    
// }

 function noCacheHeaders()
{
    header_remove('Pragma');
    header_remove('Expires');
    header_remove('Cache-Control');
    header('Cache-Control: no-store, max-age=30, s-maxage=0');
    header('Expires: 0');
}

 function cacheHeaders($max_age = null)
{
    if (!empty($GLOBALS["photo_cache_sent"])) return; // déjà géré par photoCache()
    // if (isset($_GET['nocache'])) return;
    if (is_null($max_age)) {
        // $max_age = 3600;
        $max_age = 3600 * 24;
    }

    header_remove('Pragma');
    header_remove('Expires');
    header_remove('Cache-Control');
    // Add cache-headers so that Cloudflare can cache the response.
    header('Cache-Control: public, max-age=60, s-maxage=' . $max_age . '');
}

/**
 * Cache Cloudflare des ressources photos.
 *
 * - Cache-Tag : `cowo-photos` (tout) + `cowo-user-<uid>` : le plugin WordPress « Coworking Cloudflare Cache »
 *   invalide ces tags quand un membre ou les réglages polaroïd changent.
 * - ETag + 304 : Cloudflare revalide ainsi après une invalidation sans regénérer l'image.
 * - stale-while-revalidate (et PAS s-maxage, qui l'empêche) : le visiteur n'attend jamais l'origine.
 *
 * Doit être appelé AVANT de générer l'image. $seed = tout ce qui change le rendu.
 */
function photoCache($uid, $seed, $max_age = 300, $swr = 604800)
{
    if (php_sapi_name() === 'cli') return;
    $GLOBALS['photo_cache_sent'] = true;

    $etag = '"' . md5($seed) . '"';
    $tags = 'cowo-photos,cowo-user-' . (int) $uid;

    header_remove('Pragma');
    header_remove('Expires');
    header_remove('Cache-Control');
    header("Cache-Control: public, max-age={$max_age}, stale-while-revalidate={$swr}, stale-if-error={$swr}");
    header('ETag: ' . $etag);
    header('Cache-Tag: ' . $tags);
    header('Custom-Cache-Tag: ' . $tags);

    // Les modules d'Apache (mod_deflate) peuvent suffixer l'ETag : on les ignore pour comparer.
    $candidates = preg_split('/\s*,\s*/', trim($_SERVER['HTTP_IF_NONE_MATCH'] ?? ''), -1, PREG_SPLIT_NO_EMPTY);
    foreach ($candidates as $candidate) {
        $candidate = preg_replace('/^W\//', '', $candidate);
        $candidate = preg_replace('/-(gzip|br|deflate)"$/', '"', $candidate);
        if ($candidate === '*' || $candidate === $etag) {
            http_response_code(304);
            exit;
        }
    }
}

/** Empreinte du rendu : données du membre + fichiers référencés (mtime) + code de rendu. */
function photoSeed($data, ...$extra)
{
    $files = [];
    array_walk_recursive($data, function ($v) use (&$files) {
        if (is_string($v) && $v !== '' && $v[0] === '/' && @is_file($v)) {
            $files[$v] = filemtime($v) . ':' . filesize($v);
        }
    });
    $code = [];
    foreach (['polaroid.inc.php', 'tailles.inc.php', 'images.inc.php'] as $f) {
        $code[] = @filemtime(__DIR__ . '/' . $f);
    }
    return json_encode([$data, $files, $code, $extra]);
}
