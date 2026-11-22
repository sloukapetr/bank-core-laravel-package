<?php

declare(strict_types=1);

namespace SloukaPetr\Bank\Tests;

final class ServiceProviderTest extends TestCase
{
    public function test_throttle_max_wait_defaults_to_35(): void
    {
        $this->assertSame(35, config('bank.throttle.max_wait'));
    }
}
