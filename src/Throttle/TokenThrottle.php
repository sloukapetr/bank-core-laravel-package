<?php

declare(strict_types=1);

namespace SloukaPetr\Bank\Throttle;

use Closure;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Contracts\Cache\Repository;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Sleep;
use InvalidArgumentException;
use SloukaPetr\Bank\Exceptions\RateLimited;

/**
 * Serializes calls that share one access secret. `$key` must be `Credentials::fingerprint()`, never the token.
 */
final class TokenThrottle
{
    private function __construct(
        private readonly string $key,
        private readonly int $intervalSeconds,
    ) {}

    public static function for(string $key, int $intervalSeconds): self
    {
        if ($key === '') {
            throw new InvalidArgumentException('Throttle key must not be empty.');
        }

        if ($intervalSeconds < 1) {
            throw new InvalidArgumentException('Throttle interval must be at least 1 second.');
        }

        return new self($key, $intervalSeconds);
    }

    /**
     * Wait out the interval, then run the callback and reserve the next interval.
     *
     * @template T
     *
     * @param  Closure(): T  $callback
     * @return T
     *
     * @throws RateLimited
     */
    public function run(Closure $callback): mixed
    {
        return $this->exclusive(function () use ($callback) {
            $this->waitUntilAllowed();

            $result = $callback();

            $this->cache()->put(
                $this->cacheKey(),
                $this->now() + $this->intervalSeconds,
                $this->intervalSeconds + 60,
            );

            return $result;
        });
    }

    /**
     * Push the next allowed call back after the bank said the token was used too soon.
     */
    public function penalize(int $seconds): void
    {
        if ($seconds < 1) {
            throw new InvalidArgumentException('Throttle penalty must be at least 1 second.');
        }

        $this->exclusive(function () use ($seconds): void {
            $availableAt = max($this->availableAt(), $this->now() + $seconds);

            $this->cache()->put(
                $this->cacheKey(),
                $availableAt,
                max($seconds, $this->intervalSeconds) + 60,
            );
        });
    }

    /**
     * @template T
     *
     * @param  Closure(): T  $callback
     * @return T
     */
    private function exclusive(Closure $callback): mixed
    {
        $lock = $this->cache()->lock(
            $this->lockKey(),
            $this->intervalSeconds + $this->maxWait() + 60,
        );

        try {
            return $lock->block($this->maxWait(), $callback);
        } catch (LockTimeoutException) {
            throw new RateLimited($this->maxWait());
        }
    }

    private function waitUntilAllowed(): void
    {
        $remaining = $this->availableAt() - $this->now();

        if ($remaining <= 0) {
            return;
        }

        if ($remaining > $this->maxWait()) {
            throw new RateLimited($remaining);
        }

        Sleep::for($remaining)->seconds();
    }

    private function availableAt(): int
    {
        return (int) $this->cache()->get($this->cacheKey(), 0);
    }

    private function now(): int
    {
        return Carbon::now()->getTimestamp();
    }

    private function maxWait(): int
    {
        return (int) config('bank.throttle.max_wait', 35);
    }

    private function cache(): Repository
    {
        $store = config('bank.throttle.store');

        if (! is_string($store) || $store === '') {
            return Cache::store();
        }

        return Cache::store($store);
    }

    private function cacheKey(): string
    {
        return 'bank:throttle:'.$this->key;
    }

    private function lockKey(): string
    {
        return 'bank:throttle-lock:'.$this->key;
    }
}
