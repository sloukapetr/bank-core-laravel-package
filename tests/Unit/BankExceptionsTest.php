<?php

declare(strict_types=1);

namespace SloukaPetr\Bank\Tests\Unit;

use PHPUnit\Framework\TestCase;
use SloukaPetr\Bank\Exceptions\AuthenticationFailed;
use SloukaPetr\Bank\Exceptions\BankException;
use SloukaPetr\Bank\Exceptions\BankUnavailable;
use SloukaPetr\Bank\Exceptions\InvalidStatement;
use SloukaPetr\Bank\Exceptions\RateLimited;
use SloukaPetr\Bank\Exceptions\RequestRejected;

final class BankExceptionsTest extends TestCase
{
    public function test_bank_exceptions_keep_the_reason_and_leave_out_secrets(): void
    {
        $limited = new RateLimited(35);
        $rejected = new RequestRejected('bad_request');
        $statement = new InvalidStatement('The statement is invalid.', statementLine: 4, path: '/Document/Stmt');

        $this->assertInstanceOf(BankException::class, new AuthenticationFailed);
        $this->assertInstanceOf(BankException::class, new BankUnavailable);
        $this->assertSame(35, $limited->retryAfterSeconds);
        $this->assertSame('bad_request', $rejected->reason);
        $this->assertSame(4, $statement->statementLine);
        $this->assertSame('/Document/Stmt', $statement->path);
        $this->assertStringNotContainsString('fixture-token-9f3a', $limited->getMessage());
    }
}
