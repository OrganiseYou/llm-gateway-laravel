<?php

declare(strict_types=1);

namespace OrganiseYou\LlmGatewayLaravel\Time;

use Illuminate\Support\Carbon;
use Illuminate\Support\Sleep;
use InvalidArgumentException;
use OrganiseYou\LlmGateway\Transport\Clock;

/**
 * The library's clock on Laravel's: the waits between retries go through Illuminate\Support\Sleep, so a test's
 * Sleep::fake() sees them and nothing waits; the time of day comes from Carbon, so Carbon::setTestNow() and
 * Sleep::fake(syncWithCarbon: true) move it. The monotonic clock is the system's.
 */
final readonly class LaravelClock implements Clock
{
    public function monotonic(): float
    {
        return hrtime(true) / 1_000_000_000;
    }

    public function unixTime(): int
    {
        return Carbon::now()->getTimestamp();
    }

    public function sleep(float $seconds): void
    {
        if (! is_finite($seconds) || $seconds < 0.0) {
            throw new InvalidArgumentException('The seconds to sleep must be a finite number of 0 or more.');
        }
        if ($seconds === 0.0) {
            return;
        }

        Sleep::for($seconds)->seconds();
    }
}
