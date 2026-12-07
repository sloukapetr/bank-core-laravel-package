<?php

declare(strict_types=1);

namespace SloukaPetr\Bank\Tests\Feature;

use Illuminate\Cache\ArrayStore;
use Illuminate\Foundation\Application;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Sleep;
use ReflectionProperty;
use RuntimeException;
use SloukaPetr\Bank\Data\Credentials;
use SloukaPetr\Bank\Exceptions\RateLimited;
use SloukaPetr\Bank\Tests\TestCase;
use SloukaPetr\Bank\Throttle\TokenThrottle;

final class TokenThrottleTest extends TestCase
{
    private string $token = 'fio-live-token-do-not-store';

    protected function tearDown(): void
    {
        Sleep::fake(false);
        Carbon::setTestNow();

        parent::tearDown();
    }

    /**
     * @param  Application  $app
     */
    protected function defineEnvironment($app): void
    {
        $app['config']->set('cache.default', 'array');
        $app['config']->set('bank.throttle.store', null);
        $app['config']->set('bank.throttle.max_wait', 35);
    }

    public function test_the_same_key_waits_and_another_key_does_not(): void
    {
        Sleep::fake();
        Carbon::setTestNow(Carbon::parse('2026-12-07 10:00:00', 'Europe/Prague'));

        $fingerprint = Credentials::of(['token' => $this->token])->fingerprint();
        $same = TokenThrottle::for($fingerprint, 30);
        $other = TokenThrottle::for('other-token', 30);

        $this->assertSame('first', $same->run(fn (): string => 'first'));
        $this->assertSame('other', $other->run(fn (): string => 'other'));
        Sleep::assertSleptTimes(0);

        $this->assertSame('second', $same->run(fn (): string => 'second'));
        Sleep::assertSlept(fn ($duration): bool => (int) $duration->totalSeconds === 30);

        $this->assertNotNull(Cache::get('bank:throttle:'.$fingerprint));
        $this->assertNull(Cache::get('bank:throttle:'.$this->token));
        $this->assertStringNotContainsString($this->token, $this->cacheBlob());
        $this->assertStringContainsString($fingerprint, $this->cacheBlob());
    }

    public function test_penalize_makes_the_next_run_wait(): void
    {
        Sleep::fake();
        Carbon::setTestNow(Carbon::parse('2026-12-07 10:00:00', 'Europe/Prague'));

        $throttle = TokenThrottle::for('penalty-token', 30);
        $throttle->penalize(30);
        $throttle->run(fn (): string => 'later');

        Sleep::assertSlept(fn ($duration): bool => (int) $duration->totalSeconds === 30);
    }

    public function test_a_wait_beyond_max_wait_is_rate_limited(): void
    {
        Sleep::fake();
        Carbon::setTestNow(Carbon::parse('2026-12-07 10:00:00', 'Europe/Prague'));

        $throttle = TokenThrottle::for('slow-token', 30);
        $throttle->penalize(40);

        try {
            $throttle->run(fn (): string => 'too-soon');
            $this->fail('Expected a rate limit.');
        } catch (RateLimited $exception) {
            $this->assertSame(40, $exception->retryAfterSeconds);
        }

        Sleep::assertSleptTimes(0);
    }

    public function test_a_failing_callback_releases_the_lock(): void
    {
        Sleep::fake();

        $throttle = TokenThrottle::for('lock-token', 30);

        try {
            $throttle->run(function (): void {
                throw new RuntimeException('boom');
            });
            $this->fail('Expected the callback to fail.');
        } catch (RuntimeException $exception) {
            $this->assertSame('boom', $exception->getMessage());
        }

        $this->assertSame('ok', $throttle->run(fn (): string => 'ok'));
        Sleep::assertSleptTimes(0);
    }

    private function cacheBlob(): string
    {
        $store = Cache::store()->getStore();
        $this->assertInstanceOf(ArrayStore::class, $store);

        $storage = (new ReflectionProperty(ArrayStore::class, 'storage'))->getValue($store);

        return (string) json_encode([$storage, $store->locks], JSON_THROW_ON_ERROR);
    }
}
