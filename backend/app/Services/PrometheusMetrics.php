<?php

namespace App\Services;

use Prometheus\CollectorRegistry;
use Prometheus\Counter;
use Prometheus\Histogram;
use Prometheus\RenderTextFormat;
use Prometheus\Storage\Adapter;
use Prometheus\Storage\APCng;
use Prometheus\Storage\InMemory;

class PrometheusMetrics
{
    private CollectorRegistry $registry;

    private Counter $requestCounter;

    private Histogram $requestDuration;

    public function __construct(?Adapter $adapter = null)
    {
        $storage = $adapter ?? $this->resolveDefaultAdapter();
        $this->registry = new CollectorRegistry($storage, false);

        $this->requestCounter = $this->registry->getOrRegisterCounter(
            '',
            'http_requests_total',
            'Total HTTP requests processed by the application',
            ['method', 'route', 'status']
        );

        $this->requestDuration = $this->registry->getOrRegisterHistogram(
            '',
            'http_request_duration_seconds',
            'HTTP request processing duration in seconds',
            ['method', 'route', 'status'],
            [0.005, 0.01, 0.025, 0.05, 0.1, 0.25, 0.5, 1.0, 2.5, 5.0]
        );
    }

    public function recordHttpRequest(string $method, string $route, int $status, float $durationSeconds): void
    {
        $labels = [strtoupper($method), $route, (string) $status];
        $this->requestCounter->inc($labels);
        $this->requestDuration->observe($durationSeconds, $labels);
    }

    public function render(): string
    {
        $renderer = new RenderTextFormat();

        return $renderer->render($this->registry->getMetricFamilySamples());
    }

    public function storageDriverName(): string
    {
        return $this->useApcu() ? 'apcu' : 'in_memory';
    }

    private function resolveDefaultAdapter(): Adapter
    {
        if ($this->useApcu()) {
            return new APCng('simagang_prom');
        }

        return new InMemory();
    }

    private function useApcu(): bool
    {
        if (app()->runningUnitTests()) {
            return false;
        }

        return extension_loaded('apcu') && function_exists('apcu_enabled') && apcu_enabled();
    }
}
