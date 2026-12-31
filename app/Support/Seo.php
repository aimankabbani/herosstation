<?php

namespace App\Support;

class Seo
{
    /** The one address search engines should keep: always https and without www, however the visitor came in. */
    public static function url(string $path = ''): string
    {
        $url = preg_replace('#^(https?://)www\.#', '$1', url($path));
        $host = parse_url($url, PHP_URL_HOST);
        $local = $host === 'localhost' || filter_var($host, FILTER_VALIDATE_IP) || str_ends_with($host, '.test');

        return $local ? $url : preg_replace('#^http://#', 'https://', $url);
    }
}
