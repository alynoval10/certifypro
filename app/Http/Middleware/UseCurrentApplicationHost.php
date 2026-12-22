<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;
use Symfony\Component\HttpFoundation\Response;

class UseCurrentApplicationHost
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (in_array($request->getHost(), [
            'certifypro.alynoval.my.id',
            'sertifikat.smkn1krangkeng.my.id',
        ], true)) {
            URL::forceRootUrl('https://'.$request->getHost());
            URL::forceScheme('https');
        }

        return $next($request);
    }
}
