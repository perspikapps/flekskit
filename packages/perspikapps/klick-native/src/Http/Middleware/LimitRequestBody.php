<?php

namespace Perspikapps\KlickNative\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Perspikapps\KlickNative\Enums\ErrorCode;
use Perspikapps\KlickNative\Http\DeviceApiException;
use Symfony\Component\HttpFoundation\Response;

/**
 * Reject oversized bodies before they are parsed: "kn.body-limit:256" (KB).
 */
class LimitRequestBody
{
    public function handle(Request $request, Closure $next, int|string $kilobytes = 256): Response
    {
        $limit = (int) $kilobytes * 1024;
        $declared = (int) $request->header('Content-Length', '0');

        if ($declared > $limit || strlen($request->getContent()) > $limit) {
            throw DeviceApiException::make(ErrorCode::PayloadTooLarge, 413, "The request body exceeds {$kilobytes} KB.");
        }

        return $next($request);
    }
}
