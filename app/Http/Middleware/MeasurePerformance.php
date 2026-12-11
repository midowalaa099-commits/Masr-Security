<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

class MeasurePerformance
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (! config('performance.enabled')) {
            return $next($request);
        }
        $start = microtime(true);
        $sample = random_int(1, 10000) <= (int) round((float) config('performance.sample_rate') * 10000);
        $queries = 0;
        $sql = 0.0;
        if ($sample) {
            DB::listen(function (QueryExecuted $event) use (&$queries, &$sql): void {
                $queries++;
                $sql += $event->time;
            });
        }
        $response = $next($request);
        $app = round((microtime(true) - $start) * 1000, 2);
        $total = round((microtime(true) - ($_SERVER['REQUEST_TIME_FLOAT'] ?? $start)) * 1000, 2);
        $response->headers->set('Server-Timing', sprintf('app;dur=%.2f, boot;dur=%.2f%s', $app, max(0, $total - $app), $sample ? sprintf(', sql;dur=%.2f', $sql) : ''));
        if ($sample) {
            Log::info('request_performance', ['route' => $request->route()?->getName(), 'method' => $request->method(),
                'status' => $response->getStatusCode(), 'app_ms' => $app, 'boot_ms' => max(0, $total - $app),
                'sql_ms' => round($sql, 2), 'queries' => $queries, 'response_bytes' => strlen((string) $response->getContent())]);
        }

        return $response;
    }
}
