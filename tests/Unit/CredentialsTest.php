<?php

declare(strict_types=1);

namespace SloukaPetr\Bank\Tests\Unit;

use LogicException;
use PHPUnit\Framework\TestCase;
use SloukaPetr\Bank\Data\AccountRef;
use SloukaPetr\Bank\Data\Credentials;
use SloukaPetr\Bank\Exceptions\MissingCredentials;

final class CredentialsTest extends TestCase
{
    public function test_secrets_stay_out_of_exports_and_the_account_array(): void
    {
        $token = 'fixture-token-9f3a';
        $credentials = Credentials::of(['token' => $token]);
        $account = AccountRef::fromAccountNumber('19-2000145399/0800', credentials: $credentials);

        $this->assertStringNotContainsString($token, (string) json_encode($credentials, JSON_THROW_ON_ERROR));
        $this->assertStringNotContainsString($token, var_export($credentials, true));
        $this->assertStringNotContainsString($token, print_r($credentials, true));
        $this->assertStringNotContainsString($token, (string) json_encode($account, JSON_THROW_ON_ERROR));
        $this->assertStringNotContainsString($token, var_export($account, true));
        $this->assertStringNotContainsString($token, print_r($account, true));
        $this->assertStringNotContainsString($token, (string) json_encode($account->toArray(), JSON_THROW_ON_ERROR));
        $this->assertArrayNotHasKey('credentials', $account->toArray());

        ob_start();
        var_dump($credentials, $account);
        $dump = (string) ob_get_clean();
        $this->assertStringNotContainsString($token, $dump);

        try {
            serialize($credentials);
            $this->fail('Credentials must not be serializable.');
        } catch (LogicException $exception) {
            $this->assertStringNotContainsString($token, $exception->getMessage());
        }

        try {
            serialize($account);
            $this->fail('An account that carries credentials must not be serializable.');
        } catch (LogicException $exception) {
            $this->assertStringNotContainsString($token, $exception->getMessage());
        }
    }

    public function test_debug_info_lists_keys_only(): void
    {
        $debug = Credentials::of(['token' => 'fixture-token-9f3a'])->__debugInfo();

        $this->assertSame([
            'keys' => ['token'],
            'values' => '***',
        ], $debug);
    }

    public function test_fingerprint_is_a_stable_hash_of_the_values(): void
    {
        $first = Credentials::of(['token' => 'fixture-token-9f3a', 'profile' => 'main']);
        $reordered = Credentials::of(['profile' => 'main', 'token' => 'fixture-token-9f3a']);
        $other = Credentials::of(['token' => 'fixture-token-other']);

        $this->assertMatchesRegularExpression('/^[a-f0-9]{64}$/', $first->fingerprint());
        $this->assertSame($first->fingerprint(), $reordered->fingerprint());
        $this->assertNotSame($first->fingerprint(), $other->fingerprint());
    }

    public function test_require_names_the_missing_key_and_not_the_stored_secret(): void
    {
        $token = 'fixture-token-9f3a';
        $credentials = Credentials::of(['token' => $token]);

        $this->assertSame($token, $credentials->get('token'));
        $this->assertNull($credentials->get('missing'));
        $this->assertFalse($credentials->isEmpty());
        $this->assertTrue(Credentials::none()->isEmpty());

        try {
            $credentials->require('missing');
            $this->fail('Expected missing credentials.');
        } catch (MissingCredentials $exception) {
            $this->assertSame('Missing credential [missing].', $exception->getMessage());
            $this->assertStringNotContainsString($token, $exception->getMessage());
        }
    }

    public function test_clone_still_reads_the_value_without_exporting_it(): void
    {
        $token = 'fixture-token-9f3a';
        $copy = clone Credentials::of(['token' => $token]);

        $this->assertSame($token, $copy->get('token'));
        $this->assertSame($token, $copy->require('token'));
        $this->assertStringNotContainsString($token, var_export($copy, true));
    }
}
