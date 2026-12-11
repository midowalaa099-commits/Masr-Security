<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Log;
use Tests\TestCase;

class PerformanceTimingTest extends TestCase
{
    use RefreshDatabase;

    public function test_sampled_timing_logs_route_metrics_without_search_or_session_data(): void
    {
        config()->set(['performance.enabled' => true, 'performance.sample_rate' => 1]);
        Log::spy();

        $response = $this->get('/shop?q=private-customer@example.com');

        $response->assertOk()->assertHeader('Server-Timing');
        $this->assertStringContainsString('sql;dur=', $response->headers->get('Server-Timing'));
        Log::shouldHaveReceived('info')->once()->with('request_performance', \Mockery::on(fn (array $metrics): bool => $metrics['route'] === 'shop'
            && $metrics['queries'] > 0 && ! str_contains(json_encode($metrics), 'private-customer')));
    }

    public function test_disabled_timing_does_not_add_headers_or_logs(): void
    {
        config()->set('performance.enabled', false);
        Log::spy();

        $this->get('/shop')->assertOk()->assertHeaderMissing('Server-Timing');

        Log::shouldNotHaveReceived('info');
    }
}
