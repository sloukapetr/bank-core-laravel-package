<?php

declare(strict_types=1);

namespace SloukaPetr\Bank\Data;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use InvalidArgumentException;

final readonly class Cursor
{
    /**
     * @param  array<string, scalar|null>  $values
     */
    private function __construct(private array $values) {}

    public static function empty(): self
    {
        return new self([]);
    }

    /**
     * @param  array<string, scalar|null>  $values
     */
    public static function fromArray(array $values): self
    {
        foreach ($values as $key => $value) {
            if (! is_string($key) || $key === '' || (! is_scalar($value) && $value !== null)) {
                throw new InvalidArgumentException('Cursor values must be a map of scalars.');
            }
        }

        return new self($values);
    }

    public static function startingFrom(CarbonInterface $date): self
    {
        return new self([
            'from' => CarbonImmutable::createFromInterface($date)->setTimezone('Europe/Prague')->toDateString(),
        ]);
    }

    /**
     * @return array<string, scalar|null>
     */
    public function toArray(): array
    {
        return $this->values;
    }

    public function get(string $key, mixed $default = null): mixed
    {
        if (! array_key_exists($key, $this->values)) {
            return $default;
        }

        return $this->values[$key];
    }

    public function with(string $key, int|float|string|bool|null $value): self
    {
        if ($key === '') {
            throw new InvalidArgumentException('Cursor key must not be empty.');
        }

        $values = $this->values;
        $values[$key] = $value;

        return new self($values);
    }

    public function isEmpty(): bool
    {
        return $this->values === [];
    }
}
