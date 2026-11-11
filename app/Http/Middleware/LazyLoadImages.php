<?php

namespace App\Http\Middleware;

use Closure;

class LazyLoadImages
{
    public function handle($request, Closure $next)
    {
        $response = $next($request);

        if ($response->headers->get('Content-Type') === 'text/html; charset=UTF-8') {
            $content = $response->getContent();
            $content = preg_replace('/<img(?![^>]*loading=)/', '<img loading="lazy"', $content);
            $response->setContent($content);
        }

        return $response;
    }
}