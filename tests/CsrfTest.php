<?php

declare(strict_types=1);

use App\Core\Csrf;
use PHPUnit\Framework\TestCase;

final class CsrfTest extends TestCase
{
    protected function setUp(): void
    {
        $_SESSION = [];
    }

    public function testVerifyAcceptsIssuedToken(): void
    {
        $token = Csrf::token();

        $this->assertTrue(Csrf::verify($token));
    }

    public function testVerifyRejectsForgedToken(): void
    {
        Csrf::token();

        $this->assertFalse(Csrf::verify('forged-token-value'));
    }

    public function testVerifyRejectsMissingToken(): void
    {
        Csrf::token();

        $this->assertFalse(Csrf::verify(null));
        $this->assertFalse(Csrf::verify(''));
    }

    public function testTokenIsStablePerSession(): void
    {
        $this->assertSame(Csrf::token(), Csrf::token());
    }
}
