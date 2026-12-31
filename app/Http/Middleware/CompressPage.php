<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class CompressPage
{
    /** Sends pages compressed, because the live server does not do it. */
    public function handle(Request $request, Closure $next)
    {
        $response = $next($request);

        if (! $response instanceof Response
            || ! in_array('gzip', $request->getEncodings(), true)
            || $response->headers->has('Content-Encoding')
            || ini_get('zlib.output_compression')
            || strlen($response->getContent()) < 1024) {
            return $response;
        }

        // The original stays readable for code that runs after the page was sent.
        $original = $response->original;
        $response->setContent(gzencode($response->getContent(), 6));
        $response->original = $original;
        $response->headers->set('Content-Encoding', 'gzip');
        $response->headers->remove('Content-Length');
        $response->setVary('Accept-Encoding', false);

        return $response;
    }
}
