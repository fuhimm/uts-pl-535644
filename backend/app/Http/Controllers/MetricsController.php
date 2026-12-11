<?php

namespace App\Http\Controllers;

use App\Services\PrometheusMetrics;
use Illuminate\Http\Response;
use Prometheus\RenderTextFormat;

class MetricsController extends Controller
{
    public function __invoke(PrometheusMetrics $metrics): Response
    {
        return response($metrics->render(), 200, [
            'Content-Type' => RenderTextFormat::MIME_TYPE,
        ]);
    }
}
