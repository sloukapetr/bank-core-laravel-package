<?php

declare(strict_types=1);

namespace SloukaPetr\Bank\Data;

use InvalidArgumentException;
use LogicException;
use SloukaPetr\Bank\Exceptions\MissingCredentials;

/**
 * Driver secrets. The values are not stored on the instance, so dumps and
 * exports cannot print them. The object cannot be serialized.
 */
final class Credentials
{
    /** @var array<string, array<string, string|null>> */
    private static array $store = [];

    private readonly string $storageKey;

    /**
     * @param  array<string, string|int|null>  $values
     */
    public function __construct(array $values)
    {
        $this->storageKey = bin2hex(random_bytes(16));
        self::$store[$this->storageKey] = self::normalize($values);
    }

    public function __destruct()
    {
        unset(self::$store[$this->storageKey]);
    }

    public function __clone(): void
    {
        $values = self::$store[$this->storageKey] ?? [];
        $this->storageKey = bin2hex(random_bytes(16));
        self::$store[$this->storageKey] = $values;
    }

    /**
     * @param  array<string, string|int|null>  $values
     */
    public static function of(array $values): self
    {
        return new self($values);
    }

    public static function none(): self
    {
        return new self([]);
    }

    public function get(string $key): ?string
    {
        return $this->values()[$key] ?? null;
    }

    public function require(string $key): string
    {
        $value = $this->get($key);

        if ($value === null || $value === '') {
            throw new MissingCredentials('Missing credential ['.$key.'].');
        }

        return $value;
    }

    public function fingerprint(): string
    {
        $values = $this->values();
        ksort($values);

        $lines = [];

        foreach ($values as $key => $value) {
            $lines[] = $key.'='.($value ?? '');
        }

        return hash('sha256', implode("\n", $lines));
    }

    public function isEmpty(): bool
    {
        foreach ($this->values() as $value) {
            if ($value !== null && $value !== '') {
                return false;
            }
        }

        return true;
    }

    /**
     * @return array{keys: list<string>, values: '***'}
     */
    public function __debugInfo(): array
    {
        return [
            'keys' => array_keys($this->values()),
            'values' => '***',
        ];
    }

    /**
     * @return array<string, never>
     */
    public function __serialize(): array
    {
        throw new LogicException('Credentials cannot be serialized.');
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function __unserialize(array $data): void
    {
        throw new LogicException('Credentials cannot be serialized.');
    }

    /**
     * @return array<string, string|null>
     */
    private function values(): array
    {
        return self::$store[$this->storageKey] ?? [];
    }

    /**
     * @param  array<mixed, mixed>  $values
     * @return array<string, string|null>
     */
    private static function normalize(array $values): array
    {
        $normalized = [];

        foreach ($values as $key => $value) {
            if (! is_string($key) || $key === '') {
                throw new InvalidArgumentException('Credential keys must be non-empty strings.');
            }

            if ($value === null) {
                $normalized[$key] = null;

                continue;
            }

            if (is_int($value)) {
                $normalized[$key] = (string) $value;

                continue;
            }

            if (! is_string($value)) {
                throw new InvalidArgumentException('Credential values must be strings, integers, or null.');
            }

            $normalized[$key] = $value;
        }

        return $normalized;
    }
}
