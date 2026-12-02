<?php

declare(strict_types=1);

use PHPUnit\Framework\TestCase;

final class ConfigTest extends TestCase
{
    public function testEnvReadsValue(): void
    {
        $_ENV['APP_NAME'] = 'GateMart';

        $this->assertSame('GateMart', env('APP_NAME'));
    }

    public function testEnvReturnsDefaultWhenMissing(): void
    {
        unset($_ENV['DEFINITELY_MISSING_KEY']);

        $this->assertSame('fallback', env('DEFINITELY_MISSING_KEY', 'fallback'));
    }
}
