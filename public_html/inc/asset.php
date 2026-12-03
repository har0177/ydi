<?php
/**
 * Asset cache-busting helpers.
 *
 * Static assets are served with a long max-age (see .htaccess: images 1 month,
 * css/js 1 week). Without a version marker a returning visitor keeps the old
 * copy for that long after a file is replaced. Appending the file's mtime gives
 * each revision its own URL, so a changed file is fetched immediately while an
 * unchanged one still comes from cache.
 *
 * asset_url() returns the raw URL; asset() returns it escaped for HTML output.
 */

if (!function_exists('asset_url')) {
    function asset_url($path)
    {
        $path = (string) $path;

        if ($path === '') {
            return '';
        }

        // Leave anything we don't serve ourselves alone: absolute and
        // protocol-relative URLs, data URIs.
        if (preg_match('#^(?:[a-z][a-z0-9+.-]*:)?//#i', $path) || stripos($path, 'data:') === 0) {
            return $path;
        }

        // Version against the file on disk, ignoring any existing query/fragment.
        $relative = $path;
        if (($cut = strcspn($relative, '?#')) !== strlen($relative)) {
            $relative = substr($relative, 0, $cut);
        }

        if ($relative === '') {
            return $path;
        }

        $file = ABSPATH . ltrim($relative, '/');

        if (!is_file($file)) {
            return $path;
        }

        $mtime = @filemtime($file);
        if ($mtime === false) {
            return $path;
        }

        $separator = (strpos($path, '?') === false) ? '?' : '&';

        // Keep the fragment (if any) after the version marker.
        $hash = '';
        if (($hpos = strpos($path, '#')) !== false) {
            $hash = substr($path, $hpos);
            $path = substr($path, 0, $hpos);
        }

        return $path . $separator . 'v=' . $mtime . $hash;
    }
}

if (!function_exists('asset')) {
    function asset($path)
    {
        return htmlspecialchars(asset_url($path), ENT_QUOTES, 'UTF-8');
    }
}
