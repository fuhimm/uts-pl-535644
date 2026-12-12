<?php

namespace App\Http\Middleware;

use App\Services\PrometheusMetrics;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

class CollectPrometheusMetrics
{
    public function __construct(private readonly PrometheusMetrics $metrics)
    {
    }

    public function handle(Request $request, Closure $next): Response
    {
        if ($request->path() === 'metrics') {
            return $next($request);
        }

        $startedAt = microtime(true);
        $response = $next($request);
        $duration = max(0.0, microtime(true) - $startedAt);

        try {
            $routeUri = $request->route()?->uri();
            $routeLabel = $routeUri !== null ? '/'.ltrim($routeUri, '/') : 'unmatched';

            $this->metrics->recordHttpRequest(
                $request->method(),
                $routeLabel,
                $response->getStatusCode(),
                $duration
            );
        } catch (Throwable) {
            // Jangan gagalkan respons aplikasi bila penyimpanan metrik sementara bermasalah
        }

        return $response;
    }
}
