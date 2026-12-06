<?php

namespace App\Http\Middleware;

use Carbon\CarbonImmutable;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SimulateDate
{
    public function handle(Request $request, Closure $next): Response
    {
        if (config('okekost.demo')) {
            $date = $request->hasSession()
                ? $request->session()->get('demo_today', config('okekost.seed_today', '2026-10-19'))
                : config('okekost.seed_today', '2026-10-19');

            if (is_string($date) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
                $now = CarbonImmutable::now('Asia/Jakarta');
                $sim = CarbonImmutable::parse($date, 'Asia/Jakarta')
                    ->setTime($now->hour, $now->minute, $now->second);
                CarbonImmutable::setTestNow($sim);
            }
        }

        try {
            return $next($request);
        } finally {
            if (config('okekost.demo')) {
                CarbonImmutable::setTestNow();
            }
        }
    }
}
