<?php

declare(strict_types=1);

namespace SloukaPetr\Bank\Tests\Unit;

use Carbon\CarbonImmutable;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;
use SloukaPetr\Bank\Data\Cursor;

final class CursorTest extends TestCase
{
    public function test_starting_from_stores_a_prague_date(): void
    {
        $cursor = Cursor::startingFrom(CarbonImmutable::parse('2026-01-15 23:30:00', 'UTC'));

        $this->assertSame(['from' => '2026-01-16'], $cursor->toArray());
        $this->assertSame('2026-01-16', $cursor->get('from'));
        $this->assertFalse($cursor->isEmpty());
    }

    public function test_with_and_get_keep_scalar_values(): void
    {
        $cursor = Cursor::empty()->with('page', 2)->with('note', null);

        $this->assertSame(2, $cursor->get('page'));
        $this->assertNull($cursor->get('note', 'fallback'));
        $this->assertSame('fallback', $cursor->get('missing', 'fallback'));
        $this->assertSame(['page' => 2, 'note' => null], $cursor->toArray());
    }

    public function test_from_array_rejects_nested_values(): void
    {
        $this->expectException(InvalidArgumentException::class);

        Cursor::fromArray(['raw' => ['nested' => true]]);
    }
}
